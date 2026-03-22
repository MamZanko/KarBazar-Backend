<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Category;
use App\Models\Gig;
use App\Models\GigPackage;
use App\Models\PlatformSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class GigController extends ApiController
{
    /**
     * GET /gigs — public browsing with filters
     */
    public function index(Request $request): JsonResponse
    {
        $query = Gig::active()
            ->with(['user:id,name,username,avatar_url,top_rated', 'category:id,name,slug', 'packages.activeDiscount'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        // Filter by category
        if ($categorySlug = $request->query('category')) {
            $category = Category::where('slug', $categorySlug)->first();
            if ($category) {
                $query->where('category_id', $category->id);
            }
        }

        // Search (escape wildcards to prevent LIKE injection)
        if ($search = $request->query('search')) {
            $escaped = str_replace(['%', '_'], ['\%', '\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                  ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        // Filter by price range (based on basic package price)
        if ($minPrice = $request->query('min_price')) {
            $query->whereHas('packages', fn ($q) => $q->where('type', 'basic')->where('price', '>=', $minPrice));
        }
        if ($maxPrice = $request->query('max_price')) {
            $query->whereHas('packages', fn ($q) => $q->where('type', 'basic')->where('price', '<=', $maxPrice));
        }

        // Filter by delivery time
        if ($maxDays = $request->query('max_delivery_days')) {
            $query->whereHas('packages', fn ($q) => $q->where('type', 'basic')->where('delivery_days', '<=', $maxDays));
        }

        // Filter by minimum average rating
        if ($minRating = $request->query('min_rating')) {
            $query->having('reviews_avg_rating', '>=', (float) $minRating);
        }

        // Filter sponsored
        if ($request->boolean('sponsored')) {
            $query->sponsored();
        }

        // Filter discounted
        if ($request->boolean('discounted')) {
            $query->whereHas('packages.activeDiscount');
        }

        // Sort
        $sortBy = $request->query('sort', 'created_at');
        $sortDir = $request->query('direction', 'desc');

        // Sponsored gigs first only for default/recommended sort
        if (in_array($sortBy, ['created_at', 'recommended'])) {
            $query->orderByDesc('is_sponsored');
        }

        switch ($sortBy) {
            case 'rating':
                $query->orderByDesc('reviews_avg_rating');
                break;
            case 'popular':
                $query->orderByDesc('reviews_count');
                break;
            case 'price_asc':
                $query->orderBy(
                    GigPackage::select('price')
                        ->whereColumn('gig_packages.gig_id', 'gigs.id')
                        ->where('type', 'basic')
                        ->limit(1),
                    'asc'
                );
                break;
            case 'price_desc':
                $query->orderBy(
                    GigPackage::select('price')
                        ->whereColumn('gig_packages.gig_id', 'gigs.id')
                        ->where('type', 'basic')
                        ->limit(1),
                    'desc'
                );
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'discount_desc':
                // Sort by highest discount percentage (basic package), discounted gigs first
                $query->orderByDesc(
                    \App\Models\GigDiscount::select('discount_percent')
                        ->join('gig_packages', 'gig_packages.id', '=', 'gig_discounts.gig_package_id')
                        ->whereColumn('gig_packages.gig_id', 'gigs.id')
                        ->where('gig_packages.type', 'basic')
                        ->where('gig_discounts.is_active', true)
                        ->where(function ($q) {
                            $q->whereNull('gig_discounts.expires_at')
                              ->orWhere('gig_discounts.expires_at', '>', now());
                        })
                        ->limit(1)
                );
                break;
            case 'title':
                $query->orderBy('title', $sortDir === 'asc' ? 'asc' : 'desc');
                break;
            default: // 'created_at' / 'recommended' / anything else
                $query->orderBy('created_at', 'desc');
                break;
        }

        $perPage = min((int) $request->query('per_page', 12), 50);
        $gigs = $query->paginate($perPage);

        $gigs->getCollection()->transform(fn ($gig) => $this->formatGigCard($gig));

        return $this->paginated($gigs, 'Gigs retrieved');
    }

    /**
     * GET /gigs/{id} — single gig detail
     */
    public function show(string $id): JsonResponse
    {
        $gig = Gig::with([
            'user:id,name,username,avatar_url,top_rated,location,response_time,availability,created_at',
            'user.skills', 'user.languages',
            'category:id,name,slug',
            'packages.activeDiscount',
            'reviews.reviewer:id,name,username,avatar_url',
        ])->findOrFail($id);

        return $this->success($this->formatGigDetail($gig), 'Gig retrieved');
    }

    /**
     * POST /gigs — create gig (business only)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'business') {
            return $this->error('Only business accounts can create gigs', 403);
        }

        // Check monthly limit
        $monthYear = now()->format('Y-m');
        $maxPerMonth = PlatformSetting::getInt('max_gigs_per_month', 4);
        $currentCount = Gig::where('user_id', $user->id)
            ->where('month_year', $monthYear)
            ->count();

        if ($currentCount >= $maxPerMonth) {
            return $this->error("Monthly gig limit reached ({$maxPerMonth} gigs per month)", 422);
        }

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'exists:categories,id'],
            'images'      => ['sometimes', 'array', 'max:5'],
            'images.*'    => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            // Packages
            'packages'                 => ['required', 'array', 'min:1', 'max:3'],
            'packages.*.type'          => ['required', 'in:basic,standard,premium'],
            'packages.*.name'          => ['required', 'string', 'max:100'],
            'packages.*.price'         => ['required', 'numeric', 'min:1', 'max:99999'],
            'packages.*.delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'packages.*.description'   => ['sometimes', 'string', 'max:500'],
            'packages.*.features'      => ['sometimes', 'array'],
            'packages.*.features.*'    => ['string', 'max:255'],
        ]);

        // Upload images
        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('gig-images', 'public');
            }
        }

        $gig = Gig::create([
            'user_id'     => $user->id,
            'title'       => $validated['title'],
            'description' => $validated['description'],
            'category_id' => $validated['category_id'],
            'images'      => $imagePaths,
            'status'      => 'active',
            'month_year'  => $monthYear,
            'monthly_posts_count' => $currentCount + 1,
        ]);

        // Create packages
        foreach ($validated['packages'] as $pkg) {
            GigPackage::create([
                'gig_id'        => $gig->id,
                'type'          => $pkg['type'],
                'name'          => $pkg['name'],
                'price'         => $pkg['price'],
                'delivery_days' => $pkg['delivery_days'],
                'description'   => $pkg['description'] ?? null,
                'features'      => $pkg['features'] ?? [],
            ]);
        }

        $gig->load(['category', 'packages', 'user:id,name,username,avatar_url']);

        return $this->success($this->formatGigDetail($gig), 'Gig created successfully', 201);
    }

    /**
     * PUT /gigs/{id} — update gig (owner only)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $gig = Gig::where('user_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'title'       => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'category_id' => ['sometimes', 'exists:categories,id'],
            'status'      => ['sometimes', 'in:active,paused'],
            'images'      => ['sometimes', 'array', 'max:5'],
            'images.*'    => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            // Packages
            'packages'                 => ['sometimes', 'array', 'min:1', 'max:3'],
            'packages.*.type'          => ['required_with:packages', 'in:basic,standard,premium'],
            'packages.*.name'          => ['required_with:packages', 'string', 'max:100'],
            'packages.*.price'         => ['required_with:packages', 'numeric', 'min:1', 'max:99999'],
            'packages.*.delivery_days' => ['required_with:packages', 'integer', 'min:1', 'max:365'],
            'packages.*.description'   => ['sometimes', 'string', 'max:500'],
            'packages.*.features'      => ['sometimes', 'array'],
            'packages.*.features.*'    => ['string', 'max:255'],
        ]);

        // Upload new images
        if ($request->hasFile('images')) {
            // Delete old images
            if ($gig->images) {
                foreach ($gig->images as $oldImage) {
                    Storage::disk('public')->delete($oldImage);
                }
            }

            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('gig-images', 'public');
            }
            $validated['images'] = $imagePaths;
        }

        // Remove packages from validated since we handle them separately
        $packages = $validated['packages'] ?? null;
        unset($validated['packages']);

        $gig->update($validated);

        // Update packages if provided
        if ($packages) {
            $gig->packages()->delete();
            foreach ($packages as $pkg) {
                GigPackage::create([
                    'gig_id'        => $gig->id,
                    'type'          => $pkg['type'],
                    'name'          => $pkg['name'],
                    'price'         => $pkg['price'],
                    'delivery_days' => $pkg['delivery_days'],
                    'description'   => $pkg['description'] ?? null,
                    'features'      => $pkg['features'] ?? [],
                ]);
            }
        }

        $gig->load(['category', 'packages.activeDiscount', 'user:id,name,username,avatar_url']);

        return $this->success($this->formatGigDetail($gig), 'Gig updated');
    }

    /**
     * DELETE /gigs/{id} — delete gig (owner or admin)
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $gig = Gig::findOrFail($id);

        if ($gig->user_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Unauthorized', 403);
        }

        // Delete images
        if ($gig->images) {
            foreach ($gig->images as $image) {
                Storage::disk('public')->delete($image);
            }
        }

        $gig->delete();

        return $this->success(null, 'Gig deleted');
    }

    /**
     * GET /gigs/my — current user's gigs (business only)
     */
    public function myGigs(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'business') {
            return $this->error('Only business accounts have gigs', 403);
        }

        $query = Gig::where('user_id', $user->id)
            ->with(['user:id,name,username,avatar_url,top_rated', 'category:id,name,slug', 'packages.activeDiscount'])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $gigs = $query->latest()->paginate(12);
        $gigs->getCollection()->transform(fn ($gig) => $this->formatGigCard($gig));

        // Include monthly limit info
        $monthYear = now()->format('Y-m');
        $maxPerMonth = PlatformSetting::getInt('max_gigs_per_month', 4);
        $currentCount = Gig::where('user_id', $user->id)
            ->where('month_year', $monthYear)
            ->count();

        return response()->json([
            'success' => true,
            'data'    => $gigs->items(),
            'message' => 'Your gigs retrieved',
            'errors'  => null,
            'meta'    => [
                'current_page'     => $gigs->currentPage(),
                'last_page'        => $gigs->lastPage(),
                'per_page'         => $gigs->perPage(),
                'total'            => $gigs->total(),
                'monthly_limit'    => $maxPerMonth,
                'monthly_used'     => $currentCount,
                'monthly_remaining' => max(0, $maxPerMonth - $currentCount),
            ],
        ]);
    }

    /**
     * GET /categories — all active categories (cached)
     */
    public function categories(): JsonResponse
    {
        $categories = Cache::remember('categories:active', 3600, function () {
            return Category::active()
                ->ordered()
                ->withCount(['gigs' => fn ($q) => $q->active()])
                ->get()
                ->map(fn ($cat) => [
                    'id'           => $cat->id,
                    'name'         => $cat->name,
                    'slug'         => $cat->slug,
                    'icon'         => $cat->icon,
                    'description'  => $cat->description,
                    'gigs_count'   => $cat->gigs_count,
                ]);
        });

        return $this->success($categories, 'Categories retrieved');
    }

    // ── Formatters ─────────────────────────────────────────

    private function formatGigCard(Gig $gig): array
    {
        // Use withCount/withAvg values when available, otherwise compute from loaded reviews
        $reviewCount = $gig->reviews_count ?? ($gig->relationLoaded('reviews') ? $gig->reviews->count() : 0);
        $avgRating = $gig->reviews_avg_rating
            ?? ($gig->relationLoaded('reviews') && $reviewCount > 0 ? round($gig->reviews->avg('rating'), 1) : 0);

        return [
            'id'            => $gig->id,
            'title'         => $gig->title,
            'images'        => $this->formatImages($gig->images),
            'category'      => $gig->category?->name,
            'category_slug' => $gig->category?->slug,
            'status'        => $gig->status,
            'is_sponsored'  => $gig->is_sponsored,
            'is_discounted' => $gig->is_discounted,
            'user' => [
                'id'        => $gig->user->id,
                'name'      => $gig->user->name,
                'username'  => $gig->user->username,
                'avatar_url' => $gig->user->avatar_full_url,
                'top_rated' => $gig->user->top_rated,
            ],
            'starting_price' => $gig->packages->where('type', 'basic')->first()?->final_price
                ?? $gig->packages->min('price'),
            'avg_rating'    => round((float) $avgRating, 1),
            'review_count'  => (int) $reviewCount,
            'discount'      => $this->formatDiscount($gig),
            'created_at'    => $gig->created_at?->toISOString(),
        ];
    }

    private function formatGigDetail(Gig $gig): array
    {
        $data = $this->formatGigCard($gig);

        $data['description'] = $gig->description;
        $data['packages'] = $gig->packages->map(fn ($pkg) => [
            'id'               => $pkg->id,
            'type'             => $pkg->type,
            'name'             => $pkg->name,
            'price'            => (float) $pkg->price,
            'final_price'      => $pkg->final_price,
            'delivery_days'    => $pkg->delivery_days,
            'description'      => $pkg->description,
            'features'         => $pkg->features ?? [],
            'discount_percent' => $pkg->active_discount_percent,
        ]);

        $data['reviews'] = $gig->relationLoaded('reviews')
            ? $gig->reviews->map(fn ($r) => [
                'id'       => $r->id,
                'rating'   => (float) $r->rating,
                'comment'  => $r->comment,
                'reviewer' => $r->relationLoaded('reviewer') ? [
                    'id'         => $r->reviewer->id,
                    'name'       => $r->reviewer->name,
                    'username'   => $r->reviewer->username,
                    'avatar_url' => $r->reviewer->avatar_full_url,
                ] : null,
                'is_verified_buyer' => $r->is_verified_buyer,
                'created_at'        => $r->created_at?->toISOString(),
            ])
            : [];

        $data['user']['location']      = $gig->user->location ?? null;
        $data['user']['response_time'] = $gig->user->response_time ?? null;
        $data['user']['availability']  = $gig->user->availability ?? null;
        $data['user']['created_at']    = $gig->user->created_at?->toISOString();

        if ($gig->user->relationLoaded('skills')) {
            $data['user']['skills'] = $gig->user->skills->pluck('skill_name')->toArray();
        }
        if ($gig->user->relationLoaded('languages')) {
            $data['user']['languages'] = $gig->user->languages->pluck('language_name')->toArray();
        }

        return $data;
    }

    private function formatDiscount(Gig $gig): ?array
    {
        $basicPackage = $gig->packages->where('type', 'basic')->first();
        if (!$basicPackage) return null;

        $discount = $basicPackage->activeDiscount;
        if (!$discount) return null;

        return [
            'isActive'        => true,
            'percent'         => $discount->discount_percent,
            'originalPrice'   => (float) $discount->original_price,
            'discountedPrice' => (float) $discount->discounted_price,
            'expiresAt'       => $discount->expires_at?->toISOString(),
        ];
    }

    private function formatImages(?array $images): array
    {
        if (!$images) return [];

        return array_map(function ($img) {
            if (str_starts_with($img, 'http')) return $img;
            return asset('storage/' . $img);
        }, $images);
    }
}
