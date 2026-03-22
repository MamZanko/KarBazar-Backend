<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GigPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_id', 'type', 'name', 'price', 'delivery_days', 'description', 'features',
    ];

    /**
     * Always eager-load activeDiscount to prevent N+1 in appended attributes.
     */
    protected $with = ['activeDiscount'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'delivery_days' => 'integer',
            'features' => 'array',
        ];
    }

    protected $appends = ['final_price', 'active_discount_percent'];

    // ── Accessors ──────────────────────────────────────────

    public function getFinalPriceAttribute(): float
    {
        $discount = $this->activeDiscount;
        if ($discount) {
            return (float) $discount->discounted_price;
        }
        return (float) $this->price;
    }

    public function getActiveDiscountPercentAttribute(): ?int
    {
        $discount = $this->activeDiscount;
        return $discount ? $discount->discount_percent : null;
    }

    // ── Relationships ──────────────────────────────────────

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function discounts()
    {
        return $this->hasMany(GigDiscount::class);
    }

    public function activeDiscount()
    {
        return $this->hasOne(GigDiscount::class)->active();
    }
}
