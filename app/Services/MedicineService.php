<?php

namespace App\Services;

use App\Models\Medicine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class MedicineService
{
    /**
     * Paginate medicines, optionally filtered by code or name.
     *
     * @return LengthAwarePaginator<int, Medicine>
     */
    public function listPaginated(?string $search = null): LengthAwarePaginator
    {
        return Medicine::query()
            ->withCount('prescriptionItems')
            ->when(
                $search !== null && $search !== '',
                fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('kode_obat', 'like', "%{$search}%")
                        ->orWhere('nama_obat', 'like', "%{$search}%");
                }),
            )
            ->orderBy('nama_obat')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Create a medicine.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Medicine
    {
        return Medicine::create($data);
    }

    /**
     * Update a medicine.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Medicine $medicine, array $data): Medicine
    {
        $medicine->update($data);

        return $medicine;
    }

    /**
     * Delete a medicine. Medicines referenced by prescriptions must be kept.
     */
    public function delete(Medicine $medicine): void
    {
        if ($medicine->prescriptionItems()->exists()) {
            throw ValidationException::withMessages([
                'obat' => 'Obat tidak dapat dihapus karena sudah digunakan dalam resep.',
            ]);
        }

        $medicine->delete();
    }
}
