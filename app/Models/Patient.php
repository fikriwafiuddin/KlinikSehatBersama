<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PatientFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nik
 * @property string $nama
 * @property CarbonImmutable $tanggal_lahir
 * @property string|null $no_tlp
 * @property string|null $alamat
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['nik', 'nama', 'tanggal_lahir', 'no_tlp', 'alamat'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pasien';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
        ];
    }

    /**
     * Store the birth date as a Y-m-d string whether a Carbon instance or
     * a string is given, so date comparisons stay consistent.
     *
     * @return Attribute<never, DateTimeInterface|string|null>
     */
    protected function tanggalLahir(): Attribute
    {
        return Attribute::make(
            set: fn (DateTimeInterface|string|null $value): ?string => $value instanceof DateTimeInterface
                ? $value->format('Y-m-d')
                : $value,
        );
    }

    /**
     * Insurance policies owned by the patient.
     *
     * @return HasMany<InsurancePolicy, $this>
     */
    public function policies(): HasMany
    {
        return $this->hasMany(InsurancePolicy::class, 'id_pasien');
    }

    /**
     * Visits registered for the patient.
     *
     * @return HasMany<Visit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'id_pasien');
    }
}
