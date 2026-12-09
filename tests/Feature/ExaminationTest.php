<?php

use App\Enums\BillStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\VisitStatus;
use App\Models\Bill;
use App\Models\ClinicSetting;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\MedicalAction;
use App\Models\Payment;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitAction;
use App\Models\VisitDiagnosis;
use App\Services\BillingService;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

function doctorWithVisit(string $factoryState = 'registered'): array
{
    $doctor = Doctor::factory()->create(['biaya_pemeriksaan' => 75000]);
    $user = User::factory()->doctor($doctor)->create();
    $visit = Visit::factory()->{$factoryState}()->create(['id_dokter' => $doctor->id, 'tanggal' => today(), 'no_antrean' => 1]);

    return [$user, $visit];
}

function examinationPayload(array $overrides = []): array
{
    $diagnoses = Diagnosis::factory()->count(2)->create();

    return [
        'keluhan' => 'Demam sejak semalam.',
        'hasil_pemeriksaan' => 'Suhu 38,5°C.',
        'catatan_tambahan' => 'Istirahat cukup.',
        'diagnoses' => $diagnoses->map(fn (Diagnosis $diagnosis): array => [
            'id_diagnosis' => $diagnosis->id,
        ])->all(),
        'tindakan' => [],
        ...$overrides,
    ];
}

it('shows the doctor the queue of today with counts', function () {
    [$user, $visit] = doctorWithVisit();
    Visit::factory()->completed()->create(['id_dokter' => $user->id_dokter, 'tanggal' => today(), 'no_antrean' => 2]);

    $this->actingAs($user)
        ->get(route('doctor.queue.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('doctor/queue/index')
            ->has('visits', 2)
            ->where('counts.menunggu', 1)
            ->where('counts.selesai', 1)
            ->where('visits.0.patient.id', $visit->id_pasien));
});

it('refuses the doctor pages for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('doctor.queue.index'))
        ->assertRedirect(route('dashboard'));
})->with(['admin', 'cashier']);

it('calls the next patient by queue number', function () {
    [$user] = doctorWithVisit();
    Visit::factory()->create(['id_dokter' => $user->id_dokter, 'tanggal' => today(), 'no_antrean' => 2]);
    Visit::factory()->cancelled()->create(['id_dokter' => $user->id_dokter, 'tanggal' => today(), 'no_antrean' => 3]);

    $first = Visit::where('no_antrean', 1)->first();

    $this->actingAs($user)
        ->post(route('doctor.queue.call'))
        ->assertRedirect(route('doctor.visits.show', $first));

    expect($first->refresh()->status)->toBe(VisitStatus::InExamination)
        ->and(Visit::where('no_antrean', 2)->value('status'))->toBe(VisitStatus::Registered)
        ->and(session(SessionKey::FLASH_DATA)['toast']['message'])->toBe("Memanggil {$first->patient->nama} (antrean 1).");
});

it('calls a specific patient but only from the own queue', function () {
    [$user] = doctorWithVisit();
    $otherDoctor = Doctor::factory()->create();
    $foreign = Visit::factory()->create(['id_dokter' => $otherDoctor->id, 'tanggal' => today()]);

    $this->actingAs($user)
        ->post(route('doctor.queue.call'), ['id_kunjungan' => $foreign->id])
        ->assertSessionHasErrors(['kunjungan' => 'Kunjungan tidak ditemukan pada antrean Anda hari ini.']);

    $this->actingAs($user)
        ->post(route('doctor.queue.call'), ['id_kunjungan' => 'abc'])
        ->assertSessionHasErrors(['id_kunjungan' => 'Data kunjungan tidak valid.']);
});

it('tells the doctor when the queue is empty', function () {
    $doctor = Doctor::factory()->create();
    $user = User::factory()->doctor($doctor)->create();

    $this->actingAs($user)
        ->post(route('doctor.queue.call'))
        ->assertSessionHasErrors(['kunjungan' => 'Tidak ada pasien dalam antrean hari ini.']);
});

it('completes the examination with diagnoses and actions', function () {
    [$user, $visit] = doctorWithVisit('inExamination');
    $action = MedicalAction::factory()->create(['tarif' => 25000]);

    $this->actingAs($user)
        ->post(route('doctor.visits.complete', $visit), examinationPayload([
            'tindakan' => [['id_tindakan' => $action->id, 'jumlah' => 2]],
        ]))
        ->assertRedirect(route('doctor.visits.show', $visit));

    $visit->refresh()->load(['diagnoses', 'actions']);

    expect($visit->status)->toBe(VisitStatus::Completed)
        ->and($visit->keluhan)->toBe('Demam sejak semalam.')
        ->and($visit->diagnoses)->toHaveCount(2)
        ->and($visit->actions)->toHaveCount(1)
        ->and($visit->actions->first()->biaya)->toBe(50000);
});

