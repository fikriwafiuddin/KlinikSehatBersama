<?php

namespace App\Enums;

enum ClaimStatus: string
{
    case Submitted = 'diajukan';
    case Approved = 'disetujui';
    case Rejected = 'ditolak';

    /**
     * Get the Indonesian display label of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
