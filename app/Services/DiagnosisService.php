<?php

namespace App\Services;

use App\Models\Diagnosis;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class DiagnosisService
{
    /**
     * Paginate diagnoses, optionally filtered by code or name.
     *
     * @return LengthAwarePaginator<int, Diagnosis>
     */
    public function listPaginated(?string $search = null): LengthAwarePaginator
    {
        return Diagnosis::query()
            ->withCount('visitDiagnoses')
            ->when(
                $search !== null && $search !== '',
                fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('kode_diagnosis', 'like', "%{$search}%")
                        ->orWhere('nama_diagnosis', 'like', "%{$search}%");
                }),
            )
            ->orderBy('nama_diagnosis')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Create a diagnosis.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Diagnosis
    {
        return Diagnosis::create($data);
    }

    /**
     * Update a diagnosis.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Diagnosis $diagnosis, array $data): Diagnosis
    {
        $diagnosis->update($data);

        return $diagnosis;
    }

    /**
     * Delete a diagnosis. Diagnoses referenced by visits must be kept.
     */
    public function delete(Diagnosis $diagnosis): void
    {
        if ($diagnosis->visitDiagnoses()->exists()) {
            throw ValidationException::withMessages([
                'diagnosis' => 'Diagnosis tidak dapat dihapus karena sudah digunakan dalam kunjungan.',
            ]);
        }

        $diagnosis->delete();
    }
}

