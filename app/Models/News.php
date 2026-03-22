<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class News extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'content', 'excerpt', 'image_url',
        'category', 'author_id', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = function ($news) {
            // Clear paginated listing cache (first 10 pages)
            for ($i = 1; $i <= 10; $i++) {
                Cache::forget("news:published:page:{$i}");
            }
            // Clear individual article cache
            Cache::forget("news:article:{$news->slug}");
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function getImageFullUrlAttribute(): ?string
    {
        if (!$this->image_url) return null;
        if (str_starts_with($this->image_url, 'http')) return $this->image_url;
        return asset('storage/' . $this->image_url);
    }
}
