<?php

use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\PracticeSchedule;
use App\Models\User;
use App\Models\Visit;
use Inertia\Testing\AssertableInertia as Assert;

it('stores a doctor and redirects to its edit page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.store'), [
            'nama' => 'dr. Siti Rahma',
            'spesialisasi' => 'Anak',
            'biaya_pemeriksaan' => 90000,
        ])
        ->assertRedirect(route('admin.doctors.edit', Doctor::firstWhere('nama', 'dr. Siti Rahma')));

    expect(Doctor::where('nama', 'dr. Siti Rahma')->value('biaya_pemeriksaan'))->toBe(90000);
});

it('stores a doctor together with a linked doctor user account', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.store'), [
            'nama' => 'dr. Budi Santoso',
            'spesialisasi' => 'Penyakit Dalam',
            'biaya_pemeriksaan' => 120000,
            'create_account' => true,
            'email' => 'budi@klinik.id',
            'password' => 'password123',
        ])
        ->assertRedirect(route('admin.doctors.edit', Doctor::firstWhere('nama', 'dr. Budi Santoso')));

    $doctor = Doctor::firstWhere('nama', 'dr. Budi Santoso');
    $user = User::firstWhere('email', 'budi@klinik.id');

    expect($doctor)->not->toBeNull()
        ->and($user)->not->toBeNull()
        ->and($user->name)->toBe('dr. Budi Santoso')
        ->and($user->peran)->toBe(UserRole::Doctor)
        ->and($user->id_dokter)->toBe($doctor->id);
});

it('validates doctor account fields when create_account is enabled', function () {
    User::factory()->create(['email' => 'existing@klinik.id']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.store'), [
            'nama' => 'dr. Ani',
            'biaya_pemeriksaan' => 75000,
            'create_account' => true,
            'email' => 'existing@klinik.id',
            'password' => 'short',
        ])
        ->assertSessionHasErrors([
            'email' => 'Email sudah terdaftar.',
            'password' => 'Kata sandi minimal 8 karakter.',
        ]);

    expect(Doctor::where('nama', 'dr. Ani')->exists())->toBeFalse();
});

it('validates doctor input with Indonesian messages', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.store'), ['biaya_pemeriksaan' => -5])
        ->assertSessionHasErrors([
            'nama' => 'Kolom nama dokter harus diisi.',
            'biaya_pemeriksaan' => 'Biaya pemeriksaan tidak boleh negatif.',
        ]);
});

it('shows the edit page with schedules and weekday options', function () {
    $doctor = Doctor::factory()
        ->has(PracticeSchedule::factory()->forDay(DayOfWeek::Monday), 'schedules')
        ->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.doctors.edit', $doctor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/doctors/edit')
            ->where('doctor.id', $doctor->id)
            ->has('doctor.schedules', 1)
            ->where('days.1', 'Senin'));
});

it('adds a weekly schedule and rejects duplicates and invalid time ranges', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.schedules.store', $doctor), [
            'hari' => '1',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ])
        ->assertRedirect(route('admin.doctors.edit', $doctor));

    expect($doctor->schedules()->count())->toBe(1)
        ->and($doctor->schedules()->first()->hari)->toBe(DayOfWeek::Monday);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.schedules.store', $doctor), [
            'hari' => 1,
            'jam_mulai' => '13:00',
            'jam_selesai' => '16:00',
        ])
        ->assertSessionHasErrors(['hari' => 'Dokter sudah memiliki jadwal pada hari tersebut.']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.schedules.store', $doctor), [
            'hari' => 2,
            'jam_mulai' => '12:00',
            'jam_selesai' => '08:00',
        ])
        ->assertSessionHasErrors(['jam_selesai' => 'Jam selesai harus lebih besar dari jam mulai.']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.doctors.schedules.store', $doctor), [
            'hari' => 2,
            'jam_mulai' => '25:00',
            'jam_selesai' => '08:00',
        ])
        ->assertSessionHasErrors(['jam_mulai' => 'Jam mulai harus dalam format JJ:MM (contoh 08:00).']);
});

it('updates a schedule without colliding with itself', function () {
    $doctor = Doctor::factory()->create();
    $schedule = $doctor->schedules()->create([
        'hari' => DayOfWeek::Monday->value,
        'jam_mulai' => '08:00',
        'jam_selesai' => '12:00',
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.schedules.update', $schedule), [
            'hari' => 1,
            'jam_mulai' => '09:00',
            'jam_selesai' => '13:00',
        ])
        ->assertRedirect(route('admin.doctors.edit', $doctor));

    expect($schedule->refresh()->jam_mulai->format('H:i'))->toBe('09:00');
});

it('keeps a schedule that still has registered visits on that weekday', function () {
    $doctor = Doctor::factory()->create();
    $schedule = $doctor->schedules()->create([
        'hari' => DayOfWeek::fromDate(today())->value,
        'jam_mulai' => '08:00',
        'jam_selesai' => '12:00',
    ]);
    Visit::factory()->create(['id_dokter' => $doctor->id, 'tanggal' => today()]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.schedules.destroy', $schedule))
        ->assertSessionHasErrors(['jadwal' => 'Jadwal tidak dapat dihapus karena masih ada pasien terdaftar pada hari tersebut.']);

    expect($schedule->fresh())->not->toBeNull();
});

it('deletes a schedule when no upcoming visits depend on it', function () {
    $doctor = Doctor::factory()->create();
    $otherDay = DayOfWeek::from(today()->dayOfWeekIso % 7 + 1);
    $schedule = $doctor->schedules()->create([
        'hari' => $otherDay->value,
        'jam_mulai' => '08:00',
        'jam_selesai' => '12:00',
    ]);
    Visit::factory()->create(['id_dokter' => $doctor->id, 'tanggal' => today()]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.schedules.destroy', $schedule))
        ->assertRedirect(route('admin.doctors.edit', $doctor));

    expect(PracticeSchedule::find($schedule->id))->toBeNull();
});

it('keeps doctors with visits or linked staff accounts', function () {
    $withVisits = Doctor::factory()->has(Visit::factory())->create();
    $withUser = Doctor::factory()->create();
    User::factory()->doctor($withUser)->create();
    $removable = Doctor::factory()->create();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete(route('admin.doctors.destroy', $withVisits))
        ->assertSessionHasErrors(['dokter' => 'Data dokter tidak dapat dihapus karena sudah memiliki riwayat kunjungan.']);

    $this->actingAs($admin)
        ->delete(route('admin.doctors.destroy', $withUser))
        ->assertSessionHasErrors(['dokter' => 'Data dokter tidak dapat dihapus karena masih terhubung dengan akun pengguna.']);

    $this->actingAs($admin)
        ->delete(route('admin.doctors.destroy', $removable))
        ->assertRedirect(route('admin.doctors.index'));

    expect(Doctor::find($removable->id))->toBeNull();
});

it('refuses doctor management for other roles', function (UserRole $role) {
    $this->actingAs(User::factory()->{$role->value === 'dokter' ? 'doctor' : 'cashier'}()->create())
        ->get(route('admin.doctors.index'))
        ->assertRedirect(route('dashboard'));
})->with([UserRole::Doctor, UserRole::Cashier]);
