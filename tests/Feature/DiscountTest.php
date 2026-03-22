<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Gig;
use App\Models\GigDiscount;
use App\Models\GigPackage;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    private function createGigWithPackage($biz): array
    {
        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);

        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'Test Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);

        $package = GigPackage::create([
            'gig_id' => $gig->id, 'type' => 'basic', 'name' => 'Basic',
            'price' => 100.00, 'delivery_days' => 3,
        ]);

        return [$gig, $package];
    }

    // ── Create Discount ────────────────────────────────────

    public function test_business_can_create_discount(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        $response = $this->actingAs($biz)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 20,
            'expires_at'       => now()->addDays(7)->toISOString(),
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('gig_discounts', [
            'gig_package_id'   => $package->id,
            'discount_percent' => 20,
            'original_price'   => 100.00,
            'discounted_price' => 80.00,
            'is_active'        => true,
        ]);
    }

    public function test_discount_percent_range(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        // Too low
        $response = $this->actingAs($biz)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 0,
        ]);
        $response->assertStatus(422);

        // Too high
        $response = $this->actingAs($biz)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 91,
        ]);
        $response->assertStatus(422);
    }

    public function test_discount_price_calculation(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        $this->actingAs($biz)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 30,
        ]);

        $discount = GigDiscount::where('gig_package_id', $package->id)->first();
        $this->assertEquals(70.00, $discount->discounted_price);
        $this->assertEquals(100.00, $discount->original_price);
    }

    public function test_cannot_add_discount_when_active_exists(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        // First discount
        $this->actingAs($biz)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 10,
        ])->assertStatus(201);

        // Second should fail
        $response = $this->actingAs($biz)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 20,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    // ── Update Discount ────────────────────────────────────

    public function test_can_update_discount(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        $discount = GigDiscount::create([
            'gig_package_id'   => $package->id,
            'discount_percent' => 10,
            'original_price'   => 100,
            'discounted_price' => 90,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($biz)->putJson("/api/v1/discounts/{$discount->id}", [
            'discount_percent' => 25,
        ]);

        $response->assertOk();
        $discount->refresh();
        $this->assertEquals(25, $discount->discount_percent);
        $this->assertEquals(75.00, $discount->discounted_price);
    }

    public function test_can_deactivate_discount(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        $discount = GigDiscount::create([
            'gig_package_id'   => $package->id,
            'discount_percent' => 10,
            'original_price'   => 100,
            'discounted_price' => 90,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($biz)->putJson("/api/v1/discounts/{$discount->id}", [
            'is_active' => false,
        ]);

        $response->assertOk();
        $this->assertFalse($discount->fresh()->is_active);
    }

    // ── Delete Discount ────────────────────────────────────

    public function test_can_delete_discount(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        $discount = GigDiscount::create([
            'gig_package_id'   => $package->id,
            'discount_percent' => 10,
            'original_price'   => 100,
            'discounted_price' => 90,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($biz)->deleteJson("/api/v1/discounts/{$discount->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('gig_discounts', ['id' => $discount->id]);
    }

    // ── List Discounts ─────────────────────────────────────

    public function test_can_list_gig_discounts(): void
    {
        $biz = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($biz);

        GigDiscount::create([
            'gig_package_id'   => $package->id,
            'discount_percent' => 15,
            'original_price'   => 100,
            'discounted_price' => 85,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($biz)->getJson("/api/v1/gigs/{$gig->id}/discounts");

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Non-owner cannot manage ────────────────────────────

    public function test_non_owner_cannot_create_discount(): void
    {
        $owner = $this->createBusiness();
        $other = $this->createBusiness();
        [$gig, $package] = $this->createGigWithPackage($owner);

        $response = $this->actingAs($other)->postJson("/api/v1/packages/{$package->id}/discounts", [
            'discount_percent' => 20,
        ]);

        $response->assertStatus(404);
    }
}
