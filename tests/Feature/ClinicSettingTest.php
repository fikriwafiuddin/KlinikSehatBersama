<?php

use App\Models\ClinicSetting;
use App\Models\User;
use App\Services\ClinicSettingService;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the registration fee on the settings page', function () {
    ClinicSetting::factory()->create(['nilai' => '75000']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings/index')
            ->where('biaya_pendaftaran', 75000));
});

it('defaults the registration fee to zero before it is configured', function () {
    expect(app(ClinicSettingService::class)->registrationFee())->toBe(0);
});

it('updates the registration fee', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), ['biaya_pendaftaran' => 60000])
        ->assertRedirect(route('admin.settings.index'));

    expect(ClinicSetting::where('kunci', ClinicSetting::REGISTRATION_FEE)->value('nilai'))->toBe('60000')
        ->and(app(ClinicSettingService::class)->registrationFee())->toBe(60000);
});

it('validates the registration fee with Indonesian messages', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), ['biaya_pendaftaran' => -1])
        ->assertSessionHasErrors(['biaya_pendaftaran' => 'Biaya pendaftaran tidak boleh negatif.']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), [])
        ->assertSessionHasErrors(['biaya_pendaftaran' => 'Kolom biaya pendaftaran harus diisi.']);
});

it('refuses the settings page for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.settings.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);
