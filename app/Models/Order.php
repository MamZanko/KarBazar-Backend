<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_id', 'client_id', 'business_id', 'package_id',
        'status', 'price', 'due_date', 'delivery_message', 'delivery_files',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'due_date' => 'date',
            'delivery_files' => 'array',
        ];
    }

    // ── Relationships ──────────────────────────────────────

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function business()
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function package()
    {
        return $this->belongsTo(GigPackage::class, 'package_id');
    }

    // ── Helpers ────────────────────────────────────────────

    public function isValidTransition(string $newStatus): bool
    {
        $transitions = [
            'placed' => ['in_progress', 'cancelled'],
            'in_progress' => ['delivered', 'cancelled'],
            'delivered' => ['completed', 'in_progress'],
            'completed' => [],
            'cancelled' => [],
        ];

        return in_array($newStatus, $transitions[$this->status] ?? []);
    }
}
