<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMedia extends Model
{
    use HasFactory;

    protected $table = 'project_media';

    protected $fillable = [
        'project_id', 'file_url', 'file_type', 'file_size', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function getFileFullUrlAttribute(): ?string
    {
        if (!$this->file_url) return null;
        if (str_starts_with($this->file_url, 'http')) return $this->file_url;
        return asset('storage/' . $this->file_url);
    }
}
