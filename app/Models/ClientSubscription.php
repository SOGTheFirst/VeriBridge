<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientSubscription extends Model
{
    protected $table = 'subscriptions';

    protected $fillable = [
        'user_id', 'plan_id', 'project_id',
        'status',       // ACTIVE | CANCELLED | EXPIRED | PENDING
        'amount_gbp',
        'started_at', 'renewal_at',
        'stripe_subscription_id', 'stripe_session_id',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'renewal_at' => 'datetime',
        'amount_gbp' => 'decimal:2',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ── Lifecycle helpers ─────────────────────────────────────────────────────

    public function isActive(): bool
    {
        // Returns true if status === ACTIVE and renewal_at is in the future
        // ...
    }

    public function needsRenewal(): bool
    {
        // Returns true if renewal_at is within the next 7 days
        // ...
    }

    public function cancel(): void
    {
        // Set status to CANCELLED; optionally cancel Stripe subscription via API
        // ...
    }
}
