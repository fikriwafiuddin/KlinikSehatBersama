<?php

namespace App\Services;

use App\Enums\DayOfWeek;
use App\Enums\VisitStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientTransfer;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(private readonly DoctorAttendanceService $attendance) {}

    /**
     * Register a visit and assign the next queue number (BR-01 .. BR-05).
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): Visit
    {
        $date = CarbonImmutable::parse((string) $data['tanggal'])->startOfDay();
        /** @var Doctor $doctor */
        $doctor = Doctor::query()->findOrFail($data['id_dokter']);
        $patient = $this->resolvePatient($data);

        $this->ensureDoctorIsAvailable($doctor, $date);
        $this->ensureNoActiveDuplicate($patient, $doctor, $date);

        /** @var Visit $visit */
        $visit = DB::transaction(function () use ($patient, $doctor, $date, $data): Visit {
            Visit::query()
                ->where('id_dokter', $doctor->id)
                ->where('tanggal', $date->toDateString())
                ->lockForUpdate()
                ->get(['no_antrean']);

            return Visit::query()->create([
                'id_pasien' => $patient->id,
                'id_dokter' => $doctor->id,
                'tanggal' => $date->toDateString(),
                'no_antrean' => $this->nextQueueNumber($doctor, $date),
                'status' => VisitStatus::Registered,
                'keluhan' => $data['keluhan'] ?? null,
            ]);
        });

        return $visit;
    }

    /**
     * Cancel a registration. Only visits whose examination has not started
     * may be cancelled (BR-11).
     */
    public function cancel(Visit $visit, string $alasan): Visit
    {
        if ($visit->status !== VisitStatus::Registered) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Pembatalan ditolak karena pemeriksaan sudah dimulai atau kunjungan sudah selesai.',
            ]);
        }

        $visit->update([
            'status' => VisitStatus::Cancelled,
            'alasan_pembatalan' => $alasan,
        ]);

        return $visit;
    }

    /**
     * Move a waiting patient to another doctor (BR-08, BR-09).
     */
    public function transfer(Visit $visit, Doctor $target, string $alasan): PatientTransfer
    {
        if ($visit->status !== VisitStatus::Registered) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Hanya pasien yang masih terdaftar yang dapat dipindahkan.',
            ]);
        }

        $visit->load('doctor');

        /** @var Doctor $source */
        $source = $visit->doctor;

        if ($target->id === $source->id) {
            throw ValidationException::withMessages([
                'id_dokter_tujuan' => 'Dokter tujuan harus berbeda dari dokter asal.',
            ]);
        }

        $date = CarbonImmutable::parse($visit->tanggal);

        $this->ensureDoctorIsAvailable($target, $date);

        return DB::transaction(function () use ($visit, $source, $target, $alasan, $date): PatientTransfer {
            $queueNumber = $this->nextQueueNumber($target, $date);

            $visit->update([
                'id_dokter' => $target->id,
                'no_antrean' => $queueNumber,
            ]);

            return PatientTransfer::query()->create([
                'id_kunjungan' => $visit->id,
                'id_dokter_asal' => $source->id,
                'id_dokter_tujuan' => $target->id,
                'waktu' => now(),
                'alasan' => $alasan,
            ]);
        });
    }

    /**
     * Move several waiting visits to another doctor in one transaction.
     *
     * @param  array<int, int>  $visitIds
     */
    public function transferMany(array $visitIds, Doctor $target, string $alasan): int
    {
        return DB::transaction(function () use ($visitIds, $target, $alasan): int {
            $visits = Visit::query()
                ->whereIn('id', $visitIds)
                ->where('status', VisitStatus::Registered->value)
                ->get();

            $count = 0;

            foreach ($visits as $visit) {
                $this->transfer($visit, $target, $alasan);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Paginate visits for the admin list.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Visit>
     */
    public function listPaginated(array $filters): LengthAwarePaginator
    {
        $search = $filters['q'] ?? null;
        $status = $filters['status'] ?? null;
        $tanggal = $filters['tanggal'] ?? null;
        $idDokter = $filters['id_dokter'] ?? null;

        return Visit::query()
            ->with(['patient', 'doctor', 'latestTransfer'])
            ->when(
                $search !== null && $search !== '' && $search !== 0,
                fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                    $nested->whereHas('patient', fn (Builder $patient) => $patient
                        ->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%"))
                        ->orWhere('no_antrean', 'like', "%{$search}%");
                }),
            )
            ->when($status !== null && $status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($tanggal !== null && $tanggal !== '', fn (Builder $query) => $query->where('tanggal', $tanggal))
            ->when($idDokter !== null && $idDokter !== '' && $idDokter !== 0, fn (Builder $query) => $query->where('id_dokter', $idDokter))
            ->orderByDesc('tanggal')
            ->orderBy('id_dokter')
            ->orderBy('no_antrean')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Return the patient referenced by the registration, creating it from
     * the submitted data when it does not exist yet (BR-03).
     *
     * @param  array<string, mixed>  $data
     */
    protected function resolvePatient(array $data): Patient
    {
        if (! empty($data['id_pasien'])) {
            /** @var Patient $patient */
            $patient = Patient::query()->findOrFail($data['id_pasien']);

            return $patient;
        }

        /** @var array<string, mixed> $pasien */
        $pasien = $data['pasien'] ?? [];

        /** @var Patient $patient */
        $patient = Patient::query()->where('nik', $pasien['nik'] ?? null)->first()
            ?? Patient::create([
                'nik' => $pasien['nik'],
                'nama' => $pasien['nama'],
                'tanggal_lahir' => $pasien['tanggal_lahir'],
                'no_tlp' => $pasien['no_tlp'] ?? null,
                'alamat' => $pasien['alamat'] ?? null,
            ]);

        return $patient;
    }

    /**
     * The doctor must practise on that weekday and must not be marked absent.
     */
    protected function ensureDoctorIsAvailable(Doctor $doctor, CarbonImmutable $date): void
    {
        $scheduled = $doctor->schedules()
            ->where('hari', DayOfWeek::fromDate($date)->value)
            ->exists();

        if (! $scheduled) {
            throw ValidationException::withMessages([
                'id_dokter' => 'Dokter tidak memiliki jadwal praktik pada tanggal tersebut.',
            ]);
        }

        if ($this->attendance->isAbsent($doctor, $date)) {
            throw ValidationException::withMessages([
                'id_dokter' => 'Dokter tidak hadir pada tanggal tersebut. Silakan pilih dokter lain.',
            ]);
        }
    }

    /**
     * One active visit per patient, doctor, and date (BR-04 allows other dates/doctors).
     */
    protected function ensureNoActiveDuplicate(Patient $patient, Doctor $doctor, CarbonImmutable $date): void
    {
        $exists = Visit::query()
            ->where('id_pasien', $patient->id)
            ->where('id_dokter', $doctor->id)
            ->where('tanggal', $date->toDateString())
            ->whereIn('status', [VisitStatus::Registered->value, VisitStatus::InExamination->value])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'id_pasien' => 'Pasien sudah terdaftar pada dokter tersebut di tanggal yang sama.',
            ]);
        }
    }

    /**
     * Queue numbers are never reused: the next number is the highest number
     * ever issued for the doctor on that date plus one (BR-11).
     */
    protected function nextQueueNumber(Doctor $doctor, CarbonImmutable $date): int
    {
        return (int) Visit::query()
            ->where('id_dokter', $doctor->id)
            ->where('tanggal', $date->toDateString())
            ->max('no_antrean') + 1;
    }
}
