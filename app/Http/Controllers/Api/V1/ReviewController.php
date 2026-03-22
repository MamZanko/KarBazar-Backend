<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Gig;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends ApiController
{
    /**
     * GET /gigs/{gigId}/reviews — list reviews for a gig
     */
    public function index(string $gigId, Request $request): JsonResponse
    {
        $gig = Gig::findOrFail($gigId);

        $query = Review::where('gig_id', $gig->id)
            ->with('reviewer:id,name,username,avatar_url');

        // Filter by rating
        if ($rating = $request->query('rating')) {
            $query->where('rating', $rating);
        }

        // Sort
        $sortBy = $request->query('sort', 'created_at');
        $allowedSorts = ['created_at', 'rating'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $request->query('direction', 'desc') === 'asc' ? 'asc' : 'desc');
        }

        $perPage = min((int) $request->query('per_page', 10), 50);
        $reviews = $query->paginate($perPage);

        $reviews->getCollection()->transform(fn ($r) => $this->formatReview($r));

        return $this->paginated($reviews, 'Reviews retrieved');
    }

    /**
     * POST /gigs/{gigId}/reviews — create a review
     */
    public function store(string $gigId, Request $request): JsonResponse
    {
        $user = $request->user();
        $gig = Gig::findOrFail($gigId);

        // Cannot review own gig
        if ($gig->user_id === $user->id) {
            return $this->error('You cannot review your own gig', 422);
        }

        // Check if already reviewed
        if (Review::where('gig_id', $gig->id)->where('reviewer_id', $user->id)->exists()) {
            return $this->error('You have already reviewed this gig', 422);
        }

        $validated = $request->validate([
            'rating'  => ['required', 'numeric', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:500'],
        ]);

        // Check if verified buyer (has a completed order for this gig)
        $isVerifiedBuyer = Order::where('gig_id', $gig->id)
            ->where('client_id', $user->id)
            ->where('status', 'completed')
            ->exists();

        $review = Review::create([
            'gig_id'            => $gig->id,
            'reviewer_id'       => $user->id,
            'rating'            => $validated['rating'],
            'comment'           => $validated['comment'],
            'is_verified_buyer' => $isVerifiedBuyer,
        ]);

        $review->load('reviewer:id,name,username,avatar_url');

        return $this->success($this->formatReview($review), 'Review submitted', 201);
    }

    /**
     * PUT /reviews/{id} — edit a review (owner only, marks as edited)
     */
    public function update(string $id, Request $request): JsonResponse
    {
        $review = Review::where('reviewer_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'rating'  => ['sometimes', 'numeric', 'min:1', 'max:5'],
            'comment' => ['sometimes', 'string', 'max:500'],
        ]);

        $review->update(array_merge($validated, [
            'is_edited' => true,
            'edited_at' => now(),
        ]));

        $review->load('reviewer:id,name,username,avatar_url');

        return $this->success($this->formatReview($review), 'Review updated');
    }

    /**
     * DELETE /reviews/{id} — delete a review (owner or admin)
     */
    public function destroy(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $review = Review::findOrFail($id);

        if ($review->reviewer_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Unauthorized', 403);
        }

        $review->delete();

        return $this->success(null, 'Review deleted');
    }

    /**
     * POST /reviews/{id}/report — report a review
     */
    public function report(string $id, Request $request): JsonResponse
    {
        $review = Review::findOrFail($id);

        if ($review->reviewer_id === $request->user()->id) {
            return $this->error('You cannot report your own review', 422);
        }

        $review->update(['is_reported' => true]);

        return $this->success(null, 'Review reported');
    }

    private function formatReview(Review $r): array
    {
        return [
            'id'                => $r->id,
            'rating'            => (float) $r->rating,
            'comment'           => $r->comment,
            'is_verified_buyer' => $r->is_verified_buyer,
            'is_edited'         => $r->is_edited,
            'edited_at'         => $r->edited_at?->toISOString() ?? null,
            'is_reported'       => $r->is_reported,
            'reviewer'          => $r->relationLoaded('reviewer') ? [
                'id'         => $r->reviewer->id,
                'name'       => $r->reviewer->name,
                'username'   => $r->reviewer->username,
                'avatar_url' => $r->reviewer->avatar_full_url,
            ] : null,
            'created_at' => $r->created_at?->toISOString(),
        ];
    }
}
