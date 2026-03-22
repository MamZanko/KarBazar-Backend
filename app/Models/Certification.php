<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certification extends Model
{
    protected $fillable = [
        'user_id', 'image_url', 'title', 'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getImageFullUrlAttribute(): ?string
    {
        if (!$this->image_url) return null;
        if (str_starts_with($this->image_url, 'http')) return $this->image_url;
        return asset('storage/' . $this->image_url);
    }
}
