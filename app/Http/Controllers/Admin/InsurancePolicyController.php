<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteInsurancePolicyRequest;
use App\Http\Requests\Admin\StoreInsurancePolicyRequest;
use App\Http\Requests\Admin\UpdateInsurancePolicyRequest;
use App\Models\InsurancePolicy;
use App\Models\Patient;
use App\Services\PatientService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class InsurancePolicyController extends Controller
{
    public function __construct(private readonly PatientService $patients) {}

    /**
     * Add an insurance policy to a patient.
     */
    public function store(StoreInsurancePolicyRequest $request, Patient $patient): RedirectResponse
    {
        $this->patients->addPolicy($patient, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Polis asuransi berhasil ditambahkan.']);

        return to_route('admin.patients.edit', $patient);
    }

    /**
     * Update an insurance policy.
     */
    public function update(UpdateInsurancePolicyRequest $request, InsurancePolicy $policy): RedirectResponse
    {
        $patient = $policy->patient;

        $this->patients->updatePolicy($policy, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Polis asuransi berhasil diperbarui.']);

        return to_route('admin.patients.edit', $patient);
    }

    /**
     * Delete an insurance policy.
     */
    public function destroy(DeleteInsurancePolicyRequest $request, InsurancePolicy $policy): RedirectResponse
    {
        $patient = $policy->patient;

        $this->patients->deletePolicy($policy);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Polis asuransi berhasil dihapus.']);

        return to_route('admin.patients.edit', $patient);
    }
}
