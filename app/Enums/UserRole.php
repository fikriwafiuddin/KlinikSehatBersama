<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Doctor = 'dokter';
    case Cashier = 'kasir';

    /**
     * Get the Indonesian display label of the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Doctor => 'Dokter',
            self::Cashier => 'Kasir',
        };
    }
}
