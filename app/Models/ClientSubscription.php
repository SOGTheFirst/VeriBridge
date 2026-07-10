<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ClientSubscription Model - Tracks active subscriptions for clients
 */
class ClientSubscription extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'subscriptions';
    protected $fillable = [
        'user_id',
        'service_id',
        'plan_id',
        'status',
        'started_at',
        'ends_at',
        'stripe_session_id',
        'stripe_customer_id',
        'stripe_subscription_id',
        'renewal_at',
        'amount_gbp',
        'project_description',
        'location',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'renewal_at' => 'datetime',
        'amount_gbp' => 'decimal:2',
    ];

    /**
     * Client who owns this subscription
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Service being subscribed to
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * Plan associated with this subscription
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /**
     * Verification orders for this subscription
     */
    public function verificationOrders(): HasMany
    {
        return $this->hasMany(VerificationOrder::class, 'subscription_id');
    }

    /**
     * Payments for this subscription
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'subscription_id');
    }

    /**
     * Check if subscription is currently active
     */
    public function isActive(): bool
    {
        return $this->status === 'ACTIVE' && (!$this->ends_at || $this->ends_at->isFuture());
    }

    /**
     * Check if subscription needs renewal
     */
    public function needsRenewal(): bool
    {
        return $this->renewal_at && $this->renewal_at->isPast();
    }

    /**
     * Cancel the subscription
     */
    public function cancel(): bool
    {
        return $this->update([
            'status' => 'CANCELLED',
            'ends_at' => now(),
        ]);
    }
}
