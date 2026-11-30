<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClinicSettingsRequest;
use App\Models\ClinicSetting;
use App\Services\ClinicSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClinicSettingController extends Controller
{
    public function __construct(private readonly ClinicSettingService $settings) {}

    /**
     * Show the clinic settings form.
     */
    public function index(): Response
    {
        return Inertia::render('admin/settings/index', [
            'biaya_pendaftaran' => $this->settings->registrationFee(),
        ]);
    }

    /**
     * Update the clinic settings.
     */
    public function update(UpdateClinicSettingsRequest $request): RedirectResponse
    {
        $fee = (string) $request->integer('biaya_pendaftaran');

        $this->settings->set(ClinicSetting::REGISTRATION_FEE, $fee);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan klinik berhasil disimpan.']);

        return to_route('admin.settings.index');
    }
}
