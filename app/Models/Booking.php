<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'applicant_id',
        'start_date',
        'end_date',
        'purpose',
        'status_id',
        'current_approval_level',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'current_approval_level' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vehicle that owns the booking.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver that owns the booking.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Get the applicant that owns the booking.
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    /**
     * Get the booking status that owns the booking.
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(BookingStatus::class, 'status_id');
    }

    /**
     * Get the approval flows for the booking.
     */
    public function approvalFlows(): HasMany
    {
        return $this->hasMany(ApprovalFlow::class);
    }

    /**
     * Get the usage histories for the booking.
     */
    public function usageHistories(): HasMany
    {
        return $this->hasMany(UsageHistory::class);
    }

    /**
     * Scope a query to only include bookings for a specific status.
     */
    public function scopeByStatus($query, $statusId)
    {
        return $query->where('status_id', $statusId);
    }

    /**
     * Scope a query to only include bookings for a specific applicant.
     */
    public function scopeByApplicant($query, $applicantId)
    {
        return $query->where('applicant_id', $applicantId);
    }

    /**
     * Scope a query to only include bookings for a specific driver.
     */
    public function scopeByDriver($query, $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    /**
     * Scope a query to only include bookings for a specific vehicle.
     */
    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope a query to only include bookings within date range.
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_date', [$startDate, $endDate])
            ->orWhereBetween('end_date', [$startDate, $endDate]);
    }

    /**
     * Get the duration of the booking in days.
     */
    public function getDurationInDays(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    /**
     * Check if booking is currently active.
     */
    public function isActive(): bool
    {
        $now = now();

        return $this->start_date <= $now && $this->end_date >= $now;
    }

    /**
     * Check if booking is in the future.
     */
    public function isFuture(): bool
    {
        return $this->start_date > now();
    }

    /**
     * Check if booking is in the past.
     */
    public function isPast(): bool
    {
        return $this->end_date < now();
    }

    /**
     * Check if there's a conflicting booking for the same vehicle and time period.
     */
    public static function hasConflictingBooking($vehicleId, $startDate, $endDate, $excludeBookingId = null): bool
    {
        $query = static::where('vehicle_id', $vehicleId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate) {
                    // Case 1: New booking starts during existing booking
                    $q->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $startDate);
                })
                    ->orWhere(function ($q) use ($endDate) {
                        // Case 2: New booking ends during existing booking
                        $q->where('start_date', '<=', $endDate)
                            ->where('end_date', '>=', $endDate);
                    })
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        // Case 3: New booking completely contains existing booking
                        $q->where('start_date', '>=', $startDate)
                            ->where('end_date', '<=', $endDate);
                    })
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        // Case 4: Existing booking completely contains new booking
                        $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                    });
            })
            // Only check approved or pending bookings (not rejected)
            ->whereHas('status', function ($query) {
                $query->whereNotIn('name', ['Rejected']);
            });

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->exists();
    }

    /**
     * Get conflicting bookings for the same vehicle and time period.
     */
    public static function getConflictingBookings($vehicleId, $startDate, $endDate, $excludeBookingId = null)
    {
        $query = static::where('vehicle_id', $vehicleId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate) {
                    // Case 1: New booking starts during existing booking
                    $q->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $startDate);
                })
                    ->orWhere(function ($q) use ($endDate) {
                        // Case 2: New booking ends during existing booking
                        $q->where('start_date', '<=', $endDate)
                            ->where('end_date', '>=', $endDate);
                    })
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        // Case 3: New booking completely contains existing booking
                        $q->where('start_date', '>=', $startDate)
                            ->where('end_date', '<=', $endDate);
                    })
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        // Case 4: Existing booking completely contains new booking
                        $q->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                    });
            })
            // Only check approved or pending bookings (not rejected)
            ->whereHas('status', function ($query) {
                $query->whereNotIn('name', ['Rejected']);
            })
            ->with(['applicant', 'status']);

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->get();
    }
}
