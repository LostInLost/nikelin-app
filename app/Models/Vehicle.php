<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vehicle_type_id',
        'office_id',
        'license_plate',
        'brand',
        'model',
        'year',
        'fuel_consumption',
        'is_rented',
        'rental_company',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => VehicleStatus::class,
        'is_rented' => 'boolean',
        'fuel_consumption' => 'decimal:2',
        'year' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vehicle type that owns the vehicle.
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    /**
     * Get the office that owns the vehicle.
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Get the bookings for the vehicle.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the usage histories for the vehicle.
     */
    public function usageHistories(): HasMany
    {
        return $this->hasMany(UsageHistory::class);
    }

    /**
     * Get the service schedules for the vehicle.
     */
    public function serviceSchedules(): HasMany
    {
        return $this->hasMany(ServiceSchedule::class);
    }

    /**
     * Get the fuel consumptions for the vehicle.
     */
    public function fuelConsumptions(): HasMany
    {
        return $this->hasMany(FuelConsumption::class);
    }

    /**
     * Scope a query to only include available vehicles.
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', VehicleStatus::AVAILABLE);
    }

    /**
     * Scope a query to only include vehicles in use.
     */
    public function scopeInUse($query)
    {
        return $query->where('status', VehicleStatus::IN_USE);
    }

    /**
     * Scope a query to only include vehicles under maintenance.
     */
    public function scopeUnderMaintenance($query)
    {
        return $query->where('status', VehicleStatus::MAINTENANCE);
    }

    /**
     * Scope a query to only include rented vehicles.
     */
    public function scopeRented($query)
    {
        return $query->where('is_rented', true);
    }

    /**
     * Scope a query to only include owned vehicles.
     */
    public function scopeOwned($query)
    {
        return $query->where('is_rented', false);
    }
}
