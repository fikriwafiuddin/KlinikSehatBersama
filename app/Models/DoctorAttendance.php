<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Carbon\CarbonImmutable;
use Database\Factories\DoctorAttendanceFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_dokter
 * @property CarbonImmutable $tanggal
 * @property AttendanceStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_dokter', 'tanggal', 'status'])]
class DoctorAttendance extends Model
{
    /** @use HasFactory<DoctorAttendanceFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'kehadiran_dokter';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_dokter' => 'integer',
            'tanggal' => 'date:Y-m-d',
            'status' => AttendanceStatus::class,
        ];
    }

    /**
     * Store the attendance date as a Y-m-d string whether a Carbon
     * instance or a string is given, so date comparisons stay consistent.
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
     * The doctor the attendance record belongs to.
     *
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter');
    }
}
