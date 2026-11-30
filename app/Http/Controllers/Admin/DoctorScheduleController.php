<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteScheduleRequest;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Models\Doctor;
use App\Models\PracticeSchedule;
use App\Services\DoctorService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DoctorScheduleController extends Controller
{
    public function __construct(private readonly DoctorService $doctors) {}

    /**
     * Add a weekly schedule to a doctor.
     */
    public function store(StoreScheduleRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->doctors->addSchedule($doctor, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal praktik berhasil ditambahkan.']);

        return to_route('admin.doctors.edit', $doctor);
    }

    /**
     * Update a weekly schedule.
     */
    public function update(UpdateScheduleRequest $request, PracticeSchedule $schedule): RedirectResponse
    {
        $doctor = $schedule->doctor;

        $this->doctors->updateSchedule($schedule, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal praktik berhasil diperbarui.']);

        return to_route('admin.doctors.edit', $doctor);
    }

    /**
     * Delete a weekly schedule.
     */
    public function destroy(DeleteScheduleRequest $request, PracticeSchedule $schedule): RedirectResponse
    {
        $doctor = $schedule->doctor;

        $this->doctors->deleteSchedule($schedule);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal praktik berhasil dihapus.']);

        return to_route('admin.doctors.edit', $doctor);
    }
}
