<?php

namespace App\Services;

use App\Models\InsurancePolicy;
use App\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class PatientService
{
    /**
     * Paginate patients, optionally filtered by NIK or name.
     *
     * @return LengthAwarePaginator<int, Patient>
     */
    public function listPaginated(?string $search = null): LengthAwarePaginator
    {
        return Patient::query()
            ->when(
                $search !== null && $search !== '',
                fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%");
                }),
            )
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Create a new patient.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Patient
    {
        return Patient::create($data);
    }

    /**
     * Update an existing patient.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Patient $patient, array $data): Patient
    {
        $patient->update($data);

        return $patient;
    }

    /**
     * Delete a patient. Patients with visit history must be kept.
     */
    public function delete(Patient $patient): void
    {
        if ($patient->visits()->exists()) {
            throw ValidationException::withMessages([
                'pasien' => 'Data pasien tidak dapat dihapus karena sudah memiliki riwayat kunjungan.',
            ]);
        }

        $patient->delete();
    }

    /**
     * Add an insurance policy to a patient.
     *
     * @param  array<string, mixed>  $data
     */
    public function addPolicy(Patient $patient, array $data): InsurancePolicy
    {
        return $patient->policies()->create($data);
    }

    /**
     * Update an insurance policy.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePolicy(InsurancePolicy $policy, array $data): InsurancePolicy
    {
        $policy->update($data);

        return $policy;
    }

    /**
     * Delete an insurance policy. Policies with claim history must be kept.
     */
    public function deletePolicy(InsurancePolicy $policy): void
    {
        if ($policy->claims()->exists()) {
            throw ValidationException::withMessages([
                'polis' => 'Polis asuransi tidak dapat dihapus karena sudah digunakan dalam klaim.',
            ]);
        }

        $policy->delete();
    }
}
