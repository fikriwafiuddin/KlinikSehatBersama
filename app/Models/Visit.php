<?php

namespace App\Models;

use App\Enums\VisitStatus;
use Carbon\CarbonImmutable;
use Database\Factories\VisitFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $id_pasien
 * @property int $id_dokter
 * @property CarbonImmutable $tanggal
 * @property int $no_antrean
 * @property VisitStatus $status
 * @property string|null $keluhan
 * @property string|null $hasil_pemeriksaan
 * @property string|null $catatan_tambahan
 * @property string|null $alasan_pembatalan
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Patient $patient
 * @property-read Doctor $doctor
 * @property-read PatientTransfer|null $latestTransfer
 */
#[Fillable([
    'id_pasien',
    'id_dokter',
    'tanggal',
    'no_antrean',
    'status',
    'keluhan',
    'hasil_pemeriksaan',
    'catatan_tambahan',
    'alasan_pembatalan',
])]
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'kunjungan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_pasien' => 'integer',
            'id_dokter' => 'integer',
            'tanggal' => 'date:Y-m-d',
            'no_antrean' => 'integer',
            'status' => VisitStatus::class,
        ];
    }

    /**
     * Store the visit date as a Y-m-d string whether a Carbon instance or
     * a string is given, so date comparisons stay consistent.
     *
     * @return Attribute<never, DateTimeInterface|string|null>
     */
    protected function tanggal(): Attribute
    {
        return Attribute::make(
            set: fn (DateTimeInterface|string|null $value): ?string => $value instanceof DateTimeInterface
                ? $value->format('Y-m-d')
                : $value,
        );
    }

    /**
     * The registered patient.
     *
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    /**
     * The doctor currently responsible for the visit.
     *
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter');
    }

    /**
     * Transfers recorded for the visit.
     *
     * @return HasMany<PatientTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(PatientTransfer::class, 'id_kunjungan');
    }

    /**
     * The most recent transfer of the visit.
     *
     * @return HasOne<PatientTransfer, $this>
     */
    public function latestTransfer(): HasOne
    {
        return $this->hasOne(PatientTransfer::class, 'id_kunjungan')->latestOfMany('waktu');
    }

    /**
     * Diagnoses recorded during the examination.
     *
     * @return HasMany<VisitDiagnosis, $this>
     */
    public function diagnoses(): HasMany
    {
        return $this->hasMany(VisitDiagnosis::class, 'id_kunjungan');
    }

    /**
     * Medical actions performed during the examination.
     *
     * @return HasMany<VisitAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(VisitAction::class, 'id_kunjungan');
    }

    /**
     * The prescription issued for the visit, if any.
     *
     * @return HasOne<Prescription, $this>
     */
    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class, 'id_kunjungan');
    }

    /**
     * The bill generated for the visit, if any.
     *
     * @return HasOne<Bill, $this>
     */
    public function bill(): HasOne
    {
        return $this->hasOne(Bill::class, 'id_kunjungan');
    }
}
