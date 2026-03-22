<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\UserLanguage;
use App\Models\UserSkill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends ApiController
{
    /**
     * PUT /profile — update own profile
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $rules = [
            'name'             => ['sometimes', 'string', 'max:255'],
            'bio'              => ['sometimes', 'nullable', 'string', 'max:1000'],
            'location'         => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone'            => ['sometimes', 'nullable', 'string', 'max:20'],
            'website'          => ['sometimes', 'nullable', 'url', 'max:255'],
            'theme_preference' => ['sometimes', 'in:light,dark,system'],
        ];

        // Business-only fields
        if ($user->role === 'business') {
            $rules['type_of_business'] = ['sometimes', 'nullable', 'string', 'max:255'];
            $rules['availability']     = ['sometimes', 'boolean'];
            $rules['response_time']    = ['sometimes', 'nullable', 'string', 'max:50'];
            $rules['avg_pricing']      = ['sometimes', 'nullable', 'string', 'max:50'];
        }

        $validated = $request->validate($rules);

        // Filter out business-only fields for non-business users
        if ($user->role !== 'business') {
            unset($validated['type_of_business'], $validated['availability'],
                  $validated['response_time'], $validated['avg_pricing']);
        }

        $user->update($validated);

        return $this->success([
            'user' => $this->formatProfile($user->fresh()->load(['skills', 'languages'])),
        ], 'Profile updated');
    }

    /**
     * PUT /profile/username — change username (once per 30 days)
     */
    public function updateUsername(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'username' => ['required', 'string', 'max:30', 'regex:/^[a-zA-Z0-9_]+$/', 'unique:users,username,' . $user->id],
        ]);

        // Check 30-day cooldown
        if ($user->username_changed_at && $user->username_changed_at->diffInDays(now()) < 30) {
            $daysLeft = 30 - $user->username_changed_at->diffInDays(now());
            return $this->error("You can change your username again in {$daysLeft} days", 422);
        }

        $user->update([
            'username'            => strtolower($request->username),
            'username_changed_at' => now(),
        ]);

        return $this->success([
            'username'            => $user->username,
            'username_changed_at' => $user->username_changed_at->toISOString(),
        ], 'Username updated');
    }

    /**
     * POST /profile/avatar — upload avatar
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        // Delete old avatar
        if ($user->avatar_url && !str_starts_with($user->avatar_url, 'http')) {
            Storage::disk('public')->delete($user->avatar_url);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_url' => $path]);

        return $this->success([
            'avatar_url' => $user->avatar_full_url,
        ], 'Avatar updated');
    }

    /**
     * POST /profile/cover — upload cover image
     */
    public function updateCover(Request $request): JsonResponse
    {
        $request->validate([
            'cover' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();

        // Delete old cover
        if ($user->cover_url && !str_starts_with($user->cover_url, 'http')) {
            Storage::disk('public')->delete($user->cover_url);
        }

        $path = $request->file('cover')->store('covers', 'public');
        $user->update(['cover_url' => $path]);

        return $this->success([
            'cover_url' => $user->cover_full_url,
        ], 'Cover image updated');
    }

    /**
     * PUT /profile/skills — replace all skills
     */
    public function updateSkills(Request $request): JsonResponse
    {
        $request->validate([
            'skills'   => ['required', 'array', 'max:20'],
            'skills.*' => ['string', 'max:100'],
        ]);

        $user = $request->user();
        $user->skills()->delete();

        foreach ($request->skills as $skill) {
            UserSkill::create([
                'user_id'    => $user->id,
                'skill_name' => $skill,
            ]);
        }

        return $this->success([
            'skills' => $user->skills()->pluck('skill_name')->toArray(),
        ], 'Skills updated');
    }

    /**
     * PUT /profile/languages — replace all languages
     */
    public function updateLanguages(Request $request): JsonResponse
    {
        $request->validate([
            'languages'   => ['required', 'array', 'max:10'],
            'languages.*' => ['string', 'max:100'],
        ]);

        $user = $request->user();
        $user->languages()->delete();

        foreach ($request->languages as $language) {
            UserLanguage::create([
                'user_id'       => $user->id,
                'language_name' => $language,
            ]);
        }

        return $this->success([
            'languages' => $user->languages()->pluck('language_name')->toArray(),
        ], 'Languages updated');
    }

    /**
     * PUT /profile/password — change password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password'         => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update([
            'password' => bcrypt($request->password),
        ]);

        return $this->success(null, 'Password changed successfully');
    }

    /**
     * Format user profile for response.
     */
    private function formatProfile($user): array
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
