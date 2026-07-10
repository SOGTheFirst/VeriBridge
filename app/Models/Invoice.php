<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Billing invoice record — one per payment cycle.
 * Generated on subscription activation and each renewal.
 */
class Invoice extends Model
{
    protected $fillable = [
        'user_id', 'subscription_id',
        'amount_gbp', 'currency', 'status',
        'stripe_invoice_id',
        'issued_at', 'due_at', 'paid_at',
    ];

    protected $casts = [
        'amount_gbp' => 'decimal:2',
        'issued_at'  => 'datetime',
        'due_at'     => 'datetime',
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
}
