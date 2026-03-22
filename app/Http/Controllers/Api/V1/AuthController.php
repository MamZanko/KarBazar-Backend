<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends ApiController
{
    /**
     * POST /auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:30', 'unique:users,username', 'regex:/^[a-zA-Z0-9_]+$/'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'role'     => ['required', 'in:client,business'],
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'username' => strtolower($validated['username']),
            'email'    => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role'     => $validated['role'],
        ]);

        // Assign Spatie role
        $user->assignRole($validated['role']);

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->success([
            'user'  => $this->formatUser($user),
            'token' => $token,
        ], 'Registration successful', 201);
    }

    /**
     * POST /auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($validated)) {
            return $this->error('Invalid credentials', 401);
        }

        /** @var User $user */
        $user = Auth::user();

        // Check if banned
        if ($user->is_banned) {
            Auth::logout();
            return $this->error('Your account has been banned. Reason: ' . ($user->ban_reason ?? 'No reason provided'), 403, [
                'ban_reason'     => $user->ban_reason,
                'ban_expires_at' => $user->ban_expires_at?->toISOString(),
            ]);
        }

        // Revoke previous tokens (single-session)
        $user->tokens()->delete();

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->success([
            'user'  => $this->formatUser($user->load(['skills', 'languages'])),
            'token' => $token,
        ], 'Login successful');
    }

    /**
     * POST /auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (method_exists($token, 'delete')) {
            $token->delete();
        }

        return $this->success(null, 'Logged out successfully');
    }

    /**
     * GET /auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['skills', 'languages']);

        return $this->success([
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * POST /auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return $this->success(null, 'Password reset link sent to your email');
        }

        return $this->error('Unable to send reset link', 400, [
            'email' => [__($status)],
        ]);
    }

    /**
     * POST /auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all tokens on password reset
                $user->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->success(null, 'Password has been reset successfully');
        }

        return $this->error('Unable to reset password', 400, [
            'email' => [__($status)],
        ]);
    }

    /**
     * GET /auth/check-username/{username}
     */
    public function checkUsername(string $username): JsonResponse
    {
        $exists = User::where('username', strtolower($username))->exists();

        return $this->success([
            'available' => !$exists,
            'username'  => strtolower($username),
        ]);
    }

    /**
     * Format user data for API response.
     */
    private function formatUser(User $user): array
    {
        return [
            'id'                  => $user->id,
            'name'                => $user->name,
            'username'            => $user->username,
            'email'               => $user->email,
            'role'                => $user->role,
            'avatar_url'          => $user->avatar_full_url,
            'cover_url'           => $user->cover_full_url,
            'bio'                 => $user->bio,
            'type_of_business'    => $user->type_of_business,
            'location'            => $user->location,
            'phone'               => $user->phone,
            'website'             => $user->website,
            'availability'        => $user->availability,
            'top_rated'           => $user->top_rated,
            'response_time'       => $user->response_time,
            'avg_pricing'         => $user->avg_pricing,
            'theme_preference'    => $user->theme_preference,
            'email_verified_at'   => $user->email_verified_at?->toISOString(),
            'username_changed_at' => $user->username_changed_at?->toISOString(),
            'created_at'          => $user->created_at?->toISOString(),
            'skills'              => $user->relationLoaded('skills')
                ? $user->skills->pluck('skill_name')->toArray()
                : [],
            'languages'           => $user->relationLoaded('languages')
                ? $user->languages->pluck('language_name')->toArray()
                : [],
        ];
    }
}
