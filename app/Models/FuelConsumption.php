<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelConsumption extends Model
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
        'date',
        'fuel_amount',
        'cost_per_liter',
        'total_cost',
        'odometer_reading',
        'fuel_type',
        'station_name',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date' => 'date',
        'fuel_amount' => 'decimal:2',
        'cost_per_liter' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'odometer_reading' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vehicle that owns the fuel consumption.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get the driver that owns the fuel consumption.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * Scope a query to only include fuel consumptions for a specific vehicle.
     */
    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope a query to only include fuel consumptions for a specific driver.
     */
    public function scopeByDriver($query, $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    /**
     * Scope a query to only include fuel consumptions within date range.
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope a query to only include fuel consumptions for a specific fuel type.
     */
    public function scopeByFuelType($query, $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    /**
     * Scope a query to only include fuel consumptions within cost range.
     */
    public function scopeWithinCostRange($query, $minCost, $maxCost)
    {
        return $query->whereBetween('total_cost', [$minCost, $maxCost]);
    }

    /**
     * Scope a query to only include fuel consumptions for current month.
     */
    public function scopeCurrentMonth($query)
    {
        return $query->whereMonth('date', now()->month)
            ->whereYear('date', now()->year);
    }

    /**
     * Scope a query to only include fuel consumptions for current year.
     */
    public function scopeCurrentYear($query)
    {
        return $query->whereYear('date', now()->year);
    }

    /**
     * Get the fuel efficiency (km per liter) if previous record exists.
     */
    public function getFuelEfficiency(): ?float
    {
        $previousRecord = static::where('vehicle_id', $this->vehicle_id)
            ->where('date', '<', $this->date)
            ->orderBy('date', 'desc')
            ->first();

        if (! $previousRecord) {
            return null;
        }

        $distanceTraveled = $this->odometer_reading - $previousRecord->odometer_reading;

        if ($distanceTraveled <= 0 || $this->fuel_amount <= 0) {
            return null;
        }

        return $distanceTraveled / $this->fuel_amount;
    }

    /**
     * Get the distance traveled since last fuel consumption.
     */
    public function getDistanceTraveled(): ?float
    {
        $previousRecord = static::where('vehicle_id', $this->vehicle_id)
            ->where('date', '<', $this->date)
            ->orderBy('date', 'desc')
            ->first();

        if (! $previousRecord) {
            return null;
        }

        return $this->odometer_reading - $previousRecord->odometer_reading;
    }

    /**
     * Get the cost per kilometer.
     */
    public function getCostPerKm(): ?float
    {
        $distanceTraveled = $this->getDistanceTraveled();

        if (! $distanceTraveled || $distanceTraveled <= 0) {
            return null;
        }

        return $this->total_cost / $distanceTraveled;
    }

    /**
     * Check if this is the first fuel record for the vehicle.
     */
    public function isFirstRecord(): bool
    {
        return ! static::where('vehicle_id', $this->vehicle_id)
            ->where('date', '<', $this->date)
            ->exists();
    }

    /**
     * Get fuel consumption statistics for a vehicle within date range.
     */
    public static function getVehicleStats($vehicleId, Carbon $startDate, Carbon $endDate): array
    {
        $records = static::where('vehicle_id', $vehicleId)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get();

        if ($records->isEmpty()) {
            return [
                'total_fuel' => 0,
                'total_cost' => 0,
                'total_distance' => 0,
                'average_efficiency' => 0,
                'average_cost_per_km' => 0,
            ];
        }

        $totalFuel = $records->sum('fuel_amount');
        $totalCost = $records->sum('total_cost');

        $firstRecord = $records->first();
        $lastRecord = $records->last();
        $totalDistance = $lastRecord->odometer_reading - $firstRecord->odometer_reading;

        $averageEfficiency = $totalDistance > 0 && $totalFuel > 0 ? $totalDistance / $totalFuel : 0;
        $averageCostPerKm = $totalDistance > 0 ? $totalCost / $totalDistance : 0;

        return [
            'total_fuel' => $totalFuel,
            'total_cost' => $totalCost,
            'total_distance' => $totalDistance,
            'average_efficiency' => $averageEfficiency,
            'average_cost_per_km' => $averageCostPerKm,
        ];
    }
}
