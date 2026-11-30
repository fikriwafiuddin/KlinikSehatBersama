<?php

namespace App\Models;

use App\Enums\BillStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $id_kunjungan
 * @property int $total_biaya
 * @property BillStatus $status
 * @property CarbonImmutable|null $tanggal_tutup
 * @property string|null $catatan_tutup
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_kunjungan', 'total_biaya', 'status', 'tanggal_tutup', 'catatan_tutup'])]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tagihan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_kunjungan' => 'integer',
            'total_biaya' => 'integer',
            'status' => BillStatus::class,
            'tanggal_tutup' => 'datetime',
        ];
    }

    /**
     * The visit the bill belongs to.
     *
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_kunjungan');
    }

    /**
     * Cost lines of the bill (one per fee component).
     *
     * @return HasMany<BillItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class, 'id_tagihan');
    }

    /**
     * Payments recorded against the bill.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'id_tagihan');
    }
}
