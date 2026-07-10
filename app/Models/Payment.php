<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records a successful payment transaction.
 *
 * transaction_ref stores the Stripe Checkout session ID and is used as
 * an idempotency key — Payment::where('transaction_ref', $sessionId)->exists()
 * prevents duplicate records on webhook replay or double success-redirect.
 *
 * type: subscription | order
 */
class Payment extends Model
{
    protected $fillable = [
        'user_id', 'subscription_id', 'order_id',
        'amount_gbp', 'currency', 'status',
        'type',             // subscription | order
        'transaction_ref',  // Stripe session ID — idempotency key
        'paid_at',
    ];

    protected $casts = [
        'amount_gbp' => 'decimal:2',
        'paid_at'    => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ClientSubscription::class, 'subscription_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(VerificationOrder::class, 'order_id');
    }
}
