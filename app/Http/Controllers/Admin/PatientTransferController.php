<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransferVisitsRequest;
use App\Models\Doctor;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PatientTransferController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    /**
     * Move the selected waiting patients to the replacement doctor.
     */
    public function store(TransferVisitsRequest $request): RedirectResponse
    {
        /** @var Doctor $target */
        $target = Doctor::query()->findOrFail($request->validated('id_dokter_tujuan'));

        $count = $this->registrations->transferMany(
            $request->validated('id_kunjungan'),
            $target,
            $request->validated('alasan'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$count} pasien berhasil dipindahkan ke {$target->nama}.",
        ]);

        return to_route('admin.attendance.index', ['tanggal' => $request->validated('tanggal') ?? today()->toDateString()]);
    }
}
