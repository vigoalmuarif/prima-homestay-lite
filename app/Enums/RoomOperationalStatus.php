<?php

namespace App\Enums;

enum RoomOperationalStatus: string
{
    case CLEAN = 'clean';
    case DIRTY = 'dirty';
    case MAINTENANCE = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::CLEAN => 'Bersih & Siap',
            self::DIRTY => 'Perlu Dibersihkan',
            self::MAINTENANCE => 'Perbaikan / Maintenance',
        };
    }
}

