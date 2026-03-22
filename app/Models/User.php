<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role',
        'avatar_url', 'cover_url', 'bio', 'type_of_business',
        'location', 'phone', 'website', 'availability', 'top_rated',
        'response_time', 'avg_pricing', 'is_banned', 'ban_reason',
        'ban_expires_at', 'username_changed_at', 'theme_preference',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ban_expires_at' => 'datetime',
            'username_changed_at' => 'datetime',
            'password' => 'hashed',
            'availability' => 'boolean',
            'top_rated' => 'boolean',
            'is_banned' => 'boolean',
        ];
    }

    // ── Accessors ──────────────────────────────────────────

    public function getAvatarFullUrlAttribute(): ?string
    {
        if (!$this->avatar_url) return null;
        if (str_starts_with($this->avatar_url, 'http')) return $this->avatar_url;
        return asset('storage/' . $this->avatar_url);
    }

    public function getCoverFullUrlAttribute(): ?string
    {
        if (!$this->cover_url) return null;
        if (str_starts_with($this->cover_url, 'http')) return $this->cover_url;
        return asset('storage/' . $this->cover_url);
    }

    // ── Relationships ──────────────────────────────────────

    public function gigs()
    {
        return $this->hasMany(Gig::class);
    }

    public function clientOrders()
    {
        return $this->hasMany(Order::class, 'client_id');
    }

    public function businessOrders()
    {
        return $this->hasMany(Order::class, 'business_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function conversationsAsParticipant1()
    {
        return $this->hasMany(Conversation::class, 'participant_1_id');
    }

    public function conversationsAsParticipant2()
    {
        return $this->hasMany(Conversation::class, 'participant_2_id');
    }

    public function experience()
    {
        return $this->hasMany(Experience::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function certifications()
    {
        return $this->hasMany(Certification::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function roleRequests()
    {
        return $this->hasMany(RoleRequest::class);
    }

    public function createdSponsorships()
    {
        return $this->hasMany(Sponsorship::class, 'created_by');
    }

    public function skills()
    {
        return $this->hasMany(UserSkill::class);
    }

    public function languages()
    {
        return $this->hasMany(UserLanguage::class);
    }

    public function savedBusinesses()
    {
        return $this->belongsToMany(User::class, 'saved_businesses', 'user_id', 'business_id')
                    ->withPivot('saved_at');
    }

    public function savedByUsers()
    {
        return $this->belongsToMany(User::class, 'saved_businesses', 'business_id', 'user_id')
                    ->withPivot('saved_at');
    }

    public function profileViews()
    {
        return $this->hasMany(ProfileView::class, 'profile_id');
    }

    // ── Scopes ─────────────────────────────────────────────

    public function scopeBusiness($query)
    {
        return $query->where('role', 'business');
    }

    public function scopeClient($query)
    {
        return $query->where('role', 'client');
    }

    public function scopeAdmin($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopeNotBanned($query)
    {
        return $query->where('is_banned', false);
    }
}
