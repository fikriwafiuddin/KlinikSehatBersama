<?php

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('lists staff accounts with doctors and roles for administrators', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data')
            ->has('doctors')
            ->has('roles', 3));
});

it('creates a staff account for each role', function (string $factoryState, UserRole $role) {
    $doctor = Doctor::factory()->create();
    $payload = [
        'name' => 'Nama Staf',
        'email' => "staff-{$role->value}@klinik.test",
        'password' => 'password123',
        'peran' => $role->value,
        'id_dokter' => $role === UserRole::Doctor ? $doctor->id : null,
    ];

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), $payload)
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionDoesntHaveErrors();

    $user = User::where('email', $payload['email'])->firstOrFail();

    expect($user->hasRole($role))->toBeTrue();

    if ($role === UserRole::Doctor) {
        expect($user->id_dokter)->toBe($doctor->id);
    } else {
        expect($user->id_dokter)->toBeNull();
    }
})->with([
    'admin' => ['admin', UserRole::Admin],
    'doctor' => ['doctor', UserRole::Doctor],
    'cashier' => ['cashier', UserRole::Cashier],
]);

it('requires a doctor record for doctor accounts and a unique email', function () {
    User::factory()->create(['email' => 'existing@klinik.test']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), [
            'name' => 'X',
            'email' => 'existing@klinik.test',
            'password' => 'password123',
            'peran' => UserRole::Doctor->value,
        ])
        ->assertSessionHasErrors([
            'email' => 'Email sudah terdaftar.',
            'id_dokter' => 'Akun dokter harus dihubungkan dengan data dokter.',
        ]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), [
            'name' => 'X',
            'email' => 'short@klinik.test',
            'password' => '123',
            'peran' => 'bukan-peran',
        ])
        ->assertSessionHasErrors([
            'password' => 'Kata sandi minimal 8 karakter.',
            'peran' => 'Peran pengguna tidak valid.',
        ]);
});

it('prevents linking one doctor record to two accounts', function () {
    $doctor = Doctor::factory()->create();
    User::factory()->doctor($doctor)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.users.store'), [
            'name' => 'Dokter Kedua',
            'email' => 'second@klinik.test',
            'password' => 'password123',
            'peran' => UserRole::Doctor->value,
            'id_dokter' => $doctor->id,
        ])
        ->assertSessionHasErrors(['id_dokter' => 'Dokter tersebut sudah terhubung dengan akun pengguna lain.']);
});

it('updates an account, keeps the password when blank, and clears the doctor link for other roles', function () {
    $doctor = Doctor::factory()->create();
    $user = User::factory()->doctor($doctor)->create();
    $originalHash = $user->password;

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.users.update', $user), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'password' => '',
            'peran' => UserRole::Cashier->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->peran)->toBe(UserRole::Cashier)
        ->and($user->id_dokter)->toBeNull()
        ->and(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->password)->toBe($originalHash);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'password-baru',
            'peran' => UserRole::Cashier->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(Hash::check('password-baru', $user->refresh()->password))->toBeTrue();
});

it('refuses user management for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.users.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);
