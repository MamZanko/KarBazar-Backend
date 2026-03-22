<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Gig;
use App\Models\GigDiscount;
use App\Models\GigPackage;
use App\Models\Order;
use Tests\TestCase;

class OrderTest extends TestCase
{
    private function createGigAndPackage($biz, float $price = 100): array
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
            'price' => $price, 'delivery_days' => 5,
        ]);

        return [$gig, $package];
    }

    // ── Place Order ────────────────────────────────────────

    public function test_client_can_place_order(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $response = $this->actingAs($client)->postJson('/api/v1/orders', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true, 'message' => 'Order placed successfully']);

        $this->assertDatabaseHas('orders', [
            'gig_id'      => $gig->id,
            'client_id'   => $client->id,
            'business_id' => $biz->id,
            'package_id'  => $package->id,
            'status'      => 'placed',
            'price'       => 100.00,
        ]);
    }

    public function test_business_cannot_place_order(): void
    {
        $biz = $this->createBusiness();
        $other = $this->createBusiness();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $response = $this->actingAs($other)->postJson('/api/v1/orders', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_order_own_gig(): void
    {
        $biz = $this->createBusiness();
        // Make this user also a client for the test
        $biz->update(['role' => 'client']);
        $biz->syncRoles(['client']);

        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);
        $gig = Gig::create([
            'user_id' => $biz->id, 'title' => 'My Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
        $package = GigPackage::create([
            'gig_id' => $gig->id, 'type' => 'basic', 'name' => 'Basic',
            'price' => 100, 'delivery_days' => 5,
        ]);

        $response = $this->actingAs($biz)->postJson('/api/v1/orders', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'You cannot order your own gig']);
    }

    public function test_order_uses_discounted_price(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz, 100);

        GigDiscount::create([
            'gig_package_id'   => $package->id,
            'discount_percent' => 20,
            'original_price'   => 100,
            'discounted_price' => 80,
            'is_active'        => true,
        ]);

        $response = $this->actingAs($client)->postJson('/api/v1/orders', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(201);

        $order = Order::where('client_id', $client->id)->first();
        $this->assertEquals(80.00, (float) $order->price);
    }

    // ── Status Transitions ─────────────────────────────────

    public function test_business_can_start_order(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $order = Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'placed', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($biz)->putJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'in_progress',
        ]);

        $response->assertOk();
        $this->assertEquals('in_progress', $order->fresh()->status);
    }

    public function test_client_cannot_start_order(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $order = Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'placed', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($client)->putJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'in_progress',
        ]);

        $response->assertStatus(403);
    }

    public function test_client_can_complete_delivered_order(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $order = Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'delivered', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($client)->putJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'completed',
        ]);

        $response->assertOk();
        $this->assertEquals('completed', $order->fresh()->status);
    }

    public function test_invalid_status_transition_rejected(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $order = Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'placed', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        // Cannot go directly from placed to completed
        $response = $this->actingAs($client)->putJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'completed',
        ]);

        $response->assertStatus(422);
    }

    // ── Deliver Order ──────────────────────────────────────

    public function test_business_can_deliver_order(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $order = Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'in_progress', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($biz)->postJson("/api/v1/orders/{$order->id}/deliver", [
            'delivery_message' => 'Here is your completed work!',
        ]);

        $response->assertOk();
        $order->refresh();
        $this->assertEquals('delivered', $order->status);
        $this->assertEquals('Here is your completed work!', $order->delivery_message);
    }

    // ── List Orders ────────────────────────────────────────

    public function test_user_can_list_orders(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'placed', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($client)->getJson('/api/v1/orders');

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ── Order Stats ────────────────────────────────────────

    public function test_can_get_order_stats(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'completed', 'price' => 100, 'due_date' => now(),
        ]);
        Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'placed', 'price' => 50, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($biz)->getJson('/api/v1/orders/stats');

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => [
                'total'           => 2,
                'completed'       => 1,
                'total_earnings'  => 100.0,
            ]]);
    }

    // ── Authorization ──────────────────────────────────────

    public function test_unauthorized_user_cannot_view_order(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $stranger = $this->createClient();
        [$gig, $package] = $this->createGigAndPackage($biz);

        $order = Order::create([
            'gig_id' => $gig->id, 'client_id' => $client->id,
            'business_id' => $biz->id, 'package_id' => $package->id,
            'status' => 'placed', 'price' => 100, 'due_date' => now()->addDays(5),
        ]);

        $response = $this->actingAs($stranger)->getJson("/api/v1/orders/{$order->id}");

        $response->assertStatus(403);
    }
}
