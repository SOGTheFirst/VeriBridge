<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * VerificationOrder Model - Individual verification/inspection orders
 */
class VerificationOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'verification_orders';
    protected $fillable = [
        'user_id',
        'service_id',
        'subscription_id',
        'assigned_staff_id',
        'order_type',
        'status',
        'payment_status',
        'title',
        'description',
        'location',
        'scheduled_date',
        'completed_date',
        'cost_gbp',
        'stripe_session_id',
    ];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'completed_date' => 'datetime',
        'cost_gbp' => 'decimal:2',
    ];

    /**
     * Client who requested this verification
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Service being performed
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /**
     * Related subscription (if applicable)
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ClientSubscription::class, 'subscription_id');
    }

    /**
     * Staff member assigned to this order
     */
    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'assigned_staff_id');
    }

    /**
     * Reports submitted for this order
     */
    public function reports(): HasMany
    {
        return $this->hasMany(VerificationReport::class, 'order_id');
    }

    /**
     * Latest report
     */
    public function latestReport(): HasOne
    {
        return $this->hasOne(VerificationReport::class, 'order_id')->latestOfMany();
    }

    /**
     * Check if order is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    /**
     * Check if order is in progress
     */
    public function isInProgress(): bool
    {
        return $this->status === 'IN_PROGRESS';
    }

    /**
     * Mark order as in progress
     */
    public function markInProgress(): bool
    {
        return $this->update(['status' => 'IN_PROGRESS']);
    }

    /**
     * Complete the order
     */
    public function complete(): bool
    {
        return $this->update([
            'status' => 'COMPLETED',
            'completed_date' => now(),
        ]);
    }

    /**
     * Get status badge color
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'PENDING' => 'warning',
            'IN_PROGRESS' => 'info',
            'COMPLETED' => 'success',
            'CANCELLED' => 'danger',
            default => 'secondary'
        };
    }
}
