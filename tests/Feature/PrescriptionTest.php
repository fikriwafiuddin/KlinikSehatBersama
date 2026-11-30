<?php

use App\Enums\PrescriptionStatus;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use App\Services\BillingService;
use App\Services\PrescriptionService;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

function visitForDoctor(string $factoryState = 'completed'): array
{
    $doctor = Doctor::factory()->create();
    $user = User::factory()->doctor($doctor)->create();
    $visit = Visit::factory()->{$factoryState}()->create(['id_dokter' => $doctor->id, 'tanggal' => today()]);

    return [$user, $visit];
}

it('shows the examination page with actions and medicines', function () {
    [$user, $visit] = visitForDoctor();
    Medicine::factory()->count(2)->create();

    $this->actingAs($user)
        ->get(route('doctor.visits.show', $visit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('doctor/visits/show')
            ->where('visit.id', $visit->id)
            ->has('actions')
            ->has('medicines', 2));
});

it('saves a multi-medicine prescription with price snapshots and stock flags', function () {
    [$user, $visit] = visitForDoctor();
    $inStock = Medicine::factory()->create(['nama_obat' => 'Paracetamol', 'harga_obat' => 5000, 'stok' => 50]);
    $outOfStock = Medicine::factory()->outOfStock()->create(['nama_obat' => 'Vitamin C', 'harga_obat' => 3000]);

    $this->actingAs($user)
        ->post(route('doctor.visits.prescription.store', $visit), [
            'items' => [
                ['id_obat' => $inStock->id, 'jumlah' => 10, 'aturan_pakai' => '3x1 sehari'],
                ['id_obat' => $outOfStock->id, 'jumlah' => 2, 'aturan_pakai' => '1x1 sehari'],
            ],
        ])
        ->assertRedirect(route('doctor.visits.show', $visit));

    $prescription = Prescription::where('id_kunjungan', $visit->id)->firstOrFail();

    expect($prescription->status)->toBe(PrescriptionStatus::Unfulfilled)
        ->and($prescription->items)->toHaveCount(2)
        ->and($prescription->items->first()->harga_obat)->toBe(5000)
        ->and($prescription->items->first()->stok_cukup)->toBeTrue()
        ->and($prescription->items->last()->stok_cukup)->toBeFalse()
        ->and(session(SessionKey::FLASH_DATA)['toast']['type'])->toBe('warning')
        ->and(session(SessionKey::FLASH_DATA)['toast']['message'])->toContain('Vitamin C (stok 0, diminta 2)')
        ->and($inStock->refresh()->stok)->toBe(50);
});

it('refuses a second prescription and updates the existing one instead', function () {
    [$user, $visit] = visitForDoctor();
    $medicine = Medicine::factory()->create();
    $service = app(PrescriptionService::class);
    $prescription = $service->store($visit, [['id_obat' => $medicine->id, 'jumlah' => 1, 'aturan_pakai' => '2x1']]);

    $this->actingAs($user)
        ->post(route('doctor.visits.prescription.store', $visit), [
            'items' => [['id_obat' => $medicine->id, 'jumlah' => 1, 'aturan_pakai' => '2x1']],
        ])
        ->assertSessionHasErrors(['resep' => 'Kunjungan ini sudah memiliki resep. Ubah resep yang ada.']);

    $other = Medicine::factory()->create(['harga_obat' => 12000]);

    $this->actingAs($user)
        ->put(route('doctor.prescriptions.update', $prescription), [
            'items' => [
                ['id_obat' => $medicine->id, 'jumlah' => 3, 'aturan_pakai' => '3x1'],
                ['id_obat' => $other->id, 'jumlah' => 1, 'aturan_pakai' => '1x1'],
            ],
        ])
        ->assertRedirect(route('doctor.visits.show', $visit));

    expect($prescription->refresh()->items)->toHaveCount(2)
        ->and(PrescriptionItem::where('id_resep', $prescription->id)->where('id_obat', $medicine->id)->value('jumlah'))->toBe(3)
        ->and(Prescription::count())->toBe(1);
});

it('only allows prescriptions after the patient has been called', function (string $factoryState) {
    [$user, $visit] = visitForDoctor($factoryState);
    $medicine = Medicine::factory()->create();

    $this->actingAs($user)
        ->post(route('doctor.visits.prescription.store', $visit), [
            'items' => [['id_obat' => $medicine->id, 'jumlah' => 1, 'aturan_pakai' => '1x1']],
        ])
        ->assertSessionHasErrors(['resep' => 'Resep hanya dapat dibuat setelah pasien dipanggil.']);
})->with(['registered']);

it('validates prescription input with Indonesian messages', function () {
    [$user, $visit] = visitForDoctor();

    $this->actingAs($user)
        ->post(route('doctor.visits.prescription.store', $visit), ['items' => []])
        ->assertSessionHasErrors(['items' => 'Minimal satu obat harus diresepkan.']);

    $this->actingAs($user)
        ->post(route('doctor.visits.prescription.store', $visit), [
            'items' => [['id_obat' => 999, 'jumlah' => 0, 'aturan_pakai' => '']],
        ])
        ->assertSessionHasErrors([
            'items.0.id_obat' => 'Obat tidak ditemukan.',
            'items.0.jumlah' => 'Jumlah obat minimal 1.',
            'items.0.aturan_pakai' => 'Aturan pakai harus diisi.',
        ]);
});

it('adds the medicine cost to an existing open bill', function () {
    ClinicSetting::factory()->create();
    [$user, $visit] = visitForDoctor();
    $bill = app(BillingService::class)->generate($visit);
    $medicine = Medicine::factory()->create(['harga_obat' => 10000]);

    expect($bill->total_biaya)->toBe(50000 + 75000);

    $this->actingAs($user)
        ->post(route('doctor.visits.prescription.store', $visit), [
            'items' => [['id_obat' => $medicine->id, 'jumlah' => 2, 'aturan_pakai' => '2x1']],
        ])
        ->assertRedirect();

    expect($bill->refresh()->total_biaya)->toBe(50000 + 75000 + 20000)
        ->and($bill->items()->where('jenis_biaya', 'obat')->count())->toBe(1);
});
