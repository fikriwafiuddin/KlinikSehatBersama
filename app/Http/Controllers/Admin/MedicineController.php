<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteMedicineRequest;
use App\Http\Requests\Admin\FilterMedicinesRequest;
use App\Http\Requests\Admin\StoreMedicineRequest;
use App\Http\Requests\Admin\UpdateMedicineRequest;
use App\Models\Medicine;
use App\Services\MedicineService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MedicineController extends Controller
{
    public function __construct(private readonly MedicineService $medicines) {}

    /**
     * List medicines with an optional code/name search.
     */
    public function index(FilterMedicinesRequest $request): Response
    {
        return Inertia::render('admin/medicines/index', [
            'medicines' => $this->medicines->listPaginated($request->validated('q')),
            'filters' => ['q' => $request->validated('q') ?? ''],
        ]);
    }

    /**
     * Store a new medicine.
     */
    public function store(StoreMedicineRequest $request): RedirectResponse
    {
        $this->medicines->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data obat berhasil disimpan.']);

        return to_route('admin.medicines.index');
    }

    /**
     * Update a medicine.
     */
    public function update(UpdateMedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $this->medicines->update($medicine, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data obat berhasil diperbarui.']);

        return to_route('admin.medicines.index');
    }

    /**
     * Delete a medicine.
     */
    public function destroy(DeleteMedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $this->medicines->delete($medicine);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data obat berhasil dihapus.']);

        return to_route('admin.medicines.index');
    }
}
