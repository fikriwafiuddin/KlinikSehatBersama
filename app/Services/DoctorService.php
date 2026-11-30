<?php

namespace App\Services;

use App\Enums\VisitStatus;
use App\Models\Doctor;
use App\Models\PracticeSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class DoctorService
{
    /**
     * Paginate doctors with their weekly schedules.
     *
     * @return LengthAwarePaginator<int, Doctor>
     */
    public function listPaginated(): LengthAwarePaginator
    {
        return Doctor::query()
            ->with('schedules')
            ->withCount('visits')
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Create a new doctor.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Doctor
    {
        return Doctor::create($data);
    }

    /**
     * Update an existing doctor.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Doctor $doctor, array $data): Doctor
    {
        $doctor->update($data);

        return $doctor;
    }

    /**
     * Delete a doctor. Doctors with visit history or a linked staff account
     * must be kept.
     */
    public function delete(Doctor $doctor): void
    {
        if ($doctor->visits()->exists()) {
            throw ValidationException::withMessages([
                'dokter' => 'Data dokter tidak dapat dihapus karena sudah memiliki riwayat kunjungan.',
            ]);
        }

        if ($doctor->users()->exists()) {
            throw ValidationException::withMessages([
                'dokter' => 'Data dokter tidak dapat dihapus karena masih terhubung dengan akun pengguna.',
            ]);
        }

        $doctor->delete();
    }

    /**
     * Add a weekly practice schedule to a doctor.
     *
     * @param  array<string, mixed>  $data
     */
    public function addSchedule(Doctor $doctor, array $data): PracticeSchedule
    {
        $this->ensureScheduleIsAvailable($doctor, (int) $data['hari'], $data['jam_mulai'], $data['jam_selesai']);

        return $doctor->schedules()->create($data);
    }

    /**
     * Update an existing practice schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSchedule(PracticeSchedule $schedule, array $data): PracticeSchedule
    {
        /** @var Doctor $doctor */
        $doctor = $schedule->doctor;

        $this->ensureScheduleIsAvailable($doctor, (int) $data['hari'], $data['jam_mulai'], $data['jam_selesai'], $schedule->id);

        $schedule->update($data);

        return $schedule;
    }

    /**
     * Delete a practice schedule. Schedules with registered visits on upcoming
     * matching weekdays must be kept so the queue stays valid.
     */
    public function deleteSchedule(PracticeSchedule $schedule): void
    {
        /** @var Doctor $doctor */
        $doctor = $schedule->doctor;

        $hasUpcomingVisits = $doctor->visits()
            ->where('status', VisitStatus::Registered->value)
            ->where('tanggal', '>=', today()->toDateString())
            ->pluck('tanggal')
            ->contains(fn (string $tanggal): bool => CarbonImmutable::parse($tanggal)->dayOfWeekIso === $schedule->hari->value);

        if ($hasUpcomingVisits) {
            throw ValidationException::withMessages([
                'jadwal' => 'Jadwal tidak dapat dihapus karena masih ada pasien terdaftar pada hari tersebut.',
            ]);
        }

        $schedule->delete();
    }

    /**
     * Ensure the doctor has no overlapping schedule on the same day and that
     * the time range is valid.
     */
    protected function ensureScheduleIsAvailable(Doctor $doctor, int $hari, string $jamMulai, string $jamSelesai, ?int $ignoreScheduleId = null): void
    {
        if (CarbonImmutable::createFromFormat('H:i', $jamSelesai)->lessThanOrEqualTo(CarbonImmutable::createFromFormat('H:i', $jamMulai))) {
            throw ValidationException::withMessages([
                'jam_selesai' => 'Jam selesai harus lebih besar dari jam mulai.',
            ]);
        }

        $exists = $doctor->schedules()
            ->where('hari', $hari)
            ->when($ignoreScheduleId !== null, fn ($query) => $query->whereKeyNot($ignoreScheduleId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'hari' => 'Dokter sudah memiliki jadwal pada hari tersebut.',
            ]);
        }
    }
}
