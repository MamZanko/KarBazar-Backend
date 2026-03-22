<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Gig;
use App\Models\GigPackage;
use App\Models\Order;
use App\Models\Review;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    private function createGig($biz): Gig
    {
        $cat = Category::create([
            'name' => 'Dev', 'slug' => 'dev', 'icon' => 'code',
            'display_order' => 1, 'is_active' => true,
        ]);

        return Gig::create([
            'user_id' => $biz->id, 'title' => 'Test Gig', 'description' => 'Desc',
            'category_id' => $cat->id, 'images' => [], 'status' => 'active',
            'month_year' => now()->format('Y-m'), 'monthly_posts_count' => 1,
        ]);
    }

    // ── Create Review ──────────────────────────────────────

    public function test_user_can_create_review(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $response = $this->actingAs($client)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating'  => 4.5,
            'comment' => 'Excellent service provided!',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('reviews', [
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 4.5,
        ]);
    }

    public function test_cannot_review_own_gig(): void
    {
        $biz = $this->createBusiness();
        $gig = $this->createGig($biz);

        $response = $this->actingAs($biz)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating'  => 5,
            'comment' => 'Self review attempt',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'You cannot review your own gig']);
    }

    public function test_cannot_review_same_gig_twice(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 4,
            'comment'     => 'First review',
        ]);

        $response = $this->actingAs($client)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating'  => 5,
            'comment' => 'Duplicate attempt',
        ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'You have already reviewed this gig']);
    }

    public function test_review_rating_validation(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        // Rating too high
        $response = $this->actingAs($client)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating'  => 6,
            'comment' => 'Too high',
        ]);
        $response->assertStatus(422);
    }

    public function test_review_comment_required(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $response = $this->actingAs($client)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating' => 4,
        ]);

        $response->assertStatus(422);
    }

    // ── Verified Buyer ─────────────────────────────────────

    public function test_verified_buyer_flag_set(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $package = GigPackage::create([
            'gig_id' => $gig->id, 'type' => 'basic', 'name' => 'Basic',
            'price' => 50, 'delivery_days' => 3,
        ]);

        // Completed order
        Order::create([
            'gig_id'      => $gig->id,
            'client_id'   => $client->id,
            'business_id' => $biz->id,
            'package_id'  => $package->id,
            'status'      => 'completed',
            'price'       => 50,
            'due_date'    => now()->addDays(3),
        ]);

        $response = $this->actingAs($client)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating'  => 5,
            'comment' => 'Verified buyer review',
        ]);

        $response->assertStatus(201);
        $review = Review::where('reviewer_id', $client->id)->first();
        $this->assertTrue($review->is_verified_buyer);
    }

    public function test_non_buyer_not_verified(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $response = $this->actingAs($client)->postJson("/api/v1/gigs/{$gig->id}/reviews", [
            'rating'  => 3,
            'comment' => 'Non buyer review text',
        ]);

        $response->assertStatus(201);
        $review = Review::where('reviewer_id', $client->id)->first();
        $this->assertFalse($review->is_verified_buyer);
    }

    // ── Update Review ──────────────────────────────────────

    public function test_reviewer_can_edit_review(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $review = Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 3,
            'comment'     => 'Original comment text',
        ]);

        $response = $this->actingAs($client)->putJson("/api/v1/reviews/{$review->id}", [
            'rating'  => 4,
            'comment' => 'Updated comment text',
        ]);

        $response->assertOk();
        $review->refresh();
        $this->assertEquals(4.0, (float) $review->rating);
        $this->assertTrue($review->is_edited);
    }

    public function test_non_reviewer_cannot_edit(): void
    {
        $biz = $this->createBusiness();
        $client1 = $this->createClient();
        $client2 = $this->createClient();
        $gig = $this->createGig($biz);

        $review = Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client1->id,
            'rating'      => 3,
            'comment'     => 'Not yours review text',
        ]);

        $response = $this->actingAs($client2)->putJson("/api/v1/reviews/{$review->id}", [
            'rating' => 1,
        ]);

        $response->assertStatus(404);
    }

    // ── Delete Review ──────────────────────────────────────

    public function test_reviewer_can_delete_review(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $review = Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 2,
            'comment'     => 'To delete this review',
        ]);

        $response = $this->actingAs($client)->deleteJson("/api/v1/reviews/{$review->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_can_delete_any_review(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $admin = $this->createAdmin();
        $gig = $this->createGig($biz);

        $review = Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 1,
            'comment'     => 'Admin will delete',
        ]);

        $response = $this->actingAs($admin)->deleteJson("/api/v1/reviews/{$review->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    // ── Report Review ──────────────────────────────────────

    public function test_can_report_review(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $reporter = $this->createClient();
        $gig = $this->createGig($biz);

        $review = Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 1,
            'comment'     => 'Inappropriate content here',
        ]);

        $response = $this->actingAs($reporter)->postJson("/api/v1/reviews/{$review->id}/report");

        $response->assertOk();
        $this->assertTrue($review->fresh()->is_reported);
    }

    public function test_cannot_report_own_review(): void
    {
        $biz = $this->createBusiness();
        $client = $this->createClient();
        $gig = $this->createGig($biz);

        $review = Review::create([
            'gig_id'      => $gig->id,
            'reviewer_id' => $client->id,
            'rating'      => 1,
            'comment'     => 'My own review text here',
        ]);

        $response = $this->actingAs($client)->postJson("/api/v1/reviews/{$review->id}/report");

        $response->assertStatus(422);
    }

    // ── List Reviews ───────────────────────────────────────

    public function test_can_list_gig_reviews(): void
    {
        $biz = $this->createBusiness();
        $client1 = $this->createClient();
        $client2 = $this->createClient();
        $gig = $this->createGig($biz);

        Review::create(['gig_id' => $gig->id, 'reviewer_id' => $client1->id, 'rating' => 4, 'comment' => 'Good service comment']);
        Review::create(['gig_id' => $gig->id, 'reviewer_id' => $client2->id, 'rating' => 5, 'comment' => 'Great service comment']);

        $response = $this->getJson("/api/v1/gigs/{$gig->id}/reviews");

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
