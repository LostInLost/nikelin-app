<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceSchedule extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vehicle_id',
        'service_type',
        'last_service_date',
        'last_service_km',
        'next_service_date',
        'next_service_km',
        'cost',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_service_date' => 'date',
        'next_service_date' => 'date',
        'last_service_km' => 'decimal:2',
        'next_service_km' => 'decimal:2',
        'cost' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vehicle that owns the service schedule.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Scope a query to only include overdue services.
     */
    public function scopeOverdue($query)
    {
        return $query->where('next_service_date', '<', now()->toDateString())
            ->whereNotNull('next_service_date');
    }

    /**
     * Scope a query to only include upcoming services within specified days.
     */
    public function scopeUpcoming($query, $days = 30)
    {
        $endDate = now()->addDays($days)->toDateString();

        return $query->whereBetween('next_service_date', [now()->toDateString(), $endDate])
            ->whereNotNull('next_service_date');
    }

    /**
     * Scope a query to only include services for a specific vehicle.
     */
    public function scopeByVehicle($query, $vehicleId)
    {
        return $query->where('vehicle_id', $vehicleId);
    }

    /**
     * Scope a query to only include services of a specific type.
     */
    public function scopeByServiceType($query, $serviceType)
    {
        return $query->where('service_type', $serviceType);
    }

    /**
     * Scope a query to only include services within a cost range.
     */
    public function scopeWithinCostRange($query, $minCost, $maxCost)
    {
        return $query->whereBetween('cost', [$minCost, $maxCost]);
    }

    /**
     * Check if the service is overdue.
     */
    public function isOverdue(): bool
    {
        if (! $this->next_service_date) {
            return false;
        }

        return $this->next_service_date < now()->toDateString();
    }

    /**
     * Check if the service is due soon (within specified days).
     */
    public function isDueSoon($days = 7): bool
    {
        if (! $this->next_service_date) {
            return false;
        }

        $dueDate = now()->addDays($days)->toDateString();

        return $this->next_service_date <= $dueDate && $this->next_service_date >= now()->toDateString();
    }

    /**
     * Get the number of days until next service.
     */
    public function getDaysUntilNextService(): ?int
    {
        if (! $this->next_service_date) {
            return null;
        }

        return now()->diffInDays($this->next_service_date, false);
    }

    /**
     * Get the kilometers since last service.
     */
    public function getKmSinceLastService(?float $currentKm = null): ?float
    {
        if (! $currentKm || ! $this->last_service_km) {
            return null;
        }

        return $currentKm - $this->last_service_km;
    }

    /**
     * Check if service is due by kilometers.
     */
    public function isDueByKm(?float $currentKm = null): bool
    {
        if (! $currentKm || ! $this->next_service_km) {
            return false;
        }

        return $currentKm >= $this->next_service_km;
    }

    /**
     * Update service schedule after completion.
     */
    public function completeService(
        Carbon $serviceDate,
        float $serviceKm,
        float $cost,
        ?Carbon $nextServiceDate = null,
        ?float $nextServiceKm = null,
        ?string $notes = null
    ): bool {
        $this->last_service_date = $serviceDate;
        $this->last_service_km = $serviceKm;
        $this->cost = $cost;

        if ($nextServiceDate) {
            $this->next_service_date = $nextServiceDate;
        }

        if ($nextServiceKm) {
            $this->next_service_km = $nextServiceKm;
        }

        if ($notes) {
            $this->notes = $notes;
        }

        return $this->save();
    }

    /**
     * Get service status based on date and kilometers.
     */
    public function getServiceStatus(?float $currentKm = null): string
    {
        if ($this->isOverdue() || $this->isDueByKm($currentKm)) {
            return 'overdue';
        }

        if ($this->isDueSoon() || ($currentKm && $this->next_service_km && ($this->next_service_km - $currentKm) <= 1000)) {
            return 'due_soon';
        }

        return 'current';
    }
}
