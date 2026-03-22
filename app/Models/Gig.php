<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gig extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'title', 'description', 'category_id', 'images',
        'status', 'is_sponsored', 'monthly_posts_count', 'month_year',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'is_sponsored' => 'boolean',
            'monthly_posts_count' => 'integer',
        ];
    }

    protected $appends = ['is_discounted'];

    // ── Accessors ──────────────────────────────────────────

    public function getIsDiscountedAttribute(): bool
    {
        // Use already loaded relation if available to avoid N+1
        if ($this->relationLoaded('packages')) {
            return $this->packages->contains(function ($package) {
                return $package->relationLoaded('activeDiscount')
                    ? $package->activeDiscount !== null
                    : $package->activeDiscount()->exists();
            });
        }

        // Fallback: single efficient query instead of loading all packages
        return $this->packages()->whereHas('activeDiscount')->exists();
    }

    // ── Relationships ──────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function packages()
    {
        return $this->hasMany(GigPackage::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function sponsorships()
    {
        return $this->hasMany(Sponsorship::class);
    }

    // ── Scopes ─────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSponsored($query)
    {
        return $query->where('is_sponsored', true);
    }
}
