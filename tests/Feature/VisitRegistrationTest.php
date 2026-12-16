<?php

use App\Enums\AttendanceStatus;
use App\Enums\DayOfWeek;
use App\Enums\VisitStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PracticeSchedule;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitDiagnosis;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

function createDoctorScheduledToday(): Doctor
{
    $doctor = Doctor::factory()->create();

    PracticeSchedule::factory()->forDay(DayOfWeek::fromDate(today()))->create(['id_dokter' => $doctor->id]);

    return $doctor;
}

it('registers an existing patient and issues queue number one', function () {
    $doctor = createDoctorScheduledToday();
    $patient = Patient::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'id_pasien' => $patient->id,
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
            'keluhan' => 'Demam dan batuk sejak kemarin.',
        ])
        ->assertRedirect();

    $visit = Visit::firstOrFail();

    expect($visit->id_pasien)->toBe($patient->id)
        ->and($visit->no_antrean)->toBe(1)
        ->and($visit->status)->toBe(VisitStatus::Registered)
        ->and($visit->keluhan)->toBe('Demam dan batuk sejak kemarin.')
        ->and($visit->tanggal->toDateString())->toBe(today()->toDateString())
        ->and(session(SessionKey::FLASH_DATA)['toast']['message'])->toBe("Pendaftaran berhasil. {$patient->nama} mendapat nomor antrean 1.");
});

it('creates the patient from the registration form when the NIK is new', function () {
    $doctor = createDoctorScheduledToday();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'pasien' => [
                'nik' => '3200000000000099',
                'nama' => 'Pasien Baru',
                'tanggal_lahir' => '1999-09-09',
                'no_tlp' => '081234567899',
                'alamat' => 'Jl. Baru',
            ],
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertRedirect();

    $patient = Patient::where('nik', '3200000000000099')->firstOrFail();

    expect(Visit::count())->toBe(1)
        ->and(Visit::first()->id_pasien)->toBe($patient->id);
});

it('registers an existing patient even when the form pre-fills the patient data', function () {
    $doctor = createDoctorScheduledToday();
    $patient = Patient::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'id_pasien' => $patient->id,
            'pasien' => [
                'nik' => $patient->nik,
                'nama' => $patient->nama,
                'tanggal_lahir' => $patient->tanggal_lahir->toDateString(),
                'no_tlp' => $patient->no_tlp,
                'alamat' => $patient->alamat,
            ],
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertRedirect();

    expect(Visit::count())->toBe(1)
        ->and(Visit::first()->id_pasien)->toBe($patient->id);
});

it('creates a new patient when id_pasien is explicitly null alongside the patient data', function () {
    $doctor = createDoctorScheduledToday();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'id_pasien' => null,
            'pasien' => [
                'nik' => '3200000000000099',
                'nama' => 'Pasien Baru',
                'tanggal_lahir' => '1999-09-09',
            ],
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertRedirect();

    $patient = Patient::where('nik', '3200000000000099')->firstOrFail();

    expect(Visit::count())->toBe(1)
        ->and(Visit::first()->id_pasien)->toBe($patient->id);
});

it('rejects a new-patient payload whose NIK is already registered', function () {
    $doctor = createDoctorScheduledToday();
    $patient = Patient::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'pasien' => [
                'nik' => $patient->nik,
                'nama' => 'Nama Lain',
                'tanggal_lahir' => '1990-01-01',
            ],
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertSessionHasErrors(['pasien.nik' => 'NIK sudah terdaftar. Gunakan data pasien yang sudah ada.']);
});

it('issues increasing queue numbers per doctor and date and never reuses them', function () {
    $doctor = createDoctorScheduledToday();
    $otherDoctor = createDoctorScheduledToday();
    $patientA = Patient::factory()->create();
    $patientB = Patient::factory()->create();

    $admin = User::factory()->admin()->create();

    $register = fn (int $idPasien, int $idDokter) => $this->actingAs($admin)->post(route('admin.visits.store'), [
        'id_pasien' => $idPasien,
        'tanggal' => today()->toDateString(),
        'id_dokter' => $idDokter,
    ]);

    $register($patientA->id, $doctor->id);
    $register($patientB->id, $doctor->id);
    $register($patientA->id, $otherDoctor->id);

    expect(Visit::where('id_dokter', $doctor->id)->orderBy('no_antrean')->pluck('no_antrean')->all())->toBe([1, 2])
        ->and(Visit::where('id_dokter', $otherDoctor->id)->value('no_antrean'))->toBe(1);

    // Cancelling releases the slot but the number is not issued again.
    $first = Visit::where('id_dokter', $doctor->id)->where('no_antrean', 1)->first();
    $this->actingAs($admin)->delete(route('admin.visits.destroy', $first), ['alasan_pembatalan' => 'Pasien berhalangan.']);
    $register($patientA->id, $doctor->id);

    expect(Visit::where('id_dokter', $doctor->id)->where('no_antrean', 3)->exists())->toBeTrue();
});

