<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DoctorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property string|null $spesialisasi
 * @property int $biaya_pemeriksaan
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['nama', 'spesialisasi', 'biaya_pemeriksaan'])]
class Doctor extends Model
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'dokter';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'biaya_pemeriksaan' => 'integer',
        ];
    }

    /**
     * Staff accounts linked to this doctor.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_dokter');
    }

    /**
     * Weekly practice schedules of the doctor.
     *
     * @return HasMany<PracticeSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(PracticeSchedule::class, 'id_dokter');
    }

    /**
     * Per-date attendance records of the doctor.
     *
     * @return HasMany<DoctorAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(DoctorAttendance::class, 'id_dokter');
    }

    /**
     * Visits handled by the doctor.
     *
     * @return HasMany<Visit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'id_dokter');
    }
}
