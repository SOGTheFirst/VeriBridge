<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
        protected $table = 'users';

        protected $fillable = [
            'ref_code',
            'firstname',
            'lastname',
            'username',
            'email',
            'password',
            'phone',
            'country',
            'address',
            'active_project_id',
            'session_id',
            'preferences',
        ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'preferences' => 'array',
        ];
    }
    /**
     * Get the user's full name
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->firstname} {$this->lastname}";
    }

    /**
     * Check if user is a client
     */
    public function isClient(): bool
    {
        return $this->user_type === 'CLIENT';
    }

    /**
     * Check if user is staff
     */
    public function isStaff(): bool
    {
        return $this->user_type === 'STAFF';
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->user_type === 'ADMIN';
    }

    public function isUser(): bool
    {
        return $this->user_type === 'USER';
    }

    /**
     * Check if user is control (super admin)
     */
    public function isControl(): bool
    {
        return $this->user_type === 'CONTROL';
    }

    /**
     * Client's subscriptions
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class, 'user_id');
    }

    /**
     * The user's current active subscription (with plan eager-loaded)
     */
    public function activeSubscription(): ?ClientSubscription
    {
        return $this->subscriptions()
            ->where('status', 'ACTIVE')
            ->where(fn($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->latest()
            ->with('plan')
            ->first();
    }

    /**
     * True if the user has paid for anything — a subscription or a one-time order.
     * Used to decide whether to unlock the portal dashboard and sidebar nav.
     */
    public function hasPortalAccess(): bool
    {
        if ($this->activeSubscription() !== null) {
            return true;
        }
        return $this->verificationOrders()
            ->where('payment_status', 'PAID')
            ->exists();
    }

    /**
     * Check if the user's active plan includes a given feature key
     */
    public function planHasFeature(string $feature): bool
    {
        $sub = $this->activeSubscription();
        if (!$sub || !$sub->plan) {
            return false;
        }
        $featuresData = $sub->plan->features ?? [];
        $permissions  = is_array($featuresData['permissions'] ?? null)
            ? $featuresData['permissions']
            : (array) $featuresData;
        return in_array($feature, $permissions);
    }

    /**
     * Client's verification orders
     */
    public function verificationOrders(): HasMany
    {
        return $this->hasMany(VerificationOrder::class, 'user_id');
    }

    /**
     * Client's payments
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    /**
     * Client's invoices
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'user_id');
    }

    /**
     * User permissions
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_user', 'user_id', 'permission_id')->withTimestamps();
    }

    /**
     * Organizations the user belongs to
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_user', 'user_id', 'organization_id')->withPivot('role')->withTimestamps();
    }

    /**
     * User's field tasks
     */
    public function fieldTasks(): HasMany
    {
        return $this->hasMany(FieldTask::class, 'assigned_user_id');
    }

    /**
     * Messages sent by this user
     */
    public function messagesSent(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * Messages received by this user
     */
    public function messagesReceived(): HasMany
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }

    /**
     * Staff's assigned verification orders
     */
    public function assignedOrders(): HasMany
    {
        return $this->hasMany(VerificationOrder::class, 'assigned_staff_id');
    }

    /**
     * Staff's submitted reports
     */
    public function submittedReports(): HasMany
    {
        return $this->hasMany(VerificationReport::class, 'created_by_staff_id');
    }

    /**
     * Client's projects
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'user_id');
    }

    /**
     * Client's active project
     */
    public function activeProject()
    {
        return $this->belongsTo(Project::class, 'active_project_id');
    }

    public function hasTwoFactorEnabled(): bool
    {
        return (bool) ($this->two_factor_enabled ?? false) && !empty($this->two_factor_secret ?? null);
    }
}