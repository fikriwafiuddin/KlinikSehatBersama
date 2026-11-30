<?php

namespace App\Enums;

enum BillItemType: string
{
    case Registration = 'pendaftaran';
    case Examination = 'pemeriksaan';
    case Action = 'tindakan';
    case Medicine = 'obat';

    /**
     * Get the Indonesian display label of the item type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Biaya Pendaftaran',
            self::Examination => 'Biaya Pemeriksaan',
            self::Action => 'Biaya Tindakan',
            self::Medicine => 'Biaya Obat',
        };
    }
}
