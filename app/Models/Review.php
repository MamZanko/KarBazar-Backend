<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_id', 'reviewer_id', 'rating', 'comment',
        'is_verified_buyer', 'is_edited', 'edited_at', 'is_reported',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:1',
            'is_verified_buyer' => 'boolean',
            'is_edited' => 'boolean',
            'edited_at' => 'datetime',
            'is_reported' => 'boolean',
        ];
    }

    // ── Relationships ──────────────────────────────────────

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    // ── Scopes ─────────────────────────────────────────────

    public function scopeVerifiedBuyers($query)
    {
        return $query->where('is_verified_buyer', true);
    }

    public function scopeReported($query)
    {
        return $query->where('is_reported', true);
    }
}
