<?php

use App\Models\Bill;
use App\Models\InsuranceClaim;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Models\Visit;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

it('lists patients for administrators with an optional search', function () {
    Patient::factory()->create(['nama' => 'Budi Santoso', 'nik' => '3200000000000001']);
    Patient::factory()->create(['nama' => 'Siti Aminah', 'nik' => '3200000000000002']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/patients/index')
            ->has('patients.data', 2));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.patients.index', ['q' => '3200000000000002']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.nama', 'Siti Aminah'));
});

it('refuses the patient pages for non-administrators', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.patients.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);

it('stores a new patient', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.patients.store'), [
            'nik' => '3200000000000011',
            'nama' => 'Agus Wijaya',
            'tanggal_lahir' => '1990-05-01',
            'no_tlp' => '081234567890',
            'alamat' => 'Jl. Merdeka No. 1',
        ])
        ->assertRedirect(route('admin.patients.index'));

    expect(session(SessionKey::FLASH_DATA))->toEqual([
        'toast' => ['type' => 'success', 'message' => 'Data pasien berhasil disimpan.'],
    ])
        ->and(Patient::where('nik', '3200000000000011')->exists())->toBeTrue();
});

it('validates patient input with Indonesian messages', function () {
    Patient::factory()->create(['nik' => '3200000000000020']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.patients.store'), ['nik' => '3200000000000020'])
        ->assertSessionHasErrors([
            'nama' => 'Kolom nama harus diisi.',
            'tanggal_lahir' => 'Kolom tanggal lahir harus diisi.',
            'nik' => 'NIK sudah terdaftar.',
        ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.patients.store'), ['nik' => '123'])
        ->assertSessionHasErrors(['nik' => 'NIK harus terdiri dari 16 digit angka.']);
});

it('updates a patient and keeps the NIK unique', function () {
    $patient = Patient::factory()->create();
    $other = Patient::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.patients.update', $patient), [
            ...$patient->only('nik', 'tanggal_lahir', 'no_tlp', 'alamat'),
            'nama' => 'Nama Baru',
        ])
        ->assertRedirect(route('admin.patients.index'));

    expect($patient->refresh()->nama)->toBe('Nama Baru');

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.patients.update', $patient), [
            ...$patient->only('nama', 'tanggal_lahir'),
            'nik' => $other->nik,
        ])
        ->assertSessionHasErrors(['nik' => 'NIK sudah terdaftar.']);
});

it('deletes a patient without visits but keeps patients with history', function () {
    $patient = Patient::factory()->create();
    $withVisits = Patient::factory()->has(Visit::factory())->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.patients.destroy', $patient))
        ->assertRedirect(route('admin.patients.index'));

    expect(Patient::find($patient->id))->toBeNull();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.patients.destroy', $withVisits))
        ->assertSessionHasErrors(['pasien' => 'Data pasien tidak dapat dihapus karena sudah memiliki riwayat kunjungan.']);

    expect(Patient::find($withVisits->id))->not->toBeNull();
});

it('manages insurance policies of a patient', function () {
    $patient = Patient::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.patients.policies.store', $patient), [
            'no_polis' => 'POL-000123',
            'perusahaan' => 'Asuransi Sehat',
            'persen_tanggungan' => 80,
        ])
        ->assertRedirect(route('admin.patients.edit', $patient));

    $policy = $patient->policies()->first();
    expect($policy->persen_tanggungan)->toBe(80);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.policies.update', $policy), [
            'no_polis' => 'POL-000123',
            'perusahaan' => 'Asuransi Sehat',
            'persen_tanggungan' => 60,
        ])
        ->assertRedirect(route('admin.patients.edit', $patient));

    expect($policy->refresh()->persen_tanggungan)->toBe(60);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.patients.policies.store', $patient), [
            'no_polis' => 'POL-000123',
            'perusahaan' => 'Lain',
            'persen_tanggungan' => 120,
        ])
        ->assertSessionHasErrors([
            'no_polis' => 'Nomor polis sudah terdaftar.',
            'persen_tanggungan' => 'Persen tanggungan maksimal 100.',
        ]);
});

it('keeps an insurance policy that already has a claim', function () {
    $patient = Patient::factory()->create();
    $policy = $patient->policies()->create([
        'no_polis' => 'POL-000999',
        'perusahaan' => 'Asuransi Sehat',
        'persen_tanggungan' => 80,
    ]);
    $payment = Payment::factory()->create(['id_tagihan' => Bill::factory()->create()->id]);
    InsuranceClaim::factory()->create(['id_pembayaran' => $payment->id, 'id_polis' => $policy->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.policies.destroy', $policy))
        ->assertSessionHasErrors(['polis' => 'Polis asuransi tidak dapat dihapus karena sudah digunakan dalam klaim.']);

    expect($policy->fresh())->not->toBeNull();
});
