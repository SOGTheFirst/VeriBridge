<?php

namespace App\Models;

use App\Services\EmailTemplateService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * VerificationReport Model - Reports with findings and evidence
 */
class VerificationReport extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updated(function (VerificationReport $report) {
            if (!$report->wasChanged('status')) {
                return;
            }

            $slug = match ($report->status) {
                'SUBMITTED' => 'report-released',
                'APPROVED'  => 'report-approved',
                default     => null,
            };

            if (!$slug) {
                return;
            }

            // Load the order and its client
            $order = $report->order()->with('client')->first();
            $client = $order?->client;

            if (!$client) {
                return;
            }

            app(EmailTemplateService::class)->send($client->email, $slug, [
                'user_name'     => $client->fullname,
                'site_name'     => config('app.name'),
                'project_title' => $order->title ?? 'Your Project',
                'date'          => now()->format('d M Y'),
            ]);
        });
    }

    protected $table = 'verification_reports';
    protected $fillable = [
        'order_id',
        'created_by_staff_id',
        'findings',
        'recommendations',
        'status',
        'attachments',
        'submitted_at',
        'approved_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'attachments' => 'json',
    ];

    /**
     * Order this report is for
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(VerificationOrder::class, 'order_id');
    }

    /**
     * Staff member who created this report
     */
    public function createdByStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_staff_id');
    }

    /**
     * Evidence/attachments for this report
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(ReportEvidence::class, 'report_id');
    }

    /**
     * Check if report is submitted
     */
    public function isSubmitted(): bool
    {
        return $this->status === 'SUBMITTED' && $this->submitted_at !== null;
    }

    /**
     * Check if report is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'APPROVED' && $this->approved_at !== null;
    }

    /**
     * Submit the report
     */
    public function submit(): bool
    {
        return $this->update([
            'status' => 'SUBMITTED',
            'submitted_at' => now(),
        ]);
    }

    /**
     * Approve the report
     */
    public function approve(): bool
    {
        return $this->update([
            'status' => 'APPROVED',
            'approved_at' => now(),
        ]);
    }

    /**
     * Get status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'DRAFT' => 'secondary',
            'SUBMITTED' => 'info',
            'APPROVED' => 'success',
            default => 'warning'
        };
    }
}
