<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Gig;
use App\Models\GigPackage;
use App\Models\PlatformSetting;
use Tests\TestCase;

class GigTest extends TestCase
{
    private function makeCategory(): Category
    {
        return Category::create([
            'name'          => 'Web Development',
            'slug'          => 'web-development',
            'icon'          => 'code',
            'description'   => 'Web dev services',
            'display_order' => 1,
            'is_active'     => true,
        ]);
    }

    private function gigPayload(int $categoryId): array
    {
        return [
            'title'       => 'I will build a website',
            'description' => 'Professional web development service',
            'category_id' => $categoryId,
            'packages'    => [
                [
                    'type'          => 'basic',
                    'name'          => 'Basic',
                    'price'         => 50,
                    'delivery_days' => 3,
                    'description'   => 'One page site',
                    'features'      => ['1 page', 'Responsive'],
                ],
            ],
        ];
    }

    // ── Create Gig ─────────────────────────────────────────

    public function test_business_can_create_gig(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        $response = $this->actingAs($biz)->postJson('/api/v1/gigs', $this->gigPayload($cat->id));

        $response->assertStatus(201)
            ->assertJson(['success' => true, 'message' => 'Gig created successfully']);

        $this->assertDatabaseHas('gigs', [
            'user_id' => $biz->id,
            'title'   => 'I will build a website',
            'status'  => 'active',
        ]);

        $this->assertDatabaseHas('gig_packages', [
            'type'  => 'basic',
            'name'  => 'Basic',
            'price' => 50.00,
        ]);
    }

    public function test_client_cannot_create_gig(): void
    {
        $client = $this->createClient();
        $cat = $this->makeCategory();

        $response = $this->actingAs($client)->postJson('/api/v1/gigs', $this->gigPayload($cat->id));

        $response->assertStatus(403);
    }

    public function test_monthly_gig_limit_enforced(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        PlatformSetting::create(['key' => 'max_gigs_per_month', 'value' => '2']);

        // Create 2 gigs
        $monthYear = now()->format('Y-m');
        for ($i = 0; $i < 2; $i++) {
            Gig::create([
                'user_id'     => $biz->id,
                'title'       => "Gig $i",
                'description' => "Desc $i",
                'category_id' => $cat->id,
                'images'      => [],
                'status'      => 'active',
                'month_year'  => $monthYear,
                'monthly_posts_count' => $i + 1,
            ]);
        }

        // 3rd should fail
        $response = $this->actingAs($biz)->postJson('/api/v1/gigs', $this->gigPayload($cat->id));

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_gig_with_multiple_packages(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        $payload = $this->gigPayload($cat->id);
        $payload['packages'][] = [
            'type'          => 'standard',
            'name'          => 'Standard',
            'price'         => 100,
            'delivery_days' => 5,
        ];
        $payload['packages'][] = [
            'type'          => 'premium',
            'name'          => 'Premium',
            'price'         => 200,
            'delivery_days' => 7,
        ];

        $response = $this->actingAs($biz)->postJson('/api/v1/gigs', $payload);

        $response->assertStatus(201);

        $gig = Gig::where('user_id', $biz->id)->first();
        $this->assertEquals(3, $gig->packages()->count());
    }

    // ── Read Gigs ──────────────────────────────────────────

    public function test_can_list_active_gigs_publicly(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        Gig::create([
            'user_id' => $biz->id, 'title' => 'Active Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        Gig::create([
            'user_id' => $biz->id, 'title' => 'Paused Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'paused',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 2,
        ]);

        $response = $this->getJson('/api/v1/gigs');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_can_view_single_gig(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Test Gig', 'description' => 'Detail',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->getJson("/api/v1/gigs/{$gig->id}");

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => ['title' => 'Test Gig']]);
    }

    public function test_can_filter_gigs_by_category(): void
    {
        $biz = $this->createBusiness();
        $cat1 = $this->makeCategory();
        $cat2 = Category::create([
            'name' => 'Design', 'slug' => 'design', 'icon' => 'palette',
            'display_order' => 2, 'is_active' => true,
        ]);

        Gig::create([
            'user_id' => $biz->id, 'title' => 'Web Gig', 'description' => 'Desc',
            'category_id' => $cat1->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
        Gig::create([
            'user_id' => $biz->id, 'title' => 'Design Gig', 'description' => 'Desc',
            'category_id' => $cat2->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 2,
        ]);

        $response = $this->getJson('/api/v1/gigs?category=web-development');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Update Gig ─────────────────────────────────────────

    public function test_owner_can_update_gig(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Original', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($biz)->putJson("/api/v1/gigs/{$gig->id}", [
            'title' => 'Updated Title',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('gigs', ['id' => $gig->id, 'title' => 'Updated Title']);
    }

    public function test_non_owner_cannot_update_gig(): void
    {
        $owner = $this->createBusiness();
        $other = $this->createBusiness();
        $cat = $this->makeCategory();

        $gig = Gig::create([
            'user_id' => $owner->id, 'title' => 'Mine', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($other)->putJson("/api/v1/gigs/{$gig->id}", [
            'title' => 'Hacked',
        ]);

        $response->assertStatus(404); // findOrFail scoped to user
    }

    // ── Delete Gig ─────────────────────────────────────────

    public function test_owner_can_delete_gig(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'ToDelete', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($biz)->deleteJson("/api/v1/gigs/{$gig->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('gigs', ['id' => $gig->id]);
    }

    // ── My Gigs ────────────────────────────────────────────

    public function test_business_can_list_own_gigs(): void
    {
        $biz = $this->createBusiness();
        $cat = $this->makeCategory();

        Gig::create([
            'user_id' => $biz->id, 'title' => 'My Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $response = $this->actingAs($biz)->getJson('/api/v1/gigs/my');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Categories ─────────────────────────────────────────

    public function test_can_list_categories(): void
    {
        $this->makeCategory();
        Category::create([
            'name' => 'Design', 'slug' => 'design', 'icon' => 'palette',
            'display_order' => 2, 'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
