<?php

use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientTransfer;
use App\Models\PracticeSchedule;
use App\Models\User;
use App\Models\Visit;
use Inertia\Testing\AssertableInertia as Assert;

function scheduleDoctorOnDate(Doctor $doctor, ?int $day = null): void
{
    PracticeSchedule::factory()->forDay($day === null ? DayOfWeek::fromDate(today()) : DayOfWeek::from($day))->create(['id_dokter' => $doctor->id]);
}

it('marks a doctor absent and lists waiting patients with replacement candidates', function () {
    $absent = Doctor::factory()->create(['nama' => 'dr. Tidak Hadir']);
    scheduleDoctorOnDate($absent);
    $candidate = Doctor::factory()->create(['nama' => 'dr. Pengganti']);
    scheduleDoctorOnDate($candidate);
    $otherAbsent = Doctor::factory()->create(['nama' => 'dr. Absen Juga']);
    scheduleDoctorOnDate($otherAbsent);
    $notScheduled = Doctor::factory()->create(['nama' => 'dr. Tanpa Jadwal']);
    PracticeSchedule::factory()->forDay(DayOfWeek::fromDate(today()->addDay()))->create(['id_dokter' => $notScheduled->id]);

    $waiting = Patient::factory()->create(['nama' => 'Budi Santoso']);
    Visit::factory()->create(['id_pasien' => $waiting->id, 'id_dokter' => $absent->id, 'tanggal' => today(), 'no_antrean' => 1]);
    Visit::factory()->create(['id_dokter' => $absent->id, 'tanggal' => today(), 'no_antrean' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.doctors.attendance.update', $absent), [
            'tanggal' => today()->toDateString(),
            'status' => AttendanceStatus::Absent->value,
        ])
        ->assertRedirect(route('admin.attendance.index', ['tanggal' => today()->toDateString()]));

    expect($absent->attendances()->first()->status)->toBe(AttendanceStatus::Absent);

    // Doctors are listed by name: dr. Absen Juga, dr. Pengganti, dr. Tidak Hadir.
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.attendance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/attendance/index')
            ->has('doctors', 3)
            ->where('doctors.0.status', AttendanceStatus::Present->value)
            ->where('doctors.1.status', AttendanceStatus::Present->value)
            ->where('doctors.2.nama', 'dr. Tidak Hadir')
            ->where('doctors.2.status', AttendanceStatus::Absent->value)
            ->where('doctors.2.menunggu', 2)
            ->has('doctors.2.pasien_menunggu', 2)
            ->where('doctors.2.pasien_menunggu.0.nama', 'Budi Santoso')
            ->has('doctors.2.pengganti', 2)
            ->where('doctors.2.pengganti.1.id', $candidate->id));
});

it('validates attendance input with Indonesian messages', function () {
    $doctor = Doctor::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.doctors.attendance.update', $doctor), ['status' => 'mungkin'])
        ->assertSessionHasErrors([
            'tanggal' => 'Tanggal kehadiran harus diisi.',
            'status' => 'Status kehadiran tidak valid.',
        ]);
});

it('transfers waiting patients to the replacement doctor and records the transfer', function () {
    $absent = Doctor::factory()->create();
    scheduleDoctorOnDate($absent);
    $target = Doctor::factory()->create();
    scheduleDoctorOnDate($target);
    Visit::factory()->create(['id_dokter' => $target->id, 'tanggal' => today(), 'no_antrean' => 1]);

    $waiting = Visit::factory()->create(['id_dokter' => $absent->id, 'tanggal' => today(), 'no_antrean' => 1]);
    $waitingTwo = Visit::factory()->create(['id_dokter' => $absent->id, 'tanggal' => today(), 'no_antrean' => 2]);
    $inExamination = Visit::factory()->inExamination()->create(['id_dokter' => $absent->id, 'tanggal' => today(), 'no_antrean' => 3]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.transfers.store'), [
            'id_kunjungan' => [$waiting->id, $waitingTwo->id, $inExamination->id],
            'id_dokter_tujuan' => $target->id,
            'alasan' => 'Dokter tidak hadir.',
            'tanggal' => today()->toDateString(),
        ])
        ->assertRedirect(route('admin.attendance.index', ['tanggal' => today()->toDateString()]));

    expect($waiting->refresh()->id_dokter)->toBe($target->id)
        ->and($waiting->no_antrean)->toBe(2)
        ->and($waitingTwo->refresh()->no_antrean)->toBe(3)
        ->and($inExamination->refresh()->id_dokter)->toBe($absent->id)
        ->and(PatientTransfer::count())->toBe(2);

    $transfer = PatientTransfer::first();

    expect($transfer->id_kunjungan)->toBe($waiting->id)
        ->and($transfer->id_dokter_asal)->toBe($absent->id)
        ->and($transfer->id_dokter_tujuan)->toBe($target->id)
        ->and($transfer->alasan)->toBe('Dokter tidak hadir.');
});

it('rejects a transfer to the same doctor or to an absent replacement', function () {
    $doctor = Doctor::factory()->create();
    scheduleDoctorOnDate($doctor);
    $absentReplacement = Doctor::factory()->create();
    scheduleDoctorOnDate($absentReplacement);
    $absentReplacement->attendances()->create(['tanggal' => today(), 'status' => AttendanceStatus::Absent]);
    $visit = Visit::factory()->create(['id_dokter' => $doctor->id, 'tanggal' => today()]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.transfers.store'), [
            'id_kunjungan' => [$visit->id],
            'id_dokter_tujuan' => $doctor->id,
            'alasan' => 'Salah pilih.',
        ])
        ->assertSessionHasErrors(['id_dokter_tujuan' => 'Dokter tujuan harus berbeda dari dokter asal.']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.transfers.store'), [
            'id_kunjungan' => [$visit->id],
            'id_dokter_tujuan' => $absentReplacement->id,
            'alasan' => 'Pengganti juga absen.',
        ])
        ->assertSessionHasErrors(['id_dokter' => 'Dokter tidak hadir pada tanggal tersebut. Silakan pilih dokter lain.']);

    expect($visit->refresh()->id_dokter)->toBe($doctor->id)
        ->and(PatientTransfer::count())->toBe(0);
});

it('validates transfer input with Indonesian messages', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.transfers.store'), [])
        ->assertSessionHasErrors([
            'id_kunjungan' => 'Pilih minimal satu pasien untuk dipindahkan.',
            'id_dokter_tujuan' => 'Pilih dokter pengganti.',
            'alasan' => 'Alasan pemindahan harus diisi.',
        ]);
});

it('refuses the attendance page for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.attendance.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);
