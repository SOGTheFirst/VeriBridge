<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'fullname', 'email', 'phone', 'country', 'password',
        'email_verified_at', 'two_factor_enabled', 'two_factor_secret',
        'preferences', 'session_id',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected $casts = [
        'email_verified_at'  => 'datetime',
        'two_factor_enabled' => 'boolean',
        'preferences'        => 'array',
        'password'           => 'hashed',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class, 'user_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(VerificationOrder::class, 'user_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    public function kyc(): HasOne
    {
        return $this->hasOne(KycSubmission::class, 'user_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function activeSubscription(): ?ClientSubscription
    {
        // Returns the latest ACTIVE ClientSubscription with plan eagerly loaded
        // ...
    }

    public function planHasFeature(string $key): bool
    {
        // Checks activeSubscription()->plan->features['permissions'] for $key
        // Returns false if no active subscription exists
        // ...
    }

    public function hasPortalAccess(): bool
    {
        // Returns true if user has a verified email and an active subscription
        // ...
    }
}
