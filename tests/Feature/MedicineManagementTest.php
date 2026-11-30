<?php

use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists medicines for administrators', function () {
    Medicine::factory()->count(3)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.medicines.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/medicines/index')
            ->has('medicines.data', 3));
});

it('stores, updates and deletes a medicine', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.medicines.store'), [
            'kode_obat' => 'OB-001',
            'nama_obat' => 'Paracetamol 500 mg',
            'harga_obat' => 5000,
            'stok' => 100,
        ])
        ->assertRedirect(route('admin.medicines.index'));

    $medicine = Medicine::where('kode_obat', 'OB-001')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.medicines.update', $medicine), [
            'kode_obat' => 'OB-001',
            'nama_obat' => 'Paracetamol 500 mg (box)',
            'harga_obat' => 6000,
            'stok' => 50,
        ])
        ->assertRedirect(route('admin.medicines.index'));

    expect($medicine->refresh()->harga_obat)->toBe(6000);

    $this->actingAs($admin)
        ->delete(route('admin.medicines.destroy', $medicine))
        ->assertRedirect(route('admin.medicines.index'));

    expect(Medicine::find($medicine->id))->toBeNull();
});

it('validates medicine input with Indonesian messages and keeps codes unique', function () {
    Medicine::factory()->create(['kode_obat' => 'OB-999']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.medicines.store'), [
            'kode_obat' => 'OB-999',
            'nama_obat' => '',
            'harga_obat' => -1,
            'stok' => -1,
        ])
        ->assertSessionHasErrors([
            'kode_obat' => 'Kode obat sudah terdaftar.',
            'nama_obat' => 'Kolom nama obat harus diisi.',
            'harga_obat' => 'Harga obat tidak boleh negatif.',
            'stok' => 'Stok tidak boleh negatif.',
        ]);
});

it('keeps a medicine that is referenced by a prescription', function () {
    $medicine = Medicine::factory()->create();
    $prescription = Prescription::factory()->create();
    PrescriptionItem::factory()->create(['id_resep' => $prescription->id, 'id_obat' => $medicine->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.medicines.destroy', $medicine))
        ->assertSessionHasErrors(['obat' => 'Obat tidak dapat dihapus karena sudah digunakan dalam resep.']);

    expect($medicine->fresh())->not->toBeNull();
});

it('refuses medicine management for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.medicines.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);
