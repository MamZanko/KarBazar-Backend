<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GigDiscount extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_package_id', 'discount_percent', 'original_price',
        'discounted_price', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'original_price' => 'decimal:2',
            'discounted_price' => 'decimal:2',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────

    public function package()
    {
        return $this->belongsTo(GigPackage::class, 'gig_package_id');
    }

    // ── Scopes ─────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->where(function ($q) {
                         $q->whereNull('expires_at')
                           ->orWhere('expires_at', '>', now());
                     });
    }
}
