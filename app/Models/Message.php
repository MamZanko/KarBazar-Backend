<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id', 'sender_id', 'body',
        'file_url', 'file_type', 'file_name', 'file_size',
        'is_read', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    // ── Relationships ──────────────────────────────────────

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // ── Accessors ──────────────────────────────────────────

    public function getFileFullUrlAttribute(): ?string
    {
        if (!$this->file_url) return null;
        if (str_starts_with($this->file_url, 'http')) return $this->file_url;
        return asset('storage/' . $this->file_url);
    }
}
