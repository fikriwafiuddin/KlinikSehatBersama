<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelVisitRequest;
use App\Http\Requests\Admin\FilterVisitsRequest;
use App\Http\Requests\Admin\SearchPatientRequest;
use App\Http\Requests\Admin\StoreVisitRequest;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Visit;
use App\Services\DoctorAttendanceService;
use App\Services\RegistrationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrations,
        private readonly DoctorAttendanceService $attendance,
    ) {}

    /**
     * List registrations with filters.
     */
    public function index(FilterVisitsRequest $request): Response
    {
        $validated = $request->validated();

        $filters = [
            'q' => (string) ($validated['q'] ?? ''),
            'tanggal' => (string) ($validated['tanggal'] ?? ''),
            'status' => (string) ($validated['status'] ?? ''),
            'id_dokter' => (string) ($validated['id_dokter'] ?? ''),
        ];

        return Inertia::render('admin/visits/index', [
            'visits' => $this->registrations->listPaginated($filters),
            'filters' => $filters,
            'doctors' => Doctor::query()->orderBy('nama')->orderBy('id')->get(['id', 'nama']),
            'statuses' => array_map(fn (VisitStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], VisitStatus::cases()),
        ]);
    }

    /**
     * Registration form: look up the patient by NIK and offer the doctors
     * who practise on the chosen date.
     */
    public function create(SearchPatientRequest $request): Response
    {
        $nik = $request->validated('nik') ?? '';
        $date = CarbonImmutable::parse($request->validated('tanggal') ?? today()->toDateString());

        $patient = $nik !== ''
            ? Patient::query()->with('policies')->where('nik', $nik)->first()
            : null;

        $doctors = $this->attendance
            ->doctorsScheduledOn($date)
            ->filter(fn (Doctor $doctor): bool => ! $this->attendance->isAbsent($doctor, $date))
            ->map(fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'nama' => $doctor->nama,
                'spesialisasi' => $doctor->spesialisasi,
                'jam_mulai' => $doctor->schedules->first()?->jam_mulai?->format('H:i'),
                'jam_selesai' => $doctor->schedules->first()?->jam_selesai?->format('H:i'),
                'menunggu' => $doctor->visits_count,
            ])
            ->values();

        return Inertia::render('admin/visits/create', [
            'nik' => $nik,
            'tanggal' => $date->toDateString(),
            'pasien' => $patient,
            'doctors' => $doctors,
        ]);
    }

    /**
     * Store the registration and issue the queue number.
     */
    public function store(StoreVisitRequest $request): RedirectResponse
    {
        $visit = $this->registrations->register($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pendaftaran berhasil. {$visit->patient->nama} mendapat nomor antrean {$visit->no_antrean}.",
        ]);

        return to_route('admin.visits.show', $visit);
    }

    /**
     * Show a visit with its history.
     */
    public function show(Visit $visit): Response
    {
        $visit->load([
            'patient',
            'doctor',
            'transfers.fromDoctor',
            'transfers.toDoctor',
            'diagnoses',
            'actions.medicalAction',
            'prescription.items.medicine',
            'bill',
        ]);

        return Inertia::render('admin/visits/show', [
            'visit' => $visit,
        ]);
    }

    /**
     * Cancel a registration.
     */
    public function destroy(CancelVisitRequest $request, Visit $visit): RedirectResponse
    {
        $this->registrations->cancel($visit, $request->validated('alasan_pembatalan'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pendaftaran dibatalkan dan nomor antrean dilepas.']);

        return to_route('admin.visits.show', $visit);
    }
}
