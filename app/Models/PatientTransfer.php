<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PatientTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_kunjungan
 * @property int $id_dokter_asal
 * @property int $id_dokter_tujuan
 * @property CarbonImmutable $waktu
 * @property string $alasan
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_kunjungan', 'id_dokter_asal', 'id_dokter_tujuan', 'waktu', 'alasan'])]
class PatientTransfer extends Model
{
    /** @use HasFactory<PatientTransferFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pemindahan_pasien';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_kunjungan' => 'integer',
            'id_dokter_asal' => 'integer',
            'id_dokter_tujuan' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    /**
     * The visit that was moved.
     *
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_kunjungan');
    }

    /**
     * The doctor the patient was moved from.
     *
     * @return BelongsTo<Doctor, $this>
     */
    public function fromDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter_asal');
    }

    /**
     * The doctor the patient was moved to.
     *
     * @return BelongsTo<Doctor, $this>
     */
    public function toDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter_tujuan');
    }
}
