<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * SubscriptionPlan Model - Represents pricing tiers (Basic, Standard, Premium)
 */
class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $table = 'subscription_plans';
    protected $fillable = [
        'service_id',
        'name',
        'description',
        'price_gbp',
        'billing_cycle',
        'check_frequency_days',
        'reports_per_cycle',
        'features',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price_gbp' => 'decimal:2',
        'features' => 'json',
    ];

    /**
     * Service this plan belongs to
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * Client subscriptions to this plan
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class, 'plan_id');
    }

    /**
     * Get pricing display (e.g., "£650/month")
     */
    public function getPricingDisplayAttribute(): string
    {
        $cycle = match($this->billing_cycle) {
            'MONTHLY' => '/month',
            'QUARTERLY' => '/quarter',
            'YEARLY' => '/year',
            default => ''
        };
        
        return "£{$this->price_gbp}{$cycle}";
    }

    /**
     * Get plan tier badge
     */
    public function getTierBadgeAttribute(): string
    {
        return match($this->name) {
            'Basic' => 'info',
            'Standard' => 'primary',
            'Premium' => 'success',
            default => 'secondary'
        };
    }
}