it('requires the patient to be called before completing', function () {
    [$user, $visit] = doctorWithVisit('registered');

    $this->actingAs($user)
        ->post(route('doctor.visits.complete', $visit), examinationPayload())
        ->assertSessionHasErrors(['kunjungan' => 'Panggil pasien terlebih dahulu sebelum mencatat hasil pemeriksaan.']);

    expect($visit->refresh()->status)->toBe(VisitStatus::Registered);
});

it('validates examination input with Indonesian messages', function () {
    [$user, $visit] = doctorWithVisit('inExamination');

    $this->actingAs($user)
        ->post(route('doctor.visits.complete', $visit), [
            'diagnoses' => [['id_diagnosis' => 999]],
            'tindakan' => [['id_tindakan' => 999, 'jumlah' => 0]],
        ])
        ->assertSessionHasErrors([
            'keluhan' => 'Keluhan pasien harus diisi.',
            'hasil_pemeriksaan' => 'Hasil pemeriksaan harus diisi.',
            'diagnoses.0.id_diagnosis' => 'Diagnosis tidak ditemukan.',
            'tindakan.0.id_tindakan' => 'Tindakan tidak ditemukan.',
            'tindakan.0.jumlah' => 'Jumlah tindakan minimal 1.',
        ]);

    $this->actingAs($user)
        ->post(route('doctor.visits.complete', $visit), examinationPayload(['diagnoses' => []]))
        ->assertSessionHasErrors(['diagnoses' => 'Minimal satu diagnosis harus dicatat.']);
});

it('does not let another doctor complete the visit', function () {
    [, $visit] = doctorWithVisit('inExamination');
    $other = User::factory()->doctor()->create();

    $this->actingAs($other)
        ->post(route('doctor.visits.complete', $visit), examinationPayload())
        ->assertForbidden();
});

it('lets the doctor edit the examination while nothing is paid', function () {
    [$user, $visit] = doctorWithVisit('completed');
    VisitDiagnosis::factory()->create(['id_kunjungan' => $visit->id]);

    $this->actingAs($user)
        ->put(route('doctor.visits.update', $visit), examinationPayload(['keluhan' => 'Keluhan diperbarui.']))
        ->assertRedirect(route('doctor.visits.show', $visit));

    expect($visit->refresh()->keluhan)->toBe('Keluhan diperbarui.')
        ->and($visit->diagnoses()->count())->toBe(2);
});

it('blocks editing once the bill is closed and blocks cost changes once paid', function () {
    [$user, $visit] = doctorWithVisit('completed');
    $action = MedicalAction::factory()->create();
    VisitAction::factory()->forAction($action)->create(['id_kunjungan' => $visit->id]);
    $bill = app(BillingService::class)->generate($visit->refresh());

    $bill->update(['status' => BillStatus::Closed]);

    $this->actingAs($user)
        ->put(route('doctor.visits.update', $visit), examinationPayload())
        ->assertSessionHasErrors(['kunjungan' => 'Transaksi sudah ditutup. Hasil pemeriksaan tidak dapat diubah.']);

    $bill->update(['status' => BillStatus::Open]);
    Payment::factory()->create(['id_tagihan' => $bill->id, 'metode' => PaymentMethod::Cash, 'status' => PaymentStatus::Paid, 'jumlah' => 1000]);

    $this->actingAs($user)
        ->put(route('doctor.visits.update', $visit), examinationPayload(['tindakan' => [['id_tindakan' => $action->id, 'jumlah' => 5]]]))
        ->assertSessionHasErrors(['tindakan' => 'Tindakan tidak dapat diubah karena pembayaran sudah dicatat.']);

    $this->actingAs($user)
        ->put(route('doctor.visits.update', $visit), examinationPayload(['tindakan' => [['id_tindakan' => $action->id, 'jumlah' => 1]]]))
        ->assertRedirect(route('doctor.visits.show', $visit));

    expect($visit->refresh()->keluhan)->toBe('Demam sejak semalam.');
});

it('regenerates an open unpaid bill when actions change', function () {
    ClinicSetting::factory()->create();
    [$user, $visit] = doctorWithVisit('completed');
    $action = MedicalAction::factory()->create(['tarif' => 20000]);
    VisitAction::factory()->forAction($action)->create(['id_kunjungan' => $visit->id]);
    $bill = app(BillingService::class)->generate($visit->refresh());

    expect($bill->total_biaya)->toBe(50000 + 75000 + 20000);

    $this->actingAs($user)
        ->put(route('doctor.visits.update', $visit), examinationPayload(['tindakan' => [['id_tindakan' => $action->id, 'jumlah' => 3]]]))
        ->assertRedirect();

    expect($bill->refresh()->total_biaya)->toBe(50000 + 75000 + 60000)
        ->and(Bill::count())->toBe(1);
});
