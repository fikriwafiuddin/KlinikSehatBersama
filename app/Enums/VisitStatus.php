<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Registered = 'terdaftar';
    case InExamination = 'sedang diperiksa';
    case Completed = 'selesai diperiksa';
    case Cancelled = 'dibatalkan';

    /**
     * Get the Indonesian display label of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Terdaftar',
            self::InExamination => 'Sedang Diperiksa',
            self::Completed => 'Selesai Diperiksa',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Determine whether the visit still occupies an active queue slot.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Registered, self::InExamination], true);
    }
}
