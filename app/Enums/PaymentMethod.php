<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'tunai';
    case Insurance = 'asuransi';

    /**
     * Get the Indonesian display label of the method.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Insurance => 'Asuransi',
        };
    }
}
