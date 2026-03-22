<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Category;
use App\Models\Gig;
use App\Models\News;
use App\Models\Notification;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\Review;
use App\Models\RoleRequest;
use App\Models\Sponsorship;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends ApiController
{
    // ── Dashboard ──────────────────────────────────────────

    /**
     * GET /admin/dashboard — admin dashboard stats (optimized: 4 queries instead of 15+)
     */
    public function dashboard(): JsonResponse
    {
        // Single query for all user counts
        $userCounts = User::selectRaw("
            COUNT(*) as total_users,
            SUM(CASE WHEN role = 'business' THEN 1 ELSE 0 END) as total_businesses,
            SUM(CASE WHEN role = 'client' THEN 1 ELSE 0 END) as total_clients,
            SUM(CASE WHEN is_banned = 1 THEN 1 ELSE 0 END) as banned_users
        ")->first();

        // Single query for all gig/review/misc counts
        $today = now()->toDateString();
        $gigCounts = \Illuminate\Support\Facades\DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM gigs) as total_gigs,
                (SELECT COUNT(*) FROM gigs WHERE status = 'active') as active_gigs,
                (SELECT COUNT(*) FROM reviews) as total_reviews,
                (SELECT COUNT(*) FROM reviews WHERE is_reported = 1) as reported_reviews,
                (SELECT COUNT(*) FROM role_requests WHERE status = 'pending') as pending_role_requests,
                (SELECT COUNT(*) FROM sponsorships WHERE start_date <= ? AND end_date >= ?) as active_sponsorships
        ", [$today, $today]);

        // Single query for all order stats
        $orderStats = Order::selectRaw("
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
            SUM(CASE WHEN status = 'completed' THEN price ELSE 0 END) as total_revenue,
            SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as recent_orders,
            SUM(CASE WHEN status = 'completed' AND created_at >= ? THEN price ELSE 0 END) as monthly_revenue
        ", [now()->subDays(7), now()->subDays(30)])->first();

        $stats = [
            'total_users'           => (int) $userCounts->total_users,
            'total_businesses'      => (int) $userCounts->total_businesses,
            'total_clients'         => (int) $userCounts->total_clients,
            'total_gigs'            => (int) $gigCounts->total_gigs,
            'active_gigs'           => (int) $gigCounts->active_gigs,
            'total_orders'          => (int) $orderStats->total_orders,
            'completed_orders'      => (int) $orderStats->completed_orders,
            'total_revenue'         => (float) $orderStats->total_revenue,
            'total_reviews'         => (int) $gigCounts->total_reviews,
            'pending_role_requests' => (int) $gigCounts->pending_role_requests,
            'reported_reviews'      => (int) $gigCounts->reported_reviews,
            'active_sponsorships'   => (int) $gigCounts->active_sponsorships,
            'banned_users'          => (int) $userCounts->banned_users,
            'recent_orders'         => (int) $orderStats->recent_orders,
            'monthly_revenue'       => (float) $orderStats->monthly_revenue,
        ];

        return $this->success($stats, 'Dashboard stats retrieved');
    }

    // ── User Management ────────────────────────────────────

    /**
     * GET /admin/users — list all users with filters
     */
    public function users(Request $request): JsonResponse
    {
        $query = User::with(['skills', 'languages']);

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }
        if ($search = $request->query('search')) {
            $escaped = str_replace(['%', '_'], ['\%', '\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                  ->orWhere('username', 'like', "%{$escaped}%")
                  ->orWhere('email', 'like', "%{$escaped}%");
            });
        }
        if ($request->has('banned')) {
            $query->where('is_banned', $request->boolean('banned'));
        }

        $users = $query->latest()->paginate(20);

        $users->getCollection()->transform(fn ($u) => [
            'id'             => $u->id,
            'name'           => $u->name,
            'username'       => $u->username,
            'email'          => $u->email,
            'role'           => $u->role,
            'avatar_url'     => $u->avatar_full_url,
            'is_banned'      => $u->is_banned,
            'ban_reason'     => $u->ban_reason,
            'ban_expires_at' => $u->ban_expires_at?->toISOString(),
            'top_rated'      => $u->top_rated,
            'availability'   => $u->availability,
            'created_at'     => $u->created_at?->toISOString(),
        ]);

        return $this->paginated($users, 'Users retrieved');
    }

    /**
     * PUT /admin/users/{id}/ban — ban a user
     */
    public function banUser(string $id, Request $request): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return $this->error('Cannot ban an admin', 422);
        }

        $validated = $request->validate([
            'ban_reason'     => ['required', 'string', 'max:500'],
            'ban_expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $user->update([
            'is_banned'      => true,
            'ban_reason'     => $validated['ban_reason'],
            'ban_expires_at' => $validated['ban_expires_at'] ?? null,
        ]);

        // Revoke all tokens
        $user->tokens()->delete();

        // Notify user
        Notification::create([
            'user_id' => $user->id,
            'type'    => 'account_banned',
            'title'   => 'Account Banned',
            'message' => 'Your account has been banned. Reason: ' . $validated['ban_reason'],
            'data'    => ['ban_reason' => $validated['ban_reason'], 'ban_expires_at' => $validated['ban_expires_at'] ?? null],
        ]);

        return $this->success(null, 'User banned');
    }

    /**
     * PUT /admin/users/{id}/unban — unban a user
     */
    public function unbanUser(string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $user->update([
            'is_banned'      => false,
            'ban_reason'     => null,
            'ban_expires_at' => null,
        ]);

        Notification::create([
            'user_id' => $user->id,
            'type'    => 'account_unbanned',
            'title'   => 'Account Unbanned',
            'message' => 'Your account has been unbanned. You can now log in again.',
            'data'    => [],
        ]);

        return $this->success(null, 'User unbanned');
    }

    /**
     * PUT /admin/users/{id}/top-rated — toggle top-rated status
     */
    public function toggleTopRated(string $id): JsonResponse
    {
        $user = User::where('role', 'business')->findOrFail($id);
        $user->update(['top_rated' => !$user->top_rated]);

        return $this->success(['top_rated' => $user->top_rated], 'Top-rated status updated');
    }

    /**
     * PUT /admin/users/{id}/role — change user role
     */
    public function changeRole(string $id, Request $request): JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'role' => ['required', 'in:client,business,admin'],
        ]);

        // Remove old Spatie role, assign new one
        $user->syncRoles([$validated['role']]);
        $user->update(['role' => $validated['role']]);

        return $this->success(['role' => $user->role], 'User role updated');
    }

    // ── Role Requests ──────────────────────────────────────

    /**
     * GET /admin/role-requests — list pending role requests
     */
    public function roleRequests(Request $request): JsonResponse
    {
        $query = RoleRequest::with('user:id,name,username,email,role,avatar_url');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        } else {
            $query->pending();
        }

        $requests = $query->latest()->paginate(20);

        $requests->getCollection()->transform(fn ($r) => [
            'id'           => $r->id,
            'user'         => $r->user ? [
                'id'         => $r->user->id,
                'name'       => $r->user->name,
                'username'   => $r->user->username,
                'email'      => $r->user->email,
                'role'       => $r->user->role,
                'avatar_url' => $r->user->avatar_full_url,
            ] : null,
            'requested_role' => $r->requested_role,
            'reason'         => $r->reason,
            'status'         => $r->status,
            'reviewed_at'    => $r->reviewed_at?->toISOString(),
            'created_at'     => $r->created_at?->toISOString(),
        ]);

        return $this->paginated($requests, 'Role requests retrieved');
    }

    /**
     * PUT /admin/role-requests/{id}/approve
     */
    public function approveRoleRequest(string $id, Request $request): JsonResponse
    {
        $roleRequest = RoleRequest::pending()->findOrFail($id);

        $roleRequest->update([
            'status'      => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // Update user role
        $user = $roleRequest->user;
        $user->syncRoles([$roleRequest->requested_role]);
        $user->update(['role' => $roleRequest->requested_role]);

        Notification::create([
            'user_id' => $user->id,
            'type'    => 'role_request_approved',
            'title'   => 'Role Request Approved',
            'message' => "Your request to become a {$roleRequest->requested_role} has been approved.",
            'data'    => ['new_role' => $roleRequest->requested_role],
        ]);

        return $this->success(null, 'Role request approved');
    }

    /**
     * PUT /admin/role-requests/{id}/reject
     */
    public function rejectRoleRequest(string $id, Request $request): JsonResponse
    {
        $roleRequest = RoleRequest::pending()->findOrFail($id);

        $validated = $request->validate([
            'rejection_reason' => ['sometimes', 'string', 'max:500'],
        ]);

        $roleRequest->update([
            'status'      => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Notification::create([
            'user_id' => $roleRequest->user_id,
            'type'    => 'role_request_rejected',
            'title'   => 'Role Request Rejected',
            'message' => $validated['rejection_reason'] ?? 'Your role request has been rejected.',
            'data'    => [],
        ]);

        return $this->success(null, 'Role request rejected');
    }

    // ── Gig Management ─────────────────────────────────────

    /**
     * GET /admin/gigs — list all gigs
     */
    public function gigs(Request $request): JsonResponse
    {
        $query = Gig::with(['user:id,name,username', 'category:id,name,slug']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('search')) {
            $escaped = str_replace(['%', '_'], ['\%', '\_'], $search);
            $query->where('title', 'like', "%{$escaped}%");
        }

        $gigs = $query->latest()->paginate(20);

        $gigs->getCollection()->transform(fn ($g) => [
            'id'           => $g->id,
            'title'        => $g->title,
            'status'       => $g->status,
            'is_sponsored' => $g->is_sponsored,
            'user'         => $g->user ? ['id' => $g->user->id, 'name' => $g->user->name, 'username' => $g->user->username] : null,
            'category'     => $g->category?->name,
            'created_at'   => $g->created_at?->toISOString(),
        ]);

        return $this->paginated($gigs, 'Gigs retrieved');
    }

    /**
     * PUT /admin/gigs/{id}/status — change gig status (active/paused/deleted)
     */
    public function updateGigStatus(string $id, Request $request): JsonResponse
    {
        $gig = Gig::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:active,paused,deleted'],
        ]);

        if ($validated['status'] === 'deleted') {
            if ($gig->images) {
                foreach ($gig->images as $image) {
                    Storage::disk('public')->delete($image);
                }
            }
            $gig->delete();
            return $this->success(null, 'Gig deleted');
        }

        $gig->update(['status' => $validated['status']]);

        return $this->success(['status' => $gig->status], 'Gig status updated');
    }

    // ── Sponsorships ───────────────────────────────────────

    /**
     * GET /admin/sponsorships — list sponsorships
     */
    public function sponsorships(Request $request): JsonResponse
    {
        $query = Sponsorship::with([
            'gig:id,title',
            'creator:id,name,username',
        ]);

        if ($request->boolean('active_only')) {
            $query->active();
        }

        $sponsorships = $query->latest()->paginate(20);

        $sponsorships->getCollection()->transform(fn ($s) => [
            'id'         => $s->id,
            'gig'        => $s->gig ? ['id' => $s->gig->id, 'title' => $s->gig->title] : null,
            'created_by' => $s->creator ? ['id' => $s->creator->id, 'name' => $s->creator->name] : null,
            'start_date' => $s->start_date,
            'end_date'   => $s->end_date,
            'amount'     => (float) $s->amount,
            'is_active'  => $s->is_active,
            'created_at' => $s->created_at?->toISOString(),
        ]);

        return $this->paginated($sponsorships, 'Sponsorships retrieved');
    }

    /**
     * POST /admin/sponsorships — create a sponsorship
     */
    public function createSponsorship(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gig_id'     => ['required', 'exists:gigs,id'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after:start_date'],
            'amount'     => ['required', 'numeric', 'min:0'],
        ]);

        $sponsorship = Sponsorship::create([
            'gig_id'     => $validated['gig_id'],
            'created_by' => $request->user()->id,
            'start_date' => $validated['start_date'],
            'end_date'   => $validated['end_date'],
            'amount'     => $validated['amount'],
            'is_active'  => true,
        ]);

        // Mark gig as sponsored
        Gig::where('id', $validated['gig_id'])->update(['is_sponsored' => true]);

        return $this->success($sponsorship, 'Sponsorship created', 201);
    }

    /**
     * DELETE /admin/sponsorships/{id}
     */
    public function deleteSponsorship(string $id): JsonResponse
    {
        $sponsorship = Sponsorship::findOrFail($id);

        // Remove sponsored flag from gig if no other active sponsorships
        $otherActive = Sponsorship::where('gig_id', $sponsorship->gig_id)
            ->where('id', '!=', $sponsorship->id)
            ->active()
            ->exists();

        if (!$otherActive) {
            Gig::where('id', $sponsorship->gig_id)->update(['is_sponsored' => false]);
        }

        $sponsorship->delete();

        return $this->success(null, 'Sponsorship deleted');
    }

    // ── Reviews Management ─────────────────────────────────

    /**
     * GET /admin/reviews/reported — list reported reviews
     */
    public function reportedReviews(): JsonResponse
    {
        $reviews = Review::where('is_reported', true)
            ->with(['gig:id,title', 'reviewer:id,name,username,avatar_url'])
            ->latest()
            ->paginate(20);

        $reviews->getCollection()->transform(fn ($r) => [
            'id'                => $r->id,
            'rating'            => (float) $r->rating,
            'comment'           => $r->comment,
            'is_verified_buyer' => $r->is_verified_buyer,
            'gig'               => $r->gig ? ['id' => $r->gig->id, 'title' => $r->gig->title] : null,
            'reviewer'          => $r->reviewer ? ['id' => $r->reviewer->id, 'name' => $r->reviewer->name, 'username' => $r->reviewer->username] : null,
            'created_at'        => $r->created_at?->toISOString(),
        ]);

        return $this->paginated($reviews, 'Reported reviews retrieved');
    }

    /**
     * DELETE /admin/reviews/{id} — delete a review
     */
    public function deleteReview(string $id): JsonResponse
    {
        Review::findOrFail($id)->delete();
        return $this->success(null, 'Review deleted');
    }

    /**
     * PUT /admin/reviews/{id}/dismiss — dismiss report (clear is_reported)
     */
    public function dismissReport(string $id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $review->update(['is_reported' => false]);
        return $this->success(null, 'Report dismissed');
    }

    // ── Categories ─────────────────────────────────────────

    /**
     * POST /admin/categories — create category
     */
    public function createCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'icon'          => ['sometimes', 'string', 'max:100'],
            'description'   => ['sometimes', 'nullable', 'string', 'max:500'],
            'display_order' => ['sometimes', 'integer'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        if (Category::where('slug', $validated['slug'])->exists()) {
            return $this->error('A category with this name already exists', 422);
        }

        $category = Category::create($validated);

        return $this->success($category, 'Category created', 201);
    }

    /**
     * PUT /admin/categories/{id}
     */
    public function updateCategory(string $id, Request $request): JsonResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255'],
            'icon'          => ['sometimes', 'string', 'max:100'],
            'description'   => ['sometimes', 'nullable', 'string', 'max:500'],
            'display_order' => ['sometimes', 'integer'],
            'is_active'     => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $category->update($validated);

        return $this->success($category, 'Category updated');
    }

    /**
     * DELETE /admin/categories/{id}
     */
    public function deleteCategory(string $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        if ($category->gigs()->count() > 0) {
            return $this->error('Cannot delete category with existing gigs. Reassign gigs first.', 422);
        }

        $category->delete();

        return $this->success(null, 'Category deleted');
    }

    // ── Platform Settings ──────────────────────────────────

    /**
     * GET /admin/settings — list all platform settings
     */
    public function settings(): JsonResponse
    {
        $settings = PlatformSetting::all()->map(fn ($s) => [
            'id'    => $s->id,
            'key'   => $s->key,
            'value' => $s->value,
        ]);

        return $this->success($settings, 'Settings retrieved');
    }

    /**
     * PUT /admin/settings — bulk update settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings'         => ['required', 'array'],
            'settings.*.key'   => ['required', 'string'],
            'settings.*.value' => ['required', 'string'],
        ]);

        foreach ($validated['settings'] as $setting) {
            PlatformSetting::updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value']]
            );
        }

        return $this->success(null, 'Settings updated');
    }

    // ── News ───────────────────────────────────────────────

    /**
     * GET /admin/news — list all news (admin view)
     */
    public function news(Request $request): JsonResponse
    {
        $news = News::with('author:id,name,username')
            ->latest()
            ->paginate(20);

        $news->getCollection()->transform(fn ($n) => $this->formatNews($n));

        return $this->paginated($news, 'News retrieved');
    }

    /**
     * POST /admin/news — create news article
     */
    public function createNews(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'   => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'image'   => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'status'  => ['sometimes', 'in:draft,published,unpublished'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image_url'] = $request->file('image')->store('news-images', 'public');
        }
        unset($validated['image']);

        $validated['author_id'] = $request->user()->id;
        $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(5);

        if (($validated['status'] ?? 'draft') === 'published') {
            $validated['published_at'] = now();
        }

        $news = News::create($validated);
        $news->load('author:id,name,username');

        return $this->success($this->formatNews($news), 'News created', 201);
    }

    /**
     * PUT /admin/news/{id}
     */
    public function updateNews(string $id, Request $request): JsonResponse
    {
        $news = News::findOrFail($id);

        $validated = $request->validate([
            'title'   => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'image'   => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'status'  => ['sometimes', 'in:draft,published,unpublished'],
        ]);

        if ($request->hasFile('image')) {
            if ($news->image_url && !str_starts_with($news->image_url, 'http')) {
                Storage::disk('public')->delete($news->image_url);
            }
            $validated['image_url'] = $request->file('image')->store('news-images', 'public');
        }
        unset($validated['image']);

        if (isset($validated['status']) && $validated['status'] === 'published' && !$news->published_at) {
            $validated['published_at'] = now();
        }

        $news->update($validated);
        $news->load('author:id,name,username');

        return $this->success($this->formatNews($news), 'News updated');
    }

    /**
     * DELETE /admin/news/{id}
     */
    public function deleteNews(string $id): JsonResponse
    {
        $news = News::findOrFail($id);

        if ($news->image_url && !str_starts_with($news->image_url, 'http')) {
            Storage::disk('public')->delete($news->image_url);
        }

        $news->delete();

        return $this->success(null, 'News deleted');
    }

    // ── Orders (admin view) ────────────────────────────────

    /**
     * GET /admin/orders — list all orders
     */
    public function orders(Request $request): JsonResponse
    {
        $query = Order::with([
            'gig:id,title',
            'client:id,name,username',
            'business:id,name,username',
            'package:id,type,name',
        ]);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->latest()->paginate(20);

        $orders->getCollection()->transform(fn ($o) => [
            'id'       => $o->id,
            'status'   => $o->status,
            'price'    => (float) $o->price,
            'due_date' => $o->due_date?->toDateString(),
            'gig'      => $o->gig ? ['id' => $o->gig->id, 'title' => $o->gig->title] : null,
            'client'   => $o->client ? ['id' => $o->client->id, 'name' => $o->client->name, 'username' => $o->client->username] : null,
            'business' => $o->business ? ['id' => $o->business->id, 'name' => $o->business->name, 'username' => $o->business->username] : null,
            'package'  => $o->package ? ['type' => $o->package->type, 'name' => $o->package->name] : null,
            'created_at' => $o->created_at?->toISOString(),
        ]);

        return $this->paginated($orders, 'Orders retrieved');
    }

    // ── Public News Endpoint ───────────────────────────────

    private function formatNews(News $n): array
    {
        return [
            'id'           => $n->id,
            'title'        => $n->title,
            'slug'         => $n->slug,
            'content'      => $n->content,
            'excerpt'      => $n->excerpt,
            'image_url'    => $n->image_full_url,
            'status'       => $n->status,
            'published_at' => $n->published_at?->toISOString(),
            'author'       => $n->relationLoaded('author') && $n->author ? [
                'id'       => $n->author->id,
                'name'     => $n->author->name,
                'username' => $n->author->username,
            ] : null,
            'created_at' => $n->created_at?->toISOString(),
        ];
    }
}
