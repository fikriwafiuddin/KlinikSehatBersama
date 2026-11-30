<?php

namespace App\Http\Controllers\Doctor;

use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\CallNextPatientRequest;
use App\Models\User;
use App\Services\ExaminationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function __construct(private readonly ExaminationService $examinations) {}

    /**
     * Today's queue of the logged-in doctor.
     */
    public function index(): Response
    {
        /** @var User $doctor */
        $doctor = request()->user();

        $visits = $this->examinations->todayQueue($doctor);

        return Inertia::render('doctor/queue/index', [
            'visits' => $visits,
            'counts' => [
                'menunggu' => $visits->where('status', VisitStatus::Registered)->count(),
                'diperiksa' => $visits->where('status', VisitStatus::InExamination)->count(),
                'selesai' => $visits->where('status', VisitStatus::Completed)->count(),
            ],
        ]);
    }

    /**
     * Call the next patient into the examination room.
     */
    public function call(CallNextPatientRequest $request): RedirectResponse
    {
        /** @var User $doctor */
        $doctor = $request->user();

        $visit = $this->examinations->callNext($doctor, $request->validated('id_kunjungan'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Memanggil {$visit->patient->nama} (antrean {$visit->no_antrean}).",
        ]);

        return to_route('doctor.visits.show', $visit);
    }
}
