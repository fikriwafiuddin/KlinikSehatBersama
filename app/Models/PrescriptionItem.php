<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PrescriptionItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_resep
 * @property int $id_obat
 * @property int $jumlah
 * @property string $aturan_pakai
 * @property int $harga_obat
 * @property bool $stok_cukup
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_resep', 'id_obat', 'jumlah', 'aturan_pakai', 'harga_obat', 'stok_cukup'])]
class PrescriptionItem extends Model
{
    /** @use HasFactory<PrescriptionItemFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'detail_resep';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_resep' => 'integer',
            'id_obat' => 'integer',
            'jumlah' => 'integer',
            'harga_obat' => 'integer',
            'stok_cukup' => 'boolean',
        ];
    }

    /**
     * The prescription the line belongs to.
     *
     * @return BelongsTo<Prescription, $this>
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'id_resep');
    }

    /**
     * The prescribed medicine.
     *
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'id_obat');
    }
}
