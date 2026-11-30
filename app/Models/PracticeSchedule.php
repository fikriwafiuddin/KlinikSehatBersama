<?php

namespace App\Models;

use App\Enums\DayOfWeek;
use Carbon\CarbonImmutable;
use Database\Factories\PracticeScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_dokter
 * @property DayOfWeek $hari
 * @property CarbonImmutable $jam_mulai
 * @property CarbonImmutable $jam_selesai
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_dokter', 'hari', 'jam_mulai', 'jam_selesai'])]
class PracticeSchedule extends Model
{
    /** @use HasFactory<PracticeScheduleFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jadwal_praktik';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_dokter' => 'integer',
            'hari' => DayOfWeek::class,
            'jam_mulai' => 'datetime:H:i',
            'jam_selesai' => 'datetime:H:i',
        ];
    }

    /**
     * The doctor who owns the schedule.
     *
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter');
    }
}
