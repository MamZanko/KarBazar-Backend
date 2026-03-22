<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Gig;
use App\Models\GigDiscount;
use App\Models\GigPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscountController extends ApiController
{
    /**
     * GET /gigs/{gigId}/discounts — list discounts for a gig's packages
     */
    public function index(string $gigId, Request $request): JsonResponse
    {
        $gig = Gig::where('user_id', $request->user()->id)->findOrFail($gigId);

        $discounts = GigDiscount::whereHas('package', fn ($q) => $q->where('gig_id', $gig->id))
            ->with('package:id,gig_id,type,name,price')
            ->latest()
            ->get()
            ->map(fn ($d) => $this->formatDiscount($d));

        return $this->success($discounts, 'Discounts retrieved');
    }

    /**
     * POST /packages/{packageId}/discounts — create a discount
     */
    public function store(int $packageId, Request $request): JsonResponse
    {
        $package = GigPackage::findOrFail($packageId);
        $gig = Gig::where('id', $package->gig_id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // Check for existing active discount
        if ($package->activeDiscount()->exists()) {
            return $this->error('This package already has an active discount. Deactivate it first.', 422);
        }

        $validated = $request->validate([
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'expires_at'       => ['nullable', 'date', 'after:now'],
        ]);

        $discountedPrice = round($package->price * (1 - $validated['discount_percent'] / 100), 2);

        $discount = GigDiscount::create([
            'gig_package_id'   => $package->id,
            'discount_percent' => $validated['discount_percent'],
            'original_price'   => $package->price,
            'discounted_price' => $discountedPrice,
            'expires_at'       => $validated['expires_at'] ?? null,
            'is_active'        => true,
        ]);

        return $this->success($this->formatDiscount($discount->load('package:id,gig_id,type,name,price')), 'Discount created', 201);
    }

    /**
     * PUT /discounts/{id} — update a discount
     */
    public function update(string $id, Request $request): JsonResponse
    {
        $discount = GigDiscount::findOrFail($id);
        $package = GigPackage::findOrFail($discount->gig_package_id);
        Gig::where('id', $package->gig_id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'discount_percent' => ['sometimes', 'integer', 'min:1', 'max:90'],
            'expires_at'       => ['nullable', 'date', 'after:now'],
            'is_active'        => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['discount_percent'])) {
            $validated['discounted_price'] = round($package->price * (1 - $validated['discount_percent'] / 100), 2);
            $validated['original_price'] = $package->price;
        }

        $discount->update($validated);

        return $this->success($this->formatDiscount($discount->load('package:id,gig_id,type,name,price')), 'Discount updated');
    }

    /**
     * DELETE /discounts/{id}
     */
    public function destroy(string $id, Request $request): JsonResponse
    {
        $discount = GigDiscount::findOrFail($id);
        $package = GigPackage::findOrFail($discount->gig_package_id);
        Gig::where('id', $package->gig_id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $discount->delete();

        return $this->success(null, 'Discount deleted');
    }

    private function formatDiscount(GigDiscount $d): array
    {
        return [
            'id'               => $d->id,
            'discount_percent' => $d->discount_percent,
            'original_price'   => (float) $d->original_price,
            'discounted_price' => (float) $d->discounted_price,
            'expires_at'       => $d->expires_at?->toISOString(),
            'is_active'        => $d->is_active,
            'package'          => $d->relationLoaded('package') ? [
                'id'   => $d->package->id,
                'type' => $d->package->type,
                'name' => $d->package->name,
            ] : null,
            'created_at' => $d->created_at?->toISOString(),
        ];
    }
}
