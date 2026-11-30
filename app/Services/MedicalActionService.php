<?php

namespace App\Services;

use App\Models\MedicalAction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class MedicalActionService
{
    /**
     * Paginate medical actions, optionally filtered by code or name.
     *
     * @return LengthAwarePaginator<int, MedicalAction>
     */
    public function listPaginated(?string $search = null): LengthAwarePaginator
    {
        return MedicalAction::query()
            ->withCount('visitActions')
            ->when(
                $search !== null && $search !== '',
                fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('kode_tindakan', 'like', "%{$search}%")
                        ->orWhere('nama_tindakan', 'like', "%{$search}%");
                }),
            )
            ->orderBy('nama_tindakan')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Create a medical action.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): MedicalAction
    {
        return MedicalAction::create($data);
    }

    /**
     * Update a medical action.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(MedicalAction $action, array $data): MedicalAction
    {
        $action->update($data);

        return $action;
    }

    /**
     * Delete a medical action. Actions referenced by visits must be kept.
     */
    public function delete(MedicalAction $action): void
    {
        if ($action->visitActions()->exists()) {
            throw ValidationException::withMessages([
                'tindakan' => 'Tindakan tidak dapat dihapus karena sudah digunakan dalam kunjungan.',
            ]);
        }

        $action->delete();
    }
}
