<?php

use App\Enums\BillItemType;
use App\Enums\BillStatus;
use App\Enums\ClaimStatus;
use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\InsurancePolicy;
use App\Models\MedicalAction;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitAction;
use App\Services\BillingService;
use App\Services\PaymentService;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Finished visit worth Rp195.000, self-contained so this file can run
 * without BillingTest (where the shared billableVisit() helper lives).
 */
function receiptVisit(): Visit
{
    ClinicSetting::firstOrCreate(['kunci' => ClinicSetting::REGISTRATION_FEE], ['nilai' => '50000']);
    $doctor = Doctor::factory()->create(['biaya_pemeriksaan' => 75000]);
    $patient = Patient::factory()->create();
    $visit = Visit::factory()->completed()->create(['id_dokter' => $doctor->id, 'id_pasien' => $patient->id, 'tanggal' => today()]);
    $action = MedicalAction::factory()->create(['tarif' => 20000, 'nama_tindakan' => 'Suntik']);
    VisitAction::factory()->forAction($action, 2)->create(['id_kunjungan' => $visit->id]);
    $medicine = Medicine::factory()->create(['harga_obat' => 10000, 'nama_obat' => 'Paracetamol']);
    $prescription = Prescription::factory()->create(['id_kunjungan' => $visit->id]);
    PrescriptionItem::factory()->create(['id_resep' => $prescription->id, 'id_obat' => $medicine->id, 'jumlah' => 3, 'harga_obat' => 10000, 'aturan_pakai' => '3x1 sesudah makan']);

    return $visit;
}

/**
 * Closed bill paid in cash: generate, pay Rp195.000, close.
 */
function closedBill(): Bill
{
    $visit = receiptVisit();
    $bill = app(BillingService::class)->generate($visit);
    app(PaymentService::class)->payCash($bill, 195000);

    return app(PaymentService::class)->close($bill->refresh(), 'Lunas tunai.');
}

it('shows the printable receipt of a closed bill', function () {
    $bill = closedBill();

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('cashier.bills.receipt', $bill))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cashier/bills/receipt')
            ->where('bill.id', $bill->id)
            ->where('bill.status', BillStatus::Closed->value)
            ->where('receiptNumber', sprintf('STR-%05d', $bill->id))
            ->where('clinic.name', config('app.name'))
            ->where('summary.total_biaya', 195000)
            ->where('summary.ditanggung_pasien', 0)
            ->has('bill.payments', 1)
            ->where('bill.payments.0.metode', PaymentMethod::Cash->value)
            ->where('bill.payments.0.jumlah', 195000));
});

it('shows the printable usage record with quantities and unit prices', function () {
    $bill = closedBill();

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('cashier.bills.usage', $bill))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cashier/bills/usage')
            ->where('receiptNumber', sprintf('STR-%05d', $bill->id))
            ->has('usageLines', 4)
            ->where('usageLines.2.jenis', BillItemType::Action->value)
            ->where('usageLines.2.jumlah', 2)
            ->where('usageLines.2.harga_satuan', 20000)
            ->where('usageLines.3.jenis', BillItemType::Medicine->value)
            ->where('usageLines.3.jumlah', 3)
            ->where('usageLines.3.harga_satuan', 10000)
            ->where('usageLines.3.aturan_pakai', '3x1 sesudah makan'));
});

it('renders both payment methods on the receipt of an insurance bill', function () {
    $visit = receiptVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);
    $payment = app(PaymentService::class)->submitInsurance($bill, $policy);

    $this->patch(route('insurance.claims.update', $payment->claim), [
        'status' => ClaimStatus::Approved->value,
        'jumlah_disetujui' => 156000,
    ])->assertRedirect(route('insurance.confirm'));

    app(PaymentService::class)->payCash($bill->refresh(), 39000);
    app(PaymentService::class)->close($bill->refresh(), 'Klaim disetujui.');

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('cashier.bills.receipt', $bill))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('bill.payments', 2)
            ->where('bill.payments.0.metode', PaymentMethod::Insurance->value)
            ->where('bill.payments.0.jumlah', 156000)
            ->where('bill.payments.0.claim.jumlah_disetujui', 156000)
            ->where('bill.payments.1.metode', PaymentMethod::Cash->value)
            ->where('bill.payments.1.jumlah', 39000)
            ->where('summary.ditanggung_asuransi', 156000));
});

it('refuses to print while the bill is still open', function (string $routeName) {
    $bill = app(BillingService::class)->generate(receiptVisit());

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route($routeName, $bill))
        ->assertRedirect(route('cashier.bills.show', $bill->id_kunjungan));

    expect(session(SessionKey::FLASH_DATA)['toast']['type'])->toBe('warning');
})->with([['cashier.bills.receipt'], ['cashier.bills.usage']]);

it('requires authentication for the print pages', function (string $routeName) {
    $bill = closedBill();

    $this->get(route($routeName, $bill))
        ->assertRedirect(route('login'));
})->with([['cashier.bills.receipt'], ['cashier.bills.usage']]);

it('refuses the print pages for other roles', function (string $factoryState) {
    $bill = closedBill();

    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('cashier.bills.receipt', $bill))
        ->assertRedirect(route('dashboard'));

    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('cashier.bills.usage', $bill))
        ->assertRedirect(route('dashboard'));
})->with(['admin', 'doctor']);
