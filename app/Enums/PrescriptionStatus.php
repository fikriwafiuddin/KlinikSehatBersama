<?php

namespace App\Enums;

enum PrescriptionStatus: string
{
    case Unfulfilled = 'belum ditebus';
    case Fulfilled = 'sudah ditebus';

    /**
     * Get the Indonesian display label of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unfulfilled => 'Belum Ditebus',
            self::Fulfilled => 'Sudah Ditebus',
        };
    }
}
