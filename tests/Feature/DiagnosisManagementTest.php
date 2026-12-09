<?php

use App\Models\Diagnosis;
use App\Models\User;
use App\Models\VisitDiagnosis;
use Inertia\Testing\AssertableInertia as Assert;

it('lists diagnoses for administrators', function () {
    Diagnosis::factory()->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.diagnoses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/diagnoses/index')
            ->has('diagnoses.data', 2));
});

it('stores, updates and deletes a diagnosis', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.diagnoses.store'), [
            'kode_diagnosis' => 'J00',
            'nama_diagnosis' => 'Common cold',
        ])
        ->assertRedirect(route('admin.diagnoses.index'));

    $diagnosis = Diagnosis::where('kode_diagnosis', 'J00')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.diagnoses.update', $diagnosis), [
            'kode_diagnosis' => 'J00',
            'nama_diagnosis' => 'Common cold (influenza)',
        ])
        ->assertRedirect(route('admin.diagnoses.index'));

    expect($diagnosis->refresh()->nama_diagnosis)->toBe('Common cold (influenza)');

    $this->actingAs($admin)
        ->delete(route('admin.diagnoses.destroy', $diagnosis))
        ->assertRedirect(route('admin.diagnoses.index'));

    expect(Diagnosis::find($diagnosis->id))->toBeNull();
});

it('validates diagnosis input with Indonesian messages', function () {
    Diagnosis::factory()->create(['kode_diagnosis' => 'J00']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.diagnoses.store'), [])
        ->assertSessionHasErrors([
            'kode_diagnosis' => 'Kolom kode diagnosis harus diisi.',
            'nama_diagnosis' => 'Kolom nama diagnosis harus diisi.',
        ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.diagnoses.store'), [
            'kode_diagnosis' => 'J00',
            'nama_diagnosis' => 'Duplicate code',
        ])
        ->assertSessionHasErrors([
            'kode_diagnosis' => 'Kode diagnosis sudah terdaftar.',
        ]);
});

it('keeps a diagnosis that is referenced by a visit', function () {
    $diagnosis = Diagnosis::factory()->create();
    VisitDiagnosis::factory()->forDiagnosis($diagnosis)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.diagnoses.destroy', $diagnosis))
        ->assertSessionHasErrors(['diagnosis' => 'Diagnosis tidak dapat dihapus karena sudah digunakan dalam kunjungan.']);

    expect($diagnosis->fresh())->not->toBeNull();
});

it('refuses diagnosis management for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.diagnoses.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);

