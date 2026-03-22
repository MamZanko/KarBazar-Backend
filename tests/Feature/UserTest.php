<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSkill;
use App\Models\UserLanguage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserTest extends TestCase
{
    // ── Public Profile ─────────────────────────────────────

    public function test_can_list_business_users(): void
    {
        $this->createBusiness(['name' => 'Biz One']);
        $this->createBusiness(['name' => 'Biz Two']);
        $this->createClient(['name' => 'Client One']);

        $response = $this->getJson('/api/v1/users');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(2, 'data');
    }

    public function test_can_view_public_profile(): void
    {
        $biz = $this->createBusiness(['username' => 'bizuser']);

        $response = $this->getJson('/api/v1/users/bizuser');

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => ['username' => 'bizuser']]);
    }

    public function test_banned_user_profile_not_visible(): void
    {
        $this->createBusiness(['username' => 'banned', 'is_banned' => true]);

        $response = $this->getJson('/api/v1/users/banned');

        $response->assertStatus(404);
    }

    // ── Profile Update ─────────────────────────────────────

    public function test_user_can_update_profile(): void
    {
        $user = $this->createClient();

        $response = $this->actingAs($user)->putJson('/api/v1/profile', [
            'name'     => 'Updated Name',
            'bio'      => 'My bio text.',
            'location' => 'New York',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', [
            'id'       => $user->id,
            'name'     => 'Updated Name',
            'bio'      => 'My bio text.',
            'location' => 'New York',
        ]);
    }

    public function test_business_can_update_business_fields(): void
    {
        $biz = $this->createBusiness();

        $response = $this->actingAs($biz)->putJson('/api/v1/profile', [
            'type_of_business' => 'Consulting',
            'availability'     => false,
            'response_time'    => '2 hours',
            'avg_pricing'      => '$200-400',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('users', [
            'id'               => $biz->id,
            'type_of_business' => 'Consulting',
            'availability'     => false,
        ]);
    }

    // ── Username Change ────────────────────────────────────

    public function test_user_can_change_username(): void
    {
        $user = $this->createClient(['username' => 'oldname', 'username_changed_at' => null]);

        $response = $this->actingAs($user)->putJson('/api/v1/profile/username', [
            'username' => 'newname',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'username' => 'newname']);
    }

    public function test_username_change_30_day_cooldown(): void
    {
        $user = $this->createClient([
            'username'            => 'current',
            'username_changed_at' => now()->subDays(10),
        ]);

        $response = $this->actingAs($user)->putJson('/api/v1/profile/username', [
            'username' => 'wannachange',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    // ── Avatar Upload ──────────────────────────────────────

    public function test_user_can_upload_avatar(): void
    {
        Storage::fake('public');
        $user = $this->createClient();

        $response = $this->actingAs($user)->postJson('/api/v1/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertNotNull($user->avatar_url);
        $this->assertTrue(Storage::disk('public')->exists($user->avatar_url));
    }

    // ── Cover Upload ───────────────────────────────────────

    public function test_user_can_upload_cover(): void
    {
        Storage::fake('public');
        $user = $this->createBusiness();

        $response = $this->actingAs($user)->postJson('/api/v1/profile/cover', [
            'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 400),
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertNotNull($user->cover_url);
    }

    // ── Skills ─────────────────────────────────────────────

    public function test_user_can_update_skills(): void
    {
        $user = $this->createBusiness();

        $response = $this->actingAs($user)->putJson('/api/v1/profile/skills', [
            'skills' => ['PHP', 'Laravel', 'React'],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data.skills');

        $skills = $response->json('data.skills');
        $this->assertEqualsCanonicalizing(['PHP', 'Laravel', 'React'], $skills);

        $this->assertEquals(3, UserSkill::where('user_id', $user->id)->count());
    }

    // ── Languages ──────────────────────────────────────────

    public function test_user_can_update_languages(): void
    {
        $user = $this->createBusiness();

        $response = $this->actingAs($user)->putJson('/api/v1/profile/languages', [
            'languages' => ['English', 'Kurdish'],
        ]);

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => ['languages' => ['English', 'Kurdish']]]);

        $this->assertEquals(2, UserLanguage::where('user_id', $user->id)->count());
    }

    // ── Password Change ────────────────────────────────────

    public function test_user_can_change_password(): void
    {
        $user = $this->createClient();

        $response = $this->actingAs($user)->putJson('/api/v1/profile/password', [
            'current_password'      => 'password',
            'password'              => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'Password changed successfully']);
    }

    public function test_password_change_fails_with_wrong_current(): void
    {
        $user = $this->createClient();

        $response = $this->actingAs($user)->putJson('/api/v1/profile/password', [
            'current_password'      => 'wrongpassword',
            'password'              => 'NewPassword1',
            'password_confirmation' => 'NewPassword1',
        ]);

        $response->assertStatus(422);
    }

    // ── Saved Businesses ───────────────────────────────────

    public function test_client_can_save_and_unsave_business(): void
    {
        $client = $this->createClient();
        $biz = $this->createBusiness();

        // Save
        $response = $this->actingAs($client)->postJson("/api/v1/users/{$biz->id}/save");
        $response->assertOk();

        $this->assertDatabaseHas('saved_businesses', [
            'user_id'     => $client->id,
            'business_id' => $biz->id,
        ]);

        // Unsave (toggle)
        $response = $this->actingAs($client)->postJson("/api/v1/users/{$biz->id}/save");
        $response->assertOk();

        $this->assertDatabaseMissing('saved_businesses', [
            'user_id'     => $client->id,
            'business_id' => $biz->id,
        ]);
    }

    // ── Unauthenticated Access ─────────────────────────────

    public function test_unauthenticated_cannot_update_profile(): void
    {
        $response = $this->putJson('/api/v1/profile', ['name' => 'Hacker']);

        $response->assertStatus(401);
    }
}
