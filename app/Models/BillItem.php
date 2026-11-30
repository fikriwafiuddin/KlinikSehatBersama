<?php

namespace App\Models;

use App\Enums\BillItemType;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BillItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_tagihan
 * @property BillItemType $jenis_biaya
 * @property string $nama_biaya
 * @property string|null $referensi_tipe
 * @property int|null $referensi_id
 * @property int $nominal
 * @property int $ditanggung_asuransi
 * @property int $ditanggung_pasien
 * @property PaymentStatus $status_bayar
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'id_tagihan',
    'jenis_biaya',
    'nama_biaya',
    'referensi_tipe',
    'referensi_id',
    'nominal',
    'ditanggung_asuransi',
    'ditanggung_pasien',
    'status_bayar',
])]
class BillItem extends Model
{
    /** @use HasFactory<BillItemFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'detail_tagihan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_tagihan' => 'integer',
            'jenis_biaya' => BillItemType::class,
            'referensi_id' => 'integer',
            'nominal' => 'integer',
            'ditanggung_asuransi' => 'integer',
            'ditanggung_pasien' => 'integer',
            'status_bayar' => PaymentStatus::class,
        ];
    }

    /**
     * The bill the line belongs to.
     *
     * @return BelongsTo<Bill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'id_tagihan');
    }
}
