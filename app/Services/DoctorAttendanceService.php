<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\VisitStatus;
use App\Models\Doctor;
use App\Models\DoctorAttendance;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class DoctorAttendanceService
{
    /**
     * Attendance status of a doctor on a date. Doctors without a record
     * are considered present (BR-06: a schedule does not guarantee presence,
     * but only an explicit absence blocks registration).
     */
    public function statusFor(Doctor $doctor, CarbonImmutable $date): AttendanceStatus
    {
        $attendance = $doctor->attendances()
            ->where('tanggal', $date->toDateString())
            ->first();

        if ($attendance === null) {
            return AttendanceStatus::Present;
        }

        return $attendance->status;
    }

    /**
     * Record (or update) the attendance status of a doctor on a date.
     */
    public function mark(Doctor $doctor, CarbonImmutable $date, AttendanceStatus $status): DoctorAttendance
    {
        /** @var DoctorAttendance */
        return DoctorAttendance::query()->updateOrCreate(
            ['id_dokter' => $doctor->id, 'tanggal' => $date->toDateString()],
            ['status' => $status],
        );
    }

    /**
     * Whether the doctor is explicitly marked absent on the date.
     */
    public function isAbsent(Doctor $doctor, CarbonImmutable $date): bool
    {
        return $this->statusFor($doctor, $date) === AttendanceStatus::Absent;
    }

    /**
     * Doctors who have a practice schedule on the weekday of the date,
     * together with their attendance for that date and the number of
     * registered visits waiting for them.
     *
     * @return Collection<int, Doctor>
     */
    public function doctorsScheduledOn(CarbonImmutable $date): Collection
    {
        return Doctor::query()
            ->whereHas('schedules', fn ($query) => $query->where('hari', DayOfWeek::fromDate($date)->value))
            ->with(['schedules' => fn ($query) => $query->where('hari', DayOfWeek::fromDate($date)->value)])
            ->withCount(['visits' => fn ($query) => $query
                ->where('tanggal', $date->toDateString())
                ->where('status', VisitStatus::Registered->value)])
            ->with(['attendances' => fn ($query) => $query->where('tanggal', $date->toDateString())])
            ->orderBy('nama')
            ->orderBy('id')
            ->get();
    }

    /**
     * Doctors that can take over the patients of an absent doctor: scheduled
     * on the same date, not absent themselves.
     *
     * @return SupportCollection<int, Doctor>
     */
    public function replacementCandidates(CarbonImmutable $date, Doctor $absent): SupportCollection
    {
        return $this->doctorsScheduledOn($date)
            ->filter(fn (Doctor $doctor): bool => $doctor->id !== $absent->id)
            ->filter(fn (Doctor $doctor): bool => ! $this->isAbsent($doctor, $date))
            ->values();
    }
}
