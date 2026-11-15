<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CHECKED_IN = 'checked_in';
    case CHECKED_OUT = 'checked_out';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Konfirmasi',
            self::CONFIRMED => 'Terkonfirmasi',
            self::CHECKED_IN => 'Check-in (Aktif)',
            self::CHECKED_OUT => 'Selesai (Check-out)',
            self::CANCELLED => 'Dibatalkan',
            self::EXPIRED => 'Hangus (No-Show)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
            self::CONFIRMED => 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-400',
            self::CHECKED_IN => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
            self::CHECKED_OUT => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
            self::CANCELLED => 'bg-danger-50 text-danger-700 dark:bg-danger-500/15 dark:text-danger-400',
            self::EXPIRED => 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-400 dark:border-amber-500/20',
        };
    }
}

