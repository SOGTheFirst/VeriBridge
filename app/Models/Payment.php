<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payment Model - Tracks all financial transactions
 */
class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';
    protected $fillable = [
        'user_id',
        'subscription_id',
        'order_id',
        'invoice_id',
        'amount_gbp',
        'payment_method',
        'status',
        'transaction_ref',
        'gateway_reference',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'amount_gbp' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * Client who made the payment
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Related subscription (if applicable)
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ClientSubscription::class, 'subscription_id');
    }

    /**
     * Related order (if applicable)
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(VerificationOrder::class, 'order_id');
    }

    /**
     * Related invoice (if applicable)
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**
     * Check if payment is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'COMPLETED' && $this->paid_at !== null;
    }

    /**
     * Check if payment is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    /**
     * Mark payment as completed
     */
    public function markAsCompleted(string $gatewayRef = null): bool
    {
        return $this->update([
            'status' => 'COMPLETED',
            'gateway_reference' => $gatewayRef,
            'paid_at' => now(),
        ]);
    }

    /**
     * Get status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'PENDING' => 'warning',
            'COMPLETED' => 'success',
            'FAILED' => 'danger',
            'REFUNDED' => 'secondary',
            default => 'info'
        };
    }

    /**
     * Get formatted amount
     */
    public function getFormattedAmountAttribute(): string
    {
        return "£" . number_format($this->amount_gbp, 2);
    }
}
