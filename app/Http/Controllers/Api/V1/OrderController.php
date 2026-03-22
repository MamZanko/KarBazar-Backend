<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\OrderStatusUpdated;
use App\Models\Gig;
use App\Models\GigPackage;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends ApiController
{
    /**
     * GET /orders — list orders for authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = $user->role === 'business'
            ? Order::where('business_id', $user->id)
            : Order::where('client_id', $user->id);

        $query->with([
            'gig:id,title,images',
            'client:id,name,username,avatar_url',
            'business:id,name,username,avatar_url',
            'package:id,type,name',
        ]);

        // Filter by status
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->latest()->paginate(12);
        $orders->getCollection()->transform(fn ($o) => $this->formatOrder($o));

        return $this->paginated($orders, 'Orders retrieved');
    }

    /**
     * GET /orders/{id} — single order detail
     */
    public function show(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $order = Order::with([
            'gig:id,title,images,user_id',
            'client:id,name,username,avatar_url,email',
            'business:id,name,username,avatar_url,email',
            'package:id,type,name,price,delivery_days,features',
        ])->findOrFail($id);

        // Only client, business, or admin can view
        if ($order->client_id !== $user->id && $order->business_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Unauthorized', 403);
        }

        return $this->success($this->formatOrder($order, true), 'Order retrieved');
    }

    /**
     * POST /orders — place an order (client only)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'client') {
            return $this->error('Only clients can place orders', 403);
        }

        $validated = $request->validate([
            'package_id' => ['required', 'exists:gig_packages,id'],
        ]);

        $package = GigPackage::with(['gig', 'activeDiscount'])->findOrFail($validated['package_id']);
        $gig = $package->gig;

        if ($gig->status !== 'active') {
            return $this->error('This gig is not currently available', 422);
        }

        if ($gig->user_id === $user->id) {
            return $this->error('You cannot order your own gig', 422);
        }

        $price = $package->final_price;
        $dueDate = now()->addDays($package->delivery_days);

        $order = Order::create([
            'gig_id'      => $gig->id,
            'client_id'   => $user->id,
            'business_id' => $gig->user_id,
            'package_id'  => $package->id,
            'status'      => 'placed',
            'price'       => $price,
            'due_date'    => $dueDate,
        ]);

        $order->load([
            'gig:id,title,images',
            'client:id,name,username,avatar_url',
            'business:id,name,username,avatar_url',
            'package:id,type,name',
        ]);

        return $this->success($this->formatOrder($order), 'Order placed successfully', 201);
    }

    /**
     * PUT /orders/{id}/status — update order status
     */
    public function updateStatus(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $order = Order::findOrFail($id);

        // Auth check
        if ($order->client_id !== $user->id && $order->business_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Unauthorized', 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:in_progress,delivered,completed,cancelled'],
        ]);

        $newStatus = $validated['status'];

        // Validate transition
        if (!$order->isValidTransition($newStatus)) {
            return $this->error("Cannot transition from '{$order->status}' to '{$newStatus}'", 422);
        }

        // Role-based restrictions
        if ($newStatus === 'in_progress' && $order->business_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Only the business can start working on an order', 403);
        }

        if ($newStatus === 'delivered' && $order->business_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Only the business can deliver an order', 403);
        }

        if ($newStatus === 'completed' && $order->client_id !== $user->id && $user->role !== 'admin') {
            return $this->error('Only the client can mark an order as completed', 403);
        }

        $order->update(['status' => $newStatus]);

        $order->load([
            'gig:id,title,images',
            'client:id,name,username,avatar_url',
            'business:id,name,username,avatar_url',
            'package:id,type,name',
        ]);

        // Broadcast status change
        broadcast(new OrderStatusUpdated(
            $order->id,
            $order->client_id,
            $order->business_id,
            $newStatus,
            $order->gig?->title ?? 'Unknown Gig'
        ))->toOthers();

        return $this->success($this->formatOrder($order), 'Order status updated');
    }

    /**
     * POST /orders/{id}/deliver — deliver order with message and files
     */
    public function deliver(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $order = Order::findOrFail($id);

        if ($order->business_id !== $user->id) {
            return $this->error('Only the business can deliver', 403);
        }

        if (!$order->isValidTransition('delivered')) {
            return $this->error("Cannot deliver from status '{$order->status}'", 422);
        }

        $validated = $request->validate([
            'delivery_message' => ['required', 'string', 'max:2000'],
            'files'            => ['sometimes', 'array', 'max:5'],
            'files.*'          => ['file', 'max:51200', 'mimes:jpeg,jpg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,7z,txt,csv,psd,ai,fig,sketch,mp4,mov,avi,mp3,wav'], // 50MB, safe types only
        ]);

        $filePaths = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $filePaths[] = $file->store('delivery-files', 'public');
            }
        }

        $order->update([
            'status'           => 'delivered',
            'delivery_message' => $validated['delivery_message'],
            'delivery_files'   => $filePaths,
        ]);

        $order->load([
            'gig:id,title,images',
            'client:id,name,username,avatar_url',
            'business:id,name,username,avatar_url',
            'package:id,type,name',
        ]);

        return $this->success($this->formatOrder($order, true), 'Order delivered');
    }

    /**
     * GET /orders/stats — order statistics for dashboard (single optimized query)
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();
        $col = $user->role === 'business' ? 'business_id' : 'client_id';

        $counts = Order::where($col, $user->id)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'placed' THEN 1 ELSE 0 END) as placed,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'completed' THEN price ELSE 0 END) as completed_sum,
                SUM(CASE WHEN status IN ('placed','in_progress','delivered','completed') THEN price ELSE 0 END) as active_sum
            ")
            ->first();

        $stats = [
            'total'       => (int) $counts->total,
            'placed'      => (int) $counts->placed,
            'in_progress' => (int) $counts->in_progress,
            'delivered'   => (int) $counts->delivered,
            'completed'   => (int) $counts->completed,
            'cancelled'   => (int) $counts->cancelled,
            'total_earnings' => $user->role === 'business' ? (float) $counts->completed_sum : null,
            'total_spent'    => $user->role === 'client' ? (float) $counts->active_sum : null,
        ];

        return $this->success($stats, 'Order stats retrieved');
    }

    private function formatOrder(Order $o, bool $detailed = false): array
    {
        $data = [
            'id'       => $o->id,
            'status'   => $o->status,
            'price'    => (float) $o->price,
            'due_date' => $o->due_date?->toDateString(),
            'gig'      => $o->relationLoaded('gig') && $o->gig ? [
                'id'     => $o->gig->id,
                'title'  => $o->gig->title,
                'images' => $o->gig->images ? array_map(fn ($img) =>
                    str_starts_with($img, 'http') ? $img : asset('storage/' . $img), $o->gig->images
                ) : [],
            ] : null,
            'client' => $o->relationLoaded('client') && $o->client ? [
                'id'         => $o->client->id,
                'name'       => $o->client->name,
                'username'   => $o->client->username,
                'avatar_url' => $o->client->avatar_full_url,
            ] : null,
            'business' => $o->relationLoaded('business') && $o->business ? [
                'id'         => $o->business->id,
                'name'       => $o->business->name,
                'username'   => $o->business->username,
                'avatar_url' => $o->business->avatar_full_url,
            ] : null,
            'package' => $o->relationLoaded('package') && $o->package ? [
                'id'   => $o->package->id,
                'type' => $o->package->type,
                'name' => $o->package->name,
            ] : null,
            'created_at' => $o->created_at?->toISOString(),
            'updated_at' => $o->updated_at?->toISOString(),
        ];

        if ($detailed) {
            $data['delivery_message'] = $o->delivery_message;
            $data['delivery_files'] = $o->delivery_files
                ? array_map(fn ($f) => str_starts_with($f, 'http') ? $f : asset('storage/' . $f), $o->delivery_files)
                : [];
        }

        return $data;
    }
}
