<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'belum lunas';
    case WaitingClaim = 'menunggu klaim';
    case Paid = 'lunas';

    /**
     * Get the Indonesian display label of the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::WaitingClaim => 'Menunggu Klaim',
            self::Paid => 'Lunas',
        };
    }

    /**
     * Determine whether the status is final (no longer waiting on a claim).
     */
    public function isFinal(): bool
    {
        return $this !== self::WaitingClaim;
    }
}
