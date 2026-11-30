<?php

namespace App\Enums;

enum BillStatus: string
{
    case Open = 'terbuka';
    case Closed = 'ditutup';

    /**
     * Get the Indonesian display label of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Closed => 'Ditutup',
        };
    }
}
