<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttendanceIndexRequest;
use App\Http\Requests\Admin\UpdateAttendanceRequest;
use App\Models\Doctor;
use App\Models\Visit;
use App\Services\DoctorAttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DoctorAttendanceController extends Controller
{
    public function __construct(private readonly DoctorAttendanceService $attendance) {}

    /**
     * Doctors scheduled on the date with their attendance, waiting patients,
     * and replacement candidates for those who are absent.
     */
    public function index(AttendanceIndexRequest $request): Response
    {
        $date = CarbonImmutable::parse($request->validated('tanggal') ?? today()->toDateString());

        $doctors = $this->attendance->doctorsScheduledOn($date)
            ->map(function (Doctor $doctor) use ($date): array {
                $status = $this->attendance->statusFor($doctor, $date);
                $absent = $status === AttendanceStatus::Absent;
                $schedule = $doctor->schedules->first();

                return [
                    'id' => $doctor->id,
                    'nama' => $doctor->nama,
                    'spesialisasi' => $doctor->spesialisasi,
                    'jam_mulai' => $schedule?->jam_mulai?->format('H:i'),
                    'jam_selesai' => $schedule?->jam_selesai?->format('H:i'),
                    'status' => $status->value,
                    'menunggu' => $doctor->visits_count,
                    'pasien_menunggu' => $absent
                        ? Visit::query()
                            ->where('id_dokter', $doctor->id)
                            ->where('tanggal', $date->toDateString())
                            ->where('status', VisitStatus::Registered->value)
                            ->with('patient:id,nama,nik')
                            ->orderBy('no_antrean')
                            ->get(['id', 'no_antrean', 'id_pasien'])
                            ->map(fn (Visit $visit): array => [
                                'id' => $visit->id,
                                'no_antrean' => $visit->no_antrean,
                                'nama' => $visit->patient->nama,
                            ])
                            ->values()
                        : collect(),
                    'pengganti' => $absent
                        ? $this->attendance->replacementCandidates($date, $doctor)
                            ->map(fn (Doctor $candidate): array => [
                                'id' => $candidate->id,
                                'nama' => $candidate->nama,
                                'spesialisasi' => $candidate->spesialisasi,
                            ])
                            ->values()
                        : collect(),
                ];
            })
            ->values();

        return Inertia::render('admin/attendance/index', [
            'tanggal' => $date->toDateString(),
            'doctors' => $doctors,
        ]);
    }

    /**
     * Update the attendance status of a doctor on a date.
     */
    public function update(UpdateAttendanceRequest $request, Doctor $doctor): RedirectResponse
    {
        $date = CarbonImmutable::parse($request->validated('tanggal'));
        $status = AttendanceStatus::from($request->validated('status'));

        $this->attendance->mark($doctor, $date, $status);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Kehadiran {$doctor->nama} pada {$date->translatedFormat('d F Y')} diperbarui menjadi {$status->label()}.",
        ]);

        return to_route('admin.attendance.index', ['tanggal' => $date->toDateString()]);
    }
}
