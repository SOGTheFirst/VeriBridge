<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A purchasable recurring plan under a Service.
 *
 * features JSON structure:
 * {
 *   "permissions": ["site-visits", "analytics", "bridge-ai"],
 *   "items":       ["Monthly site visit", "AI anomaly detection"]
 * }
 *
 * Always use features['permissions'] for access checks and
 * features['items'] for display lists.
 *
 * billing_cycle: MONTHLY | ONE_TIME
 * price_gbp = 0 on Platinum/contact-only plans → never sent to Stripe.
 */
class SubscriptionPlan extends Model
{
    protected $fillable = [
        'service_id', 'name', 'slug', 'description',
        'price_gbp', 'billing_cycle', 'features', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'features'  => 'array',
        'price_gbp' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class, 'plan_id');
    }
}
