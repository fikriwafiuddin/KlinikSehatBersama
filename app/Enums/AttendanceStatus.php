<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'hadir';
    case Absent = 'tidak hadir';

    /**
     * Get the Indonesian display label of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Absent => 'Tidak Hadir',
        };
    }
}
