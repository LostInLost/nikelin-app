<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalFlow extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_id',
        'approver_id',
        'level',
        'status',
        'notes',
        'approved_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => ApprovalStatus::class,
        'level' => 'integer',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the booking that owns the approval flow.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the approver that owns the approval flow.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    /**
     * Scope a query to only include pending approvals.
     */
    public function scopePending($query)
    {
        return $query->where('status', ApprovalStatus::PENDING);
    }

    /**
     * Scope a query to only include approved approvals.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', ApprovalStatus::APPROVED);
    }

    /**
     * Scope a query to only include rejected approvals.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', ApprovalStatus::REJECTED);
    }

    /**
     * Scope a query to only include approvals for a specific level.
     */
    public function scopeByLevel($query, $level)
    {
        return $query->where('level', $level);
    }

    /**
     * Scope a query to only include approvals for a specific approver.
     */
    public function scopeByApprover($query, $approverId)
    {
        return $query->where('approver_id', $approverId);
    }

    /**
     * Approve the approval flow.
     */
    public function approve(?string $notes = null): bool
    {
        $this->status = ApprovalStatus::APPROVED;
        $this->notes = $notes;
        $this->approved_at = now();

        return $this->save();
    }

    /**
     * Reject the approval flow.
     */
    public function reject(?string $notes = null): bool
    {
        $this->status = ApprovalStatus::REJECTED;
        $this->notes = $notes;
        $this->approved_at = now();

        return $this->save();
    }

    /**
     * Check if approval flow is pending.
     */
    public function isPending(): bool
    {
        return $this->status === ApprovalStatus::PENDING;
    }

    /**
     * Check if approval flow is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === ApprovalStatus::APPROVED;
    }

    /**
     * Check if approval flow is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === ApprovalStatus::REJECTED;
    }

    /**
     * Check if approval flow is final (not pending).
     */
    public function isFinal(): bool
    {
        return $this->status->isFinal();
    }
}
