<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    // ── Registration ───────────────────────────────────────

    public function test_user_can_register_as_client(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Test User',
            'username'              => 'testuser',
            'email'                 => 'test@example.com',
            'password'              => 'Password1',
            'password_confirmation' => 'Password1',
            'role'                  => 'client',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => ['user' => ['id', 'name', 'username', 'email', 'role'], 'token'],
                'message',
            ])
            ->assertJson(['success' => true, 'data' => ['user' => ['role' => 'client']]]);

        $this->assertDatabaseHas('users', [
            'username' => 'testuser',
            'email'    => 'test@example.com',
            'role'     => 'client',
        ]);
    }

    public function test_user_can_register_as_business(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Biz User',
            'username'              => 'bizuser',
            'email'                 => 'biz@example.com',
            'password'              => 'Password1',
            'password_confirmation' => 'Password1',
            'role'                  => 'business',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true, 'data' => ['user' => ['role' => 'business']]]);
    }

    public function test_register_fails_with_duplicate_username(): void
    {
        User::factory()->create(['username' => 'taken']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Another',
            'username'              => 'taken',
            'email'                 => 'another@example.com',
            'password'              => 'Password1',
            'password_confirmation' => 'Password1',
            'role'                  => 'client',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Another',
            'username'              => 'another',
            'email'                 => 'taken@example.com',
            'password'              => 'Password1',
            'password_confirmation' => 'Password1',
            'role'                  => 'client',
        ]);

        $response->assertStatus(422);
    }

    public function test_register_fails_with_invalid_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Weak',
            'username'              => 'weakuser',
            'email'                 => 'weak@example.com',
            'password'              => 'short',
            'password_confirmation' => 'short',
            'role'                  => 'client',
        ]);

        $response->assertStatus(422);
    }

    public function test_register_rejects_admin_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Sneaky',
            'username'              => 'sneaky',
            'email'                 => 'sneaky@example.com',
            'password'              => 'Password1',
            'password_confirmation' => 'Password1',
            'role'                  => 'admin',
        ]);

        $response->assertStatus(422);
    }

    // ── Login ──────────────────────────────────────────────

    public function test_user_can_login(): void
    {
        $user = $this->createClient(['email' => 'login@example.com']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'login@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['success', 'data' => ['user', 'token']])
            ->assertJson(['success' => true]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->createClient(['email' => 'user@example.com']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'user@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_banned_user_cannot_login(): void
    {
        $this->createClient([
            'email'     => 'banned@example.com',
            'is_banned' => true,
            'ban_reason'=> 'Spam',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'banned@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    // ── Logout ─────────────────────────────────────────────

    public function test_user_can_logout(): void
    {
        $user = $this->createClient();

        $response = $this->actingAs($user)->postJson('/api/v1/auth/logout');

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'Logged out successfully']);
    }

    // ── Me ──────────────────────────────────────────────────

    public function test_authenticated_user_can_get_profile(): void
    {
        $user = $this->createClient();

        $response = $this->actingAs($user)->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => ['user' => ['id' => $user->id, 'username' => $user->username]],
            ]);
    }

    public function test_unauthenticated_user_cannot_get_profile(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    // ── Check Username ─────────────────────────────────────

    public function test_check_username_available(): void
    {
        $response = $this->getJson('/api/v1/auth/check-username/newuser');

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => ['available' => true]]);
    }

    public function test_check_username_taken(): void
    {
        User::factory()->create(['username' => 'existing']);

        $response = $this->getJson('/api/v1/auth/check-username/existing');

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => ['available' => false]]);
    }
}
