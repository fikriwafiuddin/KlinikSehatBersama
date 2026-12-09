<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doctor\CompleteExaminationRequest;
use App\Http\Requests\Doctor\StorePrescriptionRequest;
use App\Http\Requests\Doctor\UpdateExaminationRequest;
use App\Http\Requests\Doctor\UpdatePrescriptionRequest;
use App\Models\Diagnosis;
use App\Models\MedicalAction;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use App\Services\ExaminationService;
use App\Services\PrescriptionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ExaminationController extends Controller
{
    public function __construct(
        private readonly ExaminationService $examinations,
        private readonly PrescriptionService $prescriptions,
    ) {}

    /**
     * Examination form of a visit, with its prescription and bill state.
     */
    public function show(Visit $visit): Response
    {
        $visit->load([
            'patient.policies',
            'diagnoses',
            'actions.medicalAction',
            'prescription.items.medicine',
            'bill.payments.claim',
        ]);

        return Inertia::render('doctor/visits/show', [
            'visit' => $visit,
            'diagnoses' => Diagnosis::query()->orderBy('nama_diagnosis')->orderBy('id')->get(['id', 'kode_diagnosis', 'nama_diagnosis']),
            'actions' => MedicalAction::query()->orderBy('nama_tindakan')->orderBy('id')->get(['id', 'kode_tindakan', 'nama_tindakan', 'tarif']),
            'medicines' => Medicine::query()->orderBy('nama_obat')->orderBy('id')->get(['id', 'kode_obat', 'nama_obat', 'harga_obat', 'stok']),
        ]);
    }

    /**
     * Save the examination and mark the visit as finished.
     */
    public function complete(CompleteExaminationRequest $request, Visit $visit): RedirectResponse
    {
        /** @var User $doctor */
        $doctor = $request->user();

        $this->examinations->complete($doctor, $visit, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pemeriksaan tersimpan. Kunjungan ditandai selesai diperiksa.']);

        return to_route('doctor.visits.show', $visit);
    }

    /**
     * Update the examination of a finished visit.
     */
    public function update(UpdateExaminationRequest $request, Visit $visit): RedirectResponse
    {
        /** @var User $doctor */
        $doctor = $request->user();

        $this->examinations->update($doctor, $visit, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hasil pemeriksaan diperbarui.']);

        return to_route('doctor.visits.show', $visit);
    }

    /**
     * Create the prescription of the visit.
     */
    public function storePrescription(StorePrescriptionRequest $request, Visit $visit): RedirectResponse
    {
        $prescription = $this->prescriptions->store($visit, $request->validated('items'));

        Inertia::flash('toast', $this->prescriptionFlash('Resep tersimpan dengan status belum ditebus.', 'Resep tersimpan', $prescription));

        return to_route('doctor.visits.show', $visit);
    }

    /**
     * Replace the medicines of the prescription.
     */
    public function updatePrescription(UpdatePrescriptionRequest $request, Prescription $prescription): RedirectResponse
    {
        $prescription = $this->prescriptions->update($prescription, $request->validated('items'));

        Inertia::flash('toast', $this->prescriptionFlash('Resep diperbarui.', 'Resep diperbarui', $prescription));

        return to_route('doctor.visits.show', $prescription->id_kunjungan);
    }

    /**
     * Build the toast for a saved prescription, warning about any medicine
     * whose stock was insufficient.
     *
     * @return array{type: string, message: string}
     */
    protected function prescriptionFlash(string $successMessage, string $warningPrefix, Prescription $prescription): array
    {
        $warnings = $this->prescriptions->stockWarnings($prescription);

        if ($warnings === []) {
            return ['type' => 'success', 'message' => $successMessage];
        }

        return [
            'type' => 'warning',
            'message' => $warningPrefix.', tetapi stok tidak cukup untuk: '.implode(', ', $warnings).'.',
        ];
    }
}
