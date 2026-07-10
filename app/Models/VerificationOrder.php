<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationOrder extends Model
{
    protected $fillable = [
        'user_id', 'project_id', 'service_id',
        'location', 'description',
        'status',       // PENDING | CONFIRMED | IN_PROGRESS | COMPLETED | CANCELLED
        'amount_gbp',
        'stripe_session_id',
    ];

    protected $casts = [
        'amount_gbp' => 'decimal:2',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(VerificationReport::class, 'order_id');
    }

    public function payment(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }
}
