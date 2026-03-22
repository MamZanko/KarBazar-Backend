<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ProfileView;
use App\Models\User;
use App\Models\UserLanguage;
use App\Models\UserSkill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends ApiController
{
    /**
     * GET /users — list all business accounts (public browsing)
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::business()->notBanned()->with(['skills', 'languages']);

        // Search by name or username (escape wildcards)
        if ($search = $request->query('search')) {
            $escaped = str_replace(['%', '_'], ['\%', '\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                  ->orWhere('username', 'like', "%{$escaped}%")
                  ->orWhere('type_of_business', 'like', "%{$escaped}%");
            });
        }

        // Filter by availability
        if ($request->has('available')) {
            $query->where('availability', $request->boolean('available'));
        }

        // Filter by top_rated
        if ($request->boolean('top_rated')) {
            $query->where('top_rated', true);
        }

        // Filter by location
        if ($location = $request->query('location')) {
            $escapedLoc = str_replace(['%', '_'], ['\%', '\_'], $location);
            $query->where('location', 'like', "%{$escapedLoc}%");
        }

        // Sort
        $sortBy = $request->query('sort', 'created_at');
        $sortDir = $request->query('direction', 'desc');
        $allowedSorts = ['created_at', 'name', 'response_time'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        }

        $perPage = min((int) $request->query('per_page', 12), 50);
        $users = $query->paginate($perPage);

        $users->getCollection()->transform(fn ($user) => $this->formatPublicProfile($user));

        return $this->paginated($users, 'Business accounts retrieved');
    }

    /**
     * GET /users/{username} — public profile
     */
    public function show(string $username, Request $request): JsonResponse
    {
        $user = User::where('username', $username)
            ->notBanned()
            ->with(['skills', 'languages', 'gigs' => function ($q) {
                $q->where('status', 'active')->with(['category', 'packages.activeDiscount', 'reviews']);
            }, 'experience', 'projects.media', 'certifications'])
            ->withCount('profileViews')
            ->firstOrFail();

        // Record profile view
        if ($request->user() && $request->user()->id !== $user->id) {
            ProfileView::updateOrCreate(
                ['profile_id' => $user->id, 'viewer_id' => $request->user()->id],
                ['viewed_at' => now()]
            );
        }

        // Compute review stats from already-loaded gigs→reviews (avoid extra join query)
        $allReviews = $user->gigs->flatMap->reviews;
        $totalReviews = $allReviews->count();
        $avgRating = $totalReviews > 0 ? round($allReviews->avg('rating'), 1) : 0;

        $profileData = $this->formatPublicProfile($user);
        $profileData['gigs'] = $user->gigs->map(fn ($gig) => [
            'id'         => $gig->id,
            'title'      => $gig->title,
            'category'   => $gig->category?->name,
            'images'     => $gig->images,
            'status'     => $gig->status,
            'packages'   => $gig->packages->map(fn ($pkg) => [
                'id'             => $pkg->id,
                'type'           => $pkg->type,
                'name'           => $pkg->name,
                'price'          => $pkg->price,
                'final_price'    => $pkg->final_price,
                'delivery_days'  => $pkg->delivery_days,
                'discount_percent' => $pkg->active_discount_percent,
            ]),
        ]);
        $profileData['experience'] = $user->experience->map(fn ($exp) => [
            'id'          => $exp->id,
            'title'       => $exp->title,
            'company'     => $exp->company,
            'start_date'  => $exp->start_date,
            'end_date'    => $exp->end_date,
            'description' => $exp->description,
        ]);
        $profileData['projects'] = $user->projects->map(fn ($proj) => [
            'id'          => $proj->id,
            'title'       => $proj->title,
            'description' => $proj->description,
            'media_type'  => $proj->media_type,
            'media'       => $proj->media->map(fn ($m) => [
                'id'        => $m->id,
                'file_url'  => $m->file_full_url,
                'file_type' => $m->file_type,
            ]),
        ]);
        $profileData['certifications'] = $user->certifications->map(fn ($c) => [
            'id'          => $c->id,
            'title'       => $c->title,
            'issuer'      => $c->issuer,
            'image_url'   => $c->image_full_url,
            'uploaded_at' => $c->uploaded_at?->toISOString(),
        ]);
        $profileData['review_stats'] = [
            'avg_rating'    => $avgRating,
            'total_reviews' => $totalReviews,
        ];
        $profileData['profile_views_count'] = $user->profile_views_count;

        return $this->success($profileData, 'Profile retrieved');
    }

    /**
     * GET /users/me/saved — get saved businesses for authenticated user
     */
    public function savedBusinesses(Request $request): JsonResponse
    {
        $user = $request->user();

        $saved = $user->savedBusinesses()
            ->with(['skills', 'languages'])
            ->paginate(12);

        $saved->getCollection()->transform(fn ($b) => $this->formatPublicProfile($b));

        return $this->paginated($saved, 'Saved businesses retrieved');
    }

    /**
     * POST /users/{userId}/save — toggle save/unsave a business
     */
    public function toggleSave(string $userId, Request $request): JsonResponse
    {
        $user = $request->user();
        $business = User::where('id', $userId)->where('role', 'business')->firstOrFail();

        if ($user->id === $business->id) {
            return $this->error('You cannot save your own profile', 422);
        }

        $existing = $user->savedBusinesses()->where('business_id', $business->id)->first();

        if ($existing) {
            $user->savedBusinesses()->detach($business->id);
            return $this->success(['saved' => false], 'Business removed from saved');
        }

        $user->savedBusinesses()->attach($business->id, ['saved_at' => now()]);
        return $this->success(['saved' => true], 'Business saved');
    }

    /**
     * Format a public profile response.
     */
    private function formatPublicProfile(User $user): array
    {
        return [
            'id'               => $user->id,
            'name'             => $user->name,
            'username'         => $user->username,
            'role'             => $user->role,
            'avatar_url'       => $user->avatar_full_url,
            'cover_url'        => $user->cover_full_url,
            'bio'              => $user->bio,
            'type_of_business' => $user->type_of_business,
            'location'         => $user->location,
            'website'          => $user->website,
            'availability'     => $user->availability,
            'top_rated'        => $user->top_rated,
            'response_time'    => $user->response_time,
            'avg_pricing'      => $user->avg_pricing,
            'created_at'       => $user->created_at?->toISOString(),
            'skills'           => $user->relationLoaded('skills')
                ? $user->skills->pluck('skill_name')->toArray()
                : [],
            'languages'        => $user->relationLoaded('languages')
                ? $user->languages->pluck('language_name')->toArray()
                : [],
        ];
    }
}
