<?php

namespace App\Enums;

enum OfficeType: string
{
    case PUSAT = 'pusat';
    case CABANG = 'cabang';

    /**
     * Get all enum values as array
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function getOptions()
    {
        return [
            self::PUSAT->value => 'Kantor Pusat',
            self::CABANG->value => 'Kantor Cabang',
        ];
    }

    /**
     * Get enum label for display
     */
    public function label(): string
    {
        return match ($this) {
            self::PUSAT => 'Kantor Pusat',
            self::CABANG => 'Kantor Cabang',
        };
    }

    /**
     * Get enum color for UI display
     */
    public function color(): string
    {
        return match ($this) {
            self::PUSAT => 'primary',
            self::CABANG => 'secondary',
        };
    }

    /**
     * Check if office is head office
     */
    public function isHeadOffice(): bool
    {
        return $this === self::PUSAT;
    }

    /**
     * Check if office is branch office
     */
    public function isBranchOffice(): bool
    {
        return $this === self::CABANG;
    }
}
