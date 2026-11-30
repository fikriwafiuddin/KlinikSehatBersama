<?php

use App\Enums\UserRole;
use App\Models\Bill;
use App\Models\Doctor;
use App\Models\InsuranceClaim;
use App\Models\Payment;
use App\Models\User;
use App\Models\Visit;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

it('grants access to role-protected routes for users with one of the allowed roles', function (string $factoryState) {
    Route::middleware(['web', 'auth', 'verified', 'role:admin,dokter,kasir'])
        ->get('/clinic-only', fn () => 'ok');

    $response = $this->actingAs(User::factory()->{$factoryState}()->create())->get('/clinic-only');

    $response->assertOk()->assertSee('ok');
})->with(['admin', 'doctor', 'cashier']);

it('redirects users without a role away from role-protected routes', function () {
    Route::middleware(['web', 'auth', 'verified', 'role:admin'])
        ->get('/admin-only', fn () => 'ok');

    $response = $this->actingAs(User::factory()->create())->get('/admin-only');

    $response->assertRedirect(route('dashboard'));
    expect(session(SessionKey::FLASH_DATA))->toEqual([
        'toast' => [
            'type' => 'error',
            'message' => 'Anda tidak memiliki akses ke halaman tersebut.',
        ],
    ]);
});

it('redirects users whose role is not allowed', function () {
    Route::middleware(['web', 'auth', 'verified', 'role:admin'])
        ->get('/admin-only', fn () => 'ok');

    $response = $this->actingAs(User::factory()->cashier()->create())->get('/admin-only');

    $response->assertRedirect(route('dashboard'));
});

it('shares the role of the authenticated user with the dashboard', function (string $factoryState, UserRole $role) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('peran', $role->value)
            ->where('auth.user.peran', $role->value));
})->with([
    'admin' => ['admin', UserRole::Admin],
    'doctor' => ['doctor', UserRole::Doctor],
    'cashier' => ['cashier', UserRole::Cashier],
]);

it('links a doctor staff account to its doctor record', function () {
    $doctor = Doctor::factory()->create();

    $user = User::factory()->doctor($doctor)->create();

    expect($user->hasRole(UserRole::Doctor))->toBeTrue()
        ->and($user->doctor->is($doctor))->toBeTrue()
        ->and($user->hasRole(UserRole::Admin))->toBeFalse();
});

it('shares role-specific counters with the dashboard', function () {
    $doctor = Doctor::factory()->create();
    $otherDoctor = Doctor::factory()->create();
    $doctorUser = User::factory()->doctor($doctor)->create();
    Visit::factory()->count(2)->sequence(fn ($sequence) => ['no_antrean' => $sequence->index + 1])->create(['id_dokter' => $doctor->id, 'tanggal' => today()]);
    Visit::factory()->completed()->create(['id_dokter' => $doctor->id, 'tanggal' => today(), 'no_antrean' => 3]);
    Visit::factory()->create(['id_dokter' => $otherDoctor->id, 'tanggal' => today()]);

    $this->actingAs($doctorUser)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.menunggu', 2)
            ->where('stats.selesai', 1));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.menunggu', 3)
            ->where('stats.selesai', 1)
            ->where('stats.pasien', 4));

    $finished = Visit::factory()->completed()->create();
    $bill = Bill::factory()->create(['id_kunjungan' => $finished->id]);
    InsuranceClaim::factory()->create([
        'id_pembayaran' => Payment::factory()->create(['id_tagihan' => $bill->id])->id,
    ]);

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.terbuka', 1)
            ->where('stats.menunggu_klaim', 1));
});
