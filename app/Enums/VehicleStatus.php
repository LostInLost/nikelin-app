<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case AVAILABLE = 'available';
    case IN_USE = 'in_use';
    case MAINTENANCE = 'maintenance';

    /**
     * Get all enum values as array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get enum label for display
     */
    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Available',
            self::IN_USE => 'In Use',
            self::MAINTENANCE => 'Under Maintenance',
        };
    }

    /**
     * Get enum color for UI display
     */
    public function color(): string
    {
        return match ($this) {
            self::AVAILABLE => 'success',
            self::IN_USE => 'primary',
            self::MAINTENANCE => 'warning',
        };
    }

    /**
     * Check if vehicle is available for booking
     */
    public function isAvailable(): bool
    {
        return $this === self::AVAILABLE;
    }

    /**
     * Check if vehicle is currently in use
     */
    public function isInUse(): bool
    {
        return $this === self::IN_USE;
    }
}
