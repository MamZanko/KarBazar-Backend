<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'participant_1_id', 'participant_2_id', 'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    // ── Relationships ──────────────────────────────────────

    public function participant1()
    {
        return $this->belongsTo(User::class, 'participant_1_id');
    }

    public function participant2()
    {
        return $this->belongsTo(User::class, 'participant_2_id');
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    // ── Helpers ────────────────────────────────────────────

    public function getOtherParticipant(int $userId): User
    {
        if ($this->participant_1_id === $userId) {
            return $this->participant2;
        }
        return $this->participant1;
    }

    public function hasParticipant(int $userId): bool
    {
        return $this->participant_1_id === $userId || $this->participant_2_id === $userId;
    }

    public static function findBetween(int $userId1, int $userId2)
    {
        $min = min($userId1, $userId2);
        $max = max($userId1, $userId2);

        return static::where(function ($q) use ($min, $max) {
            $q->where('participant_1_id', $min)->where('participant_2_id', $max);
        })->orWhere(function ($q) use ($min, $max) {
            $q->where('participant_1_id', $max)->where('participant_2_id', $min);
        })->first();
    }
}
