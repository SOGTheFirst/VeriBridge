<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'user_id', 'subscription_id',
        'title', 'description', 'location', 'type',
        'status',       // PENDING | ACTIVE | PAUSED | CLOSED
    ];

    protected $casts = [
        'status' => 'string',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ClientSubscription::class, 'subscription_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(VerificationOrder::class, 'project_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(VerificationReport::class, 'project_id');
    }

    public function customStats(): HasMany
    {
        return $this->hasMany(ProjectCustomStat::class, 'project_id');
    }
}