it('rejects a registration in the past or with missing fields', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'tanggal' => today()->subDay()->toDateString(),
        ])
        ->assertSessionHasErrors([
            'tanggal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',
            'pasien.nik' => 'Kolom NIK harus diisi.',
            'pasien.nama' => 'Kolom nama pasien harus diisi.',
            'pasien.tanggal_lahir' => 'Kolom tanggal lahir harus diisi.',
            'id_dokter' => 'Pilih dokter tujuan.',
        ]);
});

it('rejects a doctor who is not scheduled on that weekday', function () {
    $doctor = Doctor::factory()->create();
    $patient = Patient::factory()->create();
    $otherDay = DayOfWeek::fromDate(today()->addDay());

    PracticeSchedule::factory()->forDay($otherDay)->create(['id_dokter' => $doctor->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'id_pasien' => $patient->id,
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertSessionHasErrors(['id_dokter' => 'Dokter tidak memiliki jadwal praktik pada tanggal tersebut.']);
});

it('rejects a doctor who is marked absent on that date', function () {
    $doctor = createDoctorScheduledToday();
    $doctor->attendances()->create(['tanggal' => today(), 'status' => AttendanceStatus::Absent]);
    $patient = Patient::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'id_pasien' => $patient->id,
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertSessionHasErrors(['id_dokter' => 'Dokter tidak hadir pada tanggal tersebut. Silakan pilih dokter lain.']);
});

it('rejects a duplicate active registration for the same patient, doctor and date', function () {
    $doctor = createDoctorScheduledToday();
    $patient = Patient::factory()->create();

    Visit::factory()->create(['id_pasien' => $patient->id, 'id_dokter' => $doctor->id, 'tanggal' => today()]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.visits.store'), [
            'id_pasien' => $patient->id,
            'tanggal' => today()->toDateString(),
            'id_dokter' => $doctor->id,
        ])
        ->assertSessionHasErrors(['id_pasien' => 'Pasien sudah terdaftar pada dokter tersebut di tanggal yang sama.']);
});

it('shows the registration page with the patient found by NIK and available doctors', function () {
    $patient = Patient::factory()->create();
    $available = createDoctorScheduledToday();
    $absent = createDoctorScheduledToday();
    $absent->attendances()->create(['tanggal' => today(), 'status' => AttendanceStatus::Absent]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.visits.create', ['nik' => $patient->nik, 'tanggal' => today()->toDateString()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/visits/create')
            ->where('pasien.id', $patient->id)
            ->has('doctors', 1)
            ->where('doctors.0.id', $available->id));
});

it('lists registrations with filters and refuses other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('admin.visits.index'))
        ->assertRedirect(route('dashboard'));
})->with(['doctor', 'cashier']);

it('filters the registration list by status and search', function () {
    $patient = Patient::factory()->create(['nama' => 'Zakiyah']);
    $doctor = createDoctorScheduledToday();
    Visit::factory()->create(['id_pasien' => $patient->id, 'id_dokter' => $doctor->id, 'tanggal' => today()]);
    Visit::factory()->cancelled()->create(['id_dokter' => $doctor->id, 'tanggal' => today(), 'no_antrean' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.visits.index', ['status' => VisitStatus::Cancelled->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('visits.data', 1)
            ->where('visits.data.0.status', VisitStatus::Cancelled->value));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.visits.index', ['q' => $patient->nik]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('visits.data', 1)
            ->where('visits.data.0.patient.nama', 'Zakiyah'));
});

it('shows the visit detail page with its relations', function () {
    $visit = Visit::factory()->completed()->create();
    VisitDiagnosis::factory()->create(['id_kunjungan' => $visit->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.visits.show', $visit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/visits/show')
            ->where('visit.id', $visit->id)
            ->has('visit.diagnoses', 1)
            ->has('visit.patient')
            ->has('visit.doctor'));
});
