<?php

use App\Models\MedicalAction;
use App\Models\User;
use App\Models\VisitAction;
use Inertia\Testing\AssertableInertia as Assert;

it('lists medical actions for administrators', function () {
    MedicalAction::factory()->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.actions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/actions/index')
            ->has('actions.data', 2));
});

it('stores, updates and deletes a medical action', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.actions.store'), [
            'kode_tindakan' => 'TD-001',
            'nama_tindakan' => 'Suntik',
            'tarif' => 20000,
        ])
        ->assertRedirect(route('admin.actions.index'));

    $action = MedicalAction::where('kode_tindakan', 'TD-001')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.actions.update', $action), [
            'kode_tindakan' => 'TD-001',
            'nama_tindakan' => 'Suntik Intramuskular',
            'tarif' => 25000,
        ])
        ->assertRedirect(route('admin.actions.index'));

    expect($action->refresh()->tarif)->toBe(25000);

    $this->actingAs($admin)
        ->delete(route('admin.actions.destroy', $action))
        ->assertRedirect(route('admin.actions.index'));

    expect(MedicalAction::find($action->id))->toBeNull();
});

it('validates medical action input with Indonesian messages', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.actions.store'), ['tarif' => 'abc'])
        ->assertSessionHasErrors([
            'kode_tindakan' => 'Kolom kode tindakan harus diisi.',
            'nama_tindakan' => 'Kolom nama tindakan harus diisi.',
            'tarif' => 'Tarif harus berupa angka.',
        ]);
});

it('keeps a medical action that is referenced by a visit', function () {
    $action = MedicalAction::factory()->create();
    VisitAction::factory()->forAction($action)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.actions.destroy', $action))
        ->assertSessionHasErrors(['tindakan' => 'Tindakan tidak dapat dihapus karena sudah digunakan dalam kunjungan.']);

    expect($action->fresh())->not->toBeNull();
});

it('refuses medical action management for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.actions.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);
