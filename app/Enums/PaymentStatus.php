<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case COMPLETED = 'completed';
    case VOID = 'void';

    public function label(): string
    {
        return match ($this) {
            self::COMPLETED => 'Berhasil',
            self::VOID => 'Dibatalkan (Void)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::COMPLETED => 'bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            self::VOID => 'bg-gray-100 text-gray-600 border border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
        };
    }
}
