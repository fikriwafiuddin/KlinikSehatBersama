<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteDiagnosisRequest;
use App\Http\Requests\Admin\FilterDiagnosesRequest;
use App\Http\Requests\Admin\StoreDiagnosisRequest;
use App\Http\Requests\Admin\UpdateDiagnosisRequest;
use App\Models\Diagnosis;
use App\Services\DiagnosisService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DiagnosisController extends Controller
{
    public function __construct(private readonly DiagnosisService $diagnoses) {}

    /**
     * List diagnoses with an optional code/name search.
     */
    public function index(FilterDiagnosesRequest $request): Response
    {
        return Inertia::render('admin/diagnoses/index', [
            'diagnoses' => $this->diagnoses->listPaginated($request->validated('q')),
            'filters' => ['q' => $request->validated('q') ?? ''],
        ]);
    }

    /**
     * Store a new diagnosis.
     */
    public function store(StoreDiagnosisRequest $request): RedirectResponse
    {
        $this->diagnoses->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data diagnosis berhasil disimpan.']);

        return to_route('admin.diagnoses.index');
    }

    /**
     * Update a diagnosis.
     */
    public function update(UpdateDiagnosisRequest $request, Diagnosis $diagnosis): RedirectResponse
    {
        $this->diagnoses->update($diagnosis, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data diagnosis berhasil diperbarui.']);

        return to_route('admin.diagnoses.index');
    }

    /**
     * Delete a diagnosis.
     */
    public function destroy(DeleteDiagnosisRequest $request, Diagnosis $diagnosis): RedirectResponse
    {
        $this->diagnoses->delete($diagnosis);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data diagnosis berhasil dihapus.']);

        return to_route('admin.diagnoses.index');
    }
}

