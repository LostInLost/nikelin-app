<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageHistory extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_id',
        'vehicle_id',
        'driver_id',
        'start_km',
        'end_km',
        'fuel_used',
        'start_time',
        'end_time',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_km' => 'decimal:2',
        'end_km' => 'decimal:2',
        'fuel_used' => 'decimal:2',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the booking that owns the usage history.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the vehicle that owns the usage history.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver that owns the usage history.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Scope a query to only include completed usage histories.
     */
    public function scopeCompleted($query)
    {
        return $query->whereNotNull('end_time')
            ->whereNotNull('end_km');
    }

    /**
     * Scope a query to only include ongoing usage histories.
     */
    public function scopeOngoing($query)
    {
        return $query->whereNull('end_time')
            ->orWhereNull('end_km');
    }

    /**
     * Scope a query to only include usage histories for a specific vehicle.
     */
    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope a query to only include usage histories for a specific driver.
     */
    public function scopeByDriver($query, $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    /**
     * Scope a query to only include usage histories within date range.
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_time', [$startDate, $endDate]);
    }

    /**
     * Get the total distance traveled in kilometers.
     */
    public function getTotalDistanceAttribute(): ?float
    {
        if ($this->start_km && $this->end_km) {
            return $this->end_km - $this->start_km;
        }

        return null;
    }

    /**
     * Get the duration of usage in hours.
     */
    public function getDurationInHours(): ?float
    {
        if ($this->start_time && $this->end_time) {
            return $this->start_time->diffInHours($this->end_time);
        }

        return null;
    }

    /**
     * Get the fuel efficiency (km per liter).
     */
    public function getFuelEfficiency(): ?float
    {
        if ($this->getTotalDistanceAttribute() && $this->fuel_used && $this->fuel_used > 0) {
            return $this->getTotalDistanceAttribute() / $this->fuel_used;
        }

        return null;
    }

    /**
     * Check if usage history is completed.
     */
    public function isCompleted(): bool
    {
        return $this->end_time !== null && $this->end_km !== null;
    }

    /**
     * Check if usage history is ongoing.
     */
    public function isOngoing(): bool
    {
        return ! $this->isCompleted();
    }

    /**
     * Complete the usage history.
     */
    public function complete(float $endKm, ?float $fuelUsed = null, ?string $notes = null): bool
    {
        $this->end_km = $endKm;
        $this->end_time = now();

        if ($fuelUsed !== null) {
            $this->fuel_used = $fuelUsed;
        }

        if ($notes !== null) {
            $this->notes = $notes;
        }

        return $this->save();
    }
}
