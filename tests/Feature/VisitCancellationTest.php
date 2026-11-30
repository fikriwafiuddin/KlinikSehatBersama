<?php

use App\Enums\VisitStatus;
use App\Models\User;
use App\Models\Visit;
use Inertia\Support\SessionKey;

it('cancels a registration whose examination has not started', function () {
    $visit = Visit::factory()->create(['tanggal' => today()]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.visits.destroy', $visit), ['alasan_pembatalan' => 'Pasien berhalangan hadir.'])
        ->assertRedirect(route('admin.visits.show', $visit));

    $visit->refresh();

    expect($visit->status)->toBe(VisitStatus::Cancelled)
        ->and($visit->alasan_pembatalan)->toBe('Pasien berhalangan hadir.')
        ->and(session(SessionKey::FLASH_DATA)['toast']['type'])->toBe('success');
});

it('rejects a cancellation once the examination has started', function (string $factoryState) {
    $visit = Visit::factory()->{$factoryState}()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.visits.destroy', $visit), ['alasan_pembatalan' => 'Pasien berhalangan hadir.'])
        ->assertSessionHasErrors(['kunjungan' => 'Pembatalan ditolak karena pemeriksaan sudah dimulai atau kunjungan sudah selesai.']);

    expect($visit->refresh()->status)->not->toBe(VisitStatus::Cancelled);
})->with(['inExamination', 'completed']);

it('requires a cancellation reason', function () {
    $visit = Visit::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.visits.destroy', $visit), [])
        ->assertSessionHasErrors(['alasan_pembatalan' => 'Alasan pembatalan harus diisi.']);

    expect($visit->refresh()->status)->toBe(VisitStatus::Registered);
});

it('refuses cancellation for other roles', function (string $factoryState) {
    $visit = Visit::factory()->create();

    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->delete(route('admin.visits.destroy', $visit), ['alasan_pembatalan' => 'x'])
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);
