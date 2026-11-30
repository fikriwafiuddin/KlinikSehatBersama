<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeletePatientRequest;
use App\Http\Requests\Admin\FilterPatientsRequest;
use App\Http\Requests\Admin\StorePatientRequest;
use App\Http\Requests\Admin\UpdatePatientRequest;
use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function __construct(private readonly PatientService $patients) {}

    /**
     * List patients with an optional NIK/name search.
     */
    public function index(FilterPatientsRequest $request): Response
    {
        return Inertia::render('admin/patients/index', [
            'patients' => $this->patients->listPaginated($request->validated('q')),
            'filters' => ['q' => $request->validated('q') ?? ''],
        ]);
    }

    /**
     * Show the create patient form.
     */
    public function create(): Response
    {
        return Inertia::render('admin/patients/create');
    }

    /**
     * Store a new patient.
     */
    public function store(StorePatientRequest $request): RedirectResponse
    {
        $this->patients->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pasien berhasil disimpan.']);

        return to_route('admin.patients.index');
    }

    /**
     * Show the edit patient form with its insurance policies.
     */
    public function edit(Patient $patient): Response
    {
        return Inertia::render('admin/patients/edit', [
            'patient' => $patient->load('policies'),
        ]);
    }

    /**
     * Update a patient.
     */
    public function update(UpdatePatientRequest $request, Patient $patient): RedirectResponse
    {
        $this->patients->update($patient, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pasien berhasil diperbarui.']);

        return to_route('admin.patients.index');
    }

    /**
     * Delete a patient.
     */
    public function destroy(DeletePatientRequest $request, Patient $patient): RedirectResponse
    {
        $this->patients->delete($patient);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pasien berhasil dihapus.']);

        return to_route('admin.patients.index');
    }
}
