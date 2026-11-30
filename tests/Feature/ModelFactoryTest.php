<?php

use App\Enums\AttendanceStatus;
use App\Enums\BillItemType;
use App\Enums\BillStatus;
use App\Enums\ClaimStatus;
use App\Enums\DayOfWeek;
use App\Enums\PaymentStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\VisitStatus;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\DoctorAttendance;
use App\Models\InsuranceClaim;
use App\Models\InsurancePolicy;
use App\Models\MedicalAction;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientTransfer;
use App\Models\Payment;
use App\Models\PracticeSchedule;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;
use App\Models\VisitAction;
use App\Models\VisitDiagnosis;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('creates every clinic model through its factory with casts and relations intact', function () {
    $patient = Patient::factory()->create();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $patient->id]);
    $doctor = Doctor::factory()->create();
    $replacement = Doctor::factory()->create();
    $schedule = PracticeSchedule::factory()->forDay(DayOfWeek::Monday)->create(['id_dokter' => $doctor->id]);
    DoctorAttendance::factory()->absent()->create(['id_dokter' => $doctor->id, 'tanggal' => today()]);
    $visit = Visit::factory()->completed()->create(['id_pasien' => $patient->id, 'id_dokter' => $doctor->id, 'tanggal' => today()]);
    $transfer = PatientTransfer::factory()->create([
        'id_kunjungan' => $visit->id,
        'id_dokter_asal' => $doctor->id,
        'id_dokter_tujuan' => $replacement->id,
    ]);
    VisitDiagnosis::factory()->create(['id_kunjungan' => $visit->id]);
    $action = MedicalAction::factory()->create(['tarif' => 25000]);
    VisitAction::factory()->forAction($action, 2)->create(['id_kunjungan' => $visit->id]);
    $medicine = Medicine::factory()->outOfStock()->create(['harga_obat' => 15000]);
    $prescription = Prescription::factory()->create(['id_kunjungan' => $visit->id]);
    PrescriptionItem::factory()->create([
        'id_resep' => $prescription->id,
        'id_obat' => $medicine->id,
        'jumlah' => 3,
        'harga_obat' => $medicine->harga_obat,
        'stok_cukup' => false,
    ]);
    $bill = Bill::factory()->create(['id_kunjungan' => $visit->id, 'total_biaya' => 100000]);
    BillItem::factory()->forType(BillItemType::Medicine, 45000)->create(['id_tagihan' => $bill->id]);
    $payment = Payment::factory()->insurance(40000)->create(['id_tagihan' => $bill->id]);
    InsuranceClaim::factory()->create([
        'id_pembayaran' => $payment->id,
        'id_polis' => $policy->id,
        'jumlah_diajukan' => 40000,
    ]);
    $setting = ClinicSetting::factory()->create();

    $visit->refresh()->load(['diagnoses', 'actions', 'prescription.items', 'bill.items', 'bill.payments.claim', 'transfers', 'patient', 'doctor']);

    expect($visit->status)->toBe(VisitStatus::Completed)
        ->and($visit->patient->policies)->toHaveCount(1)
        ->and($visit->doctor->schedules)->toHaveCount(1)
        ->and($visit->doctor->attendances->first()->status)->toBe(AttendanceStatus::Absent)
        ->and($visit->diagnoses)->toHaveCount(1)
        ->and($visit->actions->first()->biaya)->toBe(50000)
        ->and($visit->prescription->status)->toBe(PrescriptionStatus::Unfulfilled)
        ->and($visit->prescription->items->first()->stok_cukup)->toBeFalse()
        ->and($visit->prescription->items->first()->medicine->id)->toBe($medicine->id)
        ->and($visit->bill->status)->toBe(BillStatus::Open)
        ->and($visit->bill->items->first()->jenis_biaya)->toBe(BillItemType::Medicine)
        ->and($visit->bill->items->first()->ditanggung_pasien)->toBe(45000)
        ->and($visit->bill->payments->first()->status)->toBe(PaymentStatus::WaitingClaim)
        ->and($visit->bill->payments->first()->claim->status)->toBe(ClaimStatus::Submitted)
        ->and($visit->transfers->first()->id)->toBe($transfer->id)
        ->and($visit->transfers->first()->toDoctor->id)->toBe($replacement->id)
        ->and($visit->latestTransfer->id)->toBe($transfer->id)
        ->and($schedule->hari)->toBe(DayOfWeek::Monday)
        ->and($schedule->hari->label())->toBe('Senin')
        ->and($schedule->jam_mulai->format('H:i'))->toBe('08:00')
        ->and($setting->nilai)->toBe('50000');
});

it('rejects a duplicate queue number for the same doctor and date', function () {
    $doctor = Doctor::factory()->create();

    Visit::factory()->create(['id_dokter' => $doctor->id, 'tanggal' => today(), 'no_antrean' => 1]);

    expect(fn () => Visit::factory()->create(['id_dokter' => $doctor->id, 'tanggal' => today(), 'no_antrean' => 1]))
        ->toThrow(QueryException::class);
});

it('rejects an invalid status value at the model and database level', function () {
    expect(fn () => Visit::factory()->make(['status' => 'unknown']))
        ->toThrow(ValueError::class);

    $patient = Patient::factory()->create();
    $doctor = Doctor::factory()->create();

    expect(fn () => DB::table('kunjungan')->insert([
        'id_pasien' => $patient->id,
        'id_dokter' => $doctor->id,
        'tanggal' => today()->toDateString(),
        'no_antrean' => 1,
        'status' => 'unknown',
    ]))->toThrow(QueryException::class);
});
