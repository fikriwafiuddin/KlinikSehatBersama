<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DayOfWeek;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteDoctorRequest;
use App\Http\Requests\Admin\StoreDoctorRequest;
use App\Http\Requests\Admin\UpdateDoctorRequest;
use App\Models\Doctor;
use App\Services\DoctorService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    public function __construct(private readonly DoctorService $doctors) {}

    /**
     * List doctors with their weekly schedules.
     */
    public function index(): Response
    {
        return Inertia::render('admin/doctors/index', [
            'doctors' => $this->doctors->listPaginated(),
        ]);
    }

    /**
     * Show the create doctor form.
     */
    public function create(): Response
    {
        return Inertia::render('admin/doctors/create');
    }

    /**
     * Store a new doctor.
     */
    public function store(StoreDoctorRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $doctor = $this->doctors->create($validated);

        $message = ! empty($validated['email'])
            ? 'Data dokter dan akun login berhasil disimpan.'
            : 'Data dokter berhasil disimpan.';

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('admin.doctors.edit', $doctor);
    }

    /**
     * Show the edit doctor form with its schedules.
     */
    public function edit(Doctor $doctor): Response
    {
        return Inertia::render('admin/doctors/edit', [
            'doctor' => $doctor->load('schedules'),
            'days' => DayOfWeek::options(),
        ]);
    }

    /**
     * Update a doctor.
     */
    public function update(UpdateDoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->doctors->update($doctor, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data dokter berhasil diperbarui.']);

        return to_route('admin.doctors.edit', $doctor);
    }

    /**
     * Delete a doctor.
     */
    public function destroy(DeleteDoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->doctors->delete($doctor);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data dokter berhasil dihapus.']);

        return to_route('admin.doctors.index');
    }
}
