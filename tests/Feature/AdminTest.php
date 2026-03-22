<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Gig;
use App\Models\GigPackage;
use App\Models\News;
use App\Models\Notification;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Review;
use App\Models\RoleRequest;
use App\Models\Sponsorship;
use App\Models\User;
use Tests\TestCase;

class AdminTest extends TestCase
{
    // ── Access Control ─────────────────────────────────────

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $client = $this->createClient();

        $response = $this->actingAs($client)->getJson('/api/v1/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_unauthenticated_cannot_access_admin(): void
    {
        $response = $this->getJson('/api/v1/admin/dashboard');
        $response->assertStatus(401);
    }

    // ── Dashboard ──────────────────────────────────────────

    public function test_admin_can_view_dashboard(): void
    {
        $admin = $this->createAdmin();
        $this->createBusiness();
        $this->createClient();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => [
                'total_users', 'total_businesses', 'total_clients',
                'total_gigs', 'total_orders', 'total_revenue',
            ]]);
    }

    // ── User Management ────────────────────────────────────

    public function test_admin_can_list_users(): void
    {
        $admin = $this->createAdmin();
        $this->createBusiness();
        $this->createClient();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/users');

        $response->assertOk()
            ->assertJson(['success' => true]);

        // 3 users total (admin + business + client)
        $this->assertGreaterThanOrEqual(3, $response->json('meta.total'));
    }

    public function test_admin_can_ban_user(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createClient();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$user->id}/ban", [
            'ban_reason' => 'Spam behavior',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'User banned']);

        $user->refresh();
        $this->assertTrue($user->is_banned);
        $this->assertEquals('Spam behavior', $user->ban_reason);
    }

    public function test_cannot_ban_admin(): void
    {
        $admin = $this->createAdmin();
        $other = $this->createAdmin();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$other->id}/ban", [
            'ban_reason' => 'Try to ban admin',
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_can_unban_user(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createClient(['is_banned' => true, 'ban_reason' => 'Old reason']);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$user->id}/unban");

        $response->assertOk();
        $this->assertFalse($user->fresh()->is_banned);
    }

    public function test_admin_can_toggle_top_rated(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness(['top_rated' => false]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$biz->id}/top-rated");

        $response->assertOk()
            ->assertJson(['data' => ['top_rated' => true]]);
    }

    public function test_admin_can_change_user_role(): void
    {
        $admin = $this->createAdmin();
        $client = $this->createClient();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$client->id}/role", [
            'role' => 'business',
        ]);

        $response->assertOk()
            ->assertJson(['data' => ['role' => 'business']]);

        $this->assertEquals('business', $client->fresh()->role);
    }

    // ── Role Requests ──────────────────────────────────────

    public function test_admin_can_list_role_requests(): void
    {
        $admin = $this->createAdmin();
        $client = $this->createClient();

        RoleRequest::create([
            'user_id'        => $client->id,
            'requested_role' => 'business',
            'reason'         => 'I want to sell services',
            'status'         => 'pending',
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/role-requests');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_can_approve_role_request(): void
    {
        $admin = $this->createAdmin();
        $client = $this->createClient();

        $roleReq = RoleRequest::create([
            'user_id'        => $client->id,
            'requested_role' => 'business',
            'reason'         => 'I want to sell',
            'status'         => 'pending',
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/role-requests/{$roleReq->id}/approve");

        $response->assertOk();
        $this->assertEquals('approved', $roleReq->fresh()->status);
        $this->assertEquals('business', $client->fresh()->role);
    }

    public function test_admin_can_reject_role_request(): void
    {
        $admin = $this->createAdmin();
        $client = $this->createClient();

        $roleReq = RoleRequest::create([
            'user_id'        => $client->id,
            'requested_role' => 'business',
            'reason'         => 'I want to sell',
            'status'         => 'pending',
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/role-requests/{$roleReq->id}/reject", [
            'rejection_reason' => 'Insufficient information',
        ]);

        $response->assertOk();
        $this->assertEquals('rejected', $roleReq->fresh()->status);
    }

    // ── Gig Management ─────────────────────────────────────

    public function test_admin_can_list_gigs(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);

        Gig::create([
            'user_id' => $biz->id, 'title' => 'A Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/gigs');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_can_change_gig_status(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);

        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'A Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/gigs/{$gig->id}/status", [
            'status' => 'paused',
        ]);

        $response->assertOk()
            ->assertJson(['data' => ['status' => 'paused']]);
    }

    // ── Review Management ──────────────────────────────────

    public function test_admin_can_view_reported_reviews(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();
        $client = $this->createClient();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        Review::create([
            'gig_id' => $gig->id, 'reviewer_id' => $client->id,
            'rating' => 1, 'comment' => 'Bad review text', 'is_reported' => true,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/reviews/reported');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_admin_can_delete_review(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();
        $client = $this->createClient();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
        $review = Review::create([
            'gig_id' => $gig->id, 'reviewer_id' => $client->id,
            'rating' => 1, 'comment' => 'To be deleted text',
        ]);

        $response = $this->actingAs($admin)->deleteJson("/api/v1/admin/reviews/{$review->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_can_dismiss_report(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();
        $client = $this->createClient();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
        $review = Review::create([
            'gig_id' => $gig->id, 'reviewer_id' => $client->id,
            'rating' => 2, 'comment' => 'Reported review text', 'is_reported' => true,
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/reviews/{$review->id}/dismiss");

        $response->assertOk();
        $this->assertFalse($review->fresh()->is_reported);
    }

    // ── Category Management ────────────────────────────────

    public function test_admin_can_create_category(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/categories', [
            'name'          => 'Mobile Development',
            'icon'          => 'mobile',
            'description'   => 'Mobile app dev',
            'display_order' => 1,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('categories', [
            'name' => 'Mobile Development',
            'slug' => 'mobile-development',
        ]);
    }

    public function test_admin_can_update_category(): void
    {
        $admin = $this->createAdmin();
        $cat = Category::create([
            'name' => 'Old Name', 'slug' => 'old-name', 'icon' => 'old',
            'display_order' => 1, 'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/categories/{$cat->id}", [
            'name' => 'New Name',
        ]);

        $response->assertOk();
        $this->assertEquals('new-name', $cat->fresh()->slug);
    }

    public function test_admin_can_delete_empty_category(): void
    {
        $admin = $this->createAdmin();
        $cat = Category::create([
            'name' => 'Empty', 'slug' => 'empty', 'icon' => 'x',
            'display_order' => 1, 'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->deleteJson("/api/v1/admin/categories/{$cat->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);
    }

    public function test_admin_cannot_delete_category_with_gigs(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();
        $cat = Category::create([
            'name' => 'HasGigs', 'slug' => 'has-gigs', 'icon' => 'x',
            'display_order' => 1, 'is_active' => true,
        ]);
        Gig::create([
            'user_id' => $biz->id, 'title' => 'A Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($admin)->deleteJson("/api/v1/admin/categories/{$cat->id}");

        $response->assertStatus(422);
    }

    // ── Sponsorships ───────────────────────────────────────

    public function test_admin_can_create_sponsorship(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Sponsored Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/sponsorships', [
            'gig_id'     => $gig->id,
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addMonth()->toDateString(),
            'amount'     => 500,
        ]);

        $response->assertStatus(201);
        $this->assertTrue($gig->fresh()->is_sponsored);
    }

    public function test_admin_can_delete_sponsorship(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'is_sponsored' => true,
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
        $sp = Sponsorship::create([
            'gig_id'     => $gig->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date'   => now()->addMonth()->toDateString(),
            'amount'     => 500,
            'is_active'  => true,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->deleteJson("/api/v1/admin/sponsorships/{$sp->id}");

        $response->assertOk();
        $this->assertFalse($gig->fresh()->is_sponsored);
    }

    // ── Settings ───────────────────────────────────────────

    public function test_admin_can_get_settings(): void
    {
        $admin = $this->createAdmin();
        PlatformSetting::create(['key' => 'site_name', 'value' => 'KarBazar']);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/settings');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_admin_can_update_settings(): void
    {
        $admin = $this->createAdmin();
        PlatformSetting::create(['key' => 'site_name', 'value' => 'KarBazar']);

        $response = $this->actingAs($admin)->putJson('/api/v1/admin/settings', [
            'settings' => [
                ['key' => 'site_name', 'value' => 'NewName'],
                ['key' => 'max_gigs_per_month', 'value' => '10'],
            ],
        ]);

        $response->assertOk();
        $this->assertEquals('NewName', PlatformSetting::getValue('site_name'));
        $this->assertEquals(10, PlatformSetting::getInt('max_gigs_per_month'));
    }

    // ── News Management ────────────────────────────────────

    public function test_admin_can_create_news(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/news', [
            'title'   => 'Big Update',
            'content' => 'We have exciting new features!',
            'excerpt' => 'New features released',
            'status'  => 'published',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('news', ['title' => 'Big Update', 'status' => 'published']);
    }

    public function test_admin_can_update_news(): void
    {
        $admin = $this->createAdmin();
        $news = News::create([
            'title'     => 'Old Title',
            'slug'      => 'old-title-xyz',
            'content'   => 'Old content',
            'author_id' => $admin->id,
            'status'    => 'draft',
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/news/{$news->id}", [
            'title'  => 'New Title',
            'status' => 'published',
        ]);

        $response->assertOk();
        $news->refresh();
        $this->assertEquals('New Title', $news->title);
        $this->assertEquals('published', $news->status);
    }

    public function test_admin_can_delete_news(): void
    {
        $admin = $this->createAdmin();
        $news = News::create([
            'title'     => 'To Delete',
            'slug'      => 'to-delete-xyz',
            'content'   => 'Content',
            'author_id' => $admin->id,
            'status'    => 'draft',
        ]);

        $response = $this->actingAs($admin)->deleteJson("/api/v1/admin/news/{$news->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('news', ['id' => $news->id]);
    }

    // ── Admin Orders ───────────────────────────────────────

    public function test_admin_can_list_all_orders(): void
    {
        $admin = $this->createAdmin();
        $biz = $this->createBusiness();
        $client = $this->createClient();

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
        $pkg = GigPackage::create([
            'gig_id' => $gig->id, 'type' => 'basic', 'name' => 'Basic',
            'price' => 100, 'delivery_days' => 5,
        ]);
        Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $pkg->id,
            'status' => 'placed', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/orders');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
