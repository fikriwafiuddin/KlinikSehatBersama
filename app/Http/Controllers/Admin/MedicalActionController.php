<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteMedicalActionRequest;
use App\Http\Requests\Admin\FilterMedicalActionsRequest;
use App\Http\Requests\Admin\StoreMedicalActionRequest;
use App\Http\Requests\Admin\UpdateMedicalActionRequest;
use App\Models\MedicalAction;
use App\Services\MedicalActionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MedicalActionController extends Controller
{
    public function __construct(private readonly MedicalActionService $actions) {}

    /**
     * List medical actions with an optional code/name search.
     */
    public function index(FilterMedicalActionsRequest $request): Response
    {
        return Inertia::render('admin/actions/index', [
            'actions' => $this->actions->listPaginated($request->validated('q')),
            'filters' => ['q' => $request->validated('q') ?? ''],
        ]);
    }

    /**
     * Store a new medical action.
     */
    public function store(StoreMedicalActionRequest $request): RedirectResponse
    {
        $this->actions->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data tindakan berhasil disimpan.']);

        return to_route('admin.actions.index');
    }

    /**
     * Update a medical action.
     */
    public function update(UpdateMedicalActionRequest $request, MedicalAction $action): RedirectResponse
    {
        $this->actions->update($action, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data tindakan berhasil diperbarui.']);

        return to_route('admin.actions.index');
    }

    /**
     * Delete a medical action.
     */
    public function destroy(DeleteMedicalActionRequest $request, MedicalAction $action): RedirectResponse
    {
        $this->actions->delete($action);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data tindakan berhasil dihapus.']);

        return to_route('admin.actions.index');
    }
}
