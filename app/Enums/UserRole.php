<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case USER = 'user';
    case APPROVER = 'approver';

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
            self::ADMIN => 'Administrator',
            self::USER => 'User',
            self::APPROVER => 'Approver',
        };
    }

    /**
     * Check if user role can approve
     */
    public function canApprove(): bool
    {
        return match ($this) {
            self::ADMIN => true,
            self::APPROVER => true,
            default => false,
        };
    }
}
