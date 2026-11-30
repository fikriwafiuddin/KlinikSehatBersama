<?php

use App\Enums\BillItemType;
use App\Enums\BillStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\MedicalAction;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitAction;
use App\Services\BillingService;
use Illuminate\Validation\ValidationException;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Finished visit worth Rp195.000: pendaftaran 50k + pemeriksaan 75k +
 * tindakan 20k x2 + obat 10k x3.
 */
function billableVisit(): Visit
{
    ClinicSetting::firstOrCreate(['kunci' => ClinicSetting::REGISTRATION_FEE], ['nilai' => '50000']);
    $doctor = Doctor::factory()->create(['biaya_pemeriksaan' => 75000]);
    $patient = Patient::factory()->create();
    $visit = Visit::factory()->completed()->create(['id_dokter' => $doctor->id, 'id_pasien' => $patient->id, 'tanggal' => today()]);
    $action = MedicalAction::factory()->create(['tarif' => 20000, 'nama_tindakan' => 'Suntik']);
    VisitAction::factory()->forAction($action, 2)->create(['id_kunjungan' => $visit->id]);
    $medicine = Medicine::factory()->create(['harga_obat' => 10000, 'nama_obat' => 'Paracetamol']);
    $prescription = Prescription::factory()->create(['id_kunjungan' => $visit->id]);
    PrescriptionItem::factory()->create(['id_resep' => $prescription->id, 'id_obat' => $medicine->id, 'jumlah' => 3, 'harga_obat' => 10000]);

    return $visit;
}

it('computes the bill from the four cost components', function () {
    $visit = billableVisit();

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.bills.generate', $visit))
        ->assertRedirect(route('cashier.bills.show', $visit));

    $bill = Bill::firstOrFail();
    $bill->load('items');

    expect($bill->total_biaya)->toBe(195000)
        ->and($bill->status)->toBe(BillStatus::Open)
        ->and($bill->items->filter(fn ($item) => $item->jenis_biaya === BillItemType::Registration)->count())->toBe(1)
        ->and($bill->items->filter(fn ($item) => $item->jenis_biaya === BillItemType::Examination)->count())->toBe(1)
        ->and($bill->items->filter(fn ($item) => $item->jenis_biaya === BillItemType::Action)->count())->toBe(1)
        ->and($bill->items->filter(fn ($item) => $item->jenis_biaya === BillItemType::Medicine)->count())->toBe(1)
        ->and($bill->items->first(fn ($item) => $item->jenis_biaya === BillItemType::Action)->nominal)->toBe(40000)
        ->and($bill->items->first(fn ($item) => $item->jenis_biaya === BillItemType::Medicine)->nama_biaya)->toBe('Paracetamol × 3')
        ->and($bill->items->every(fn ($item) => $item->ditanggung_pasien === $item->nominal && $item->ditanggung_asuransi === 0))->toBeTrue()
        ->and($bill->items->every(fn ($item) => $item->status_bayar === PaymentStatus::Unpaid))->toBeTrue()
        ->and(session(SessionKey::FLASH_DATA)['toast']['message'])->toBe('Tagihan dihitung: total Rp 195000.');
});

it('refuses to bill a visit that is not finished or a closed bill', function () {
    $registered = Visit::factory()->create();
    $finished = billableVisit();

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.bills.generate', $registered))
        ->assertSessionHasErrors(['tagihan' => 'Tagihan hanya dapat dihitung setelah pemeriksaan selesai.']);

    $bill = app(BillingService::class)->generate($finished);
    $bill->update(['status' => BillStatus::Closed]);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.bills.generate', $finished))
        ->assertSessionHasErrors(['tagihan' => 'Transaksi sudah ditutup dan tidak dapat dihitung ulang.']);
});

it('lists finished visits with bill filters and counts', function () {
    $unbilled = billableVisit();
    $open = billableVisit();
    app(BillingService::class)->generate($open);
    $closed = billableVisit();
    $closedBill = app(BillingService::class)->generate($closed);
    $closedBill->update(['status' => BillStatus::Closed]);
    Visit::factory()->create();

    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('cashier.bills.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cashier/bills/index')
            ->has('visits.data', 3)
            ->where('counts.belum_ditagih', 1)
            ->where('counts.terbuka', 1)
            ->where('counts.ditutup', 1));

    $this->actingAs($cashier)
        ->get(route('cashier.bills.index', ['status' => 'belum ditagih']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('visits.data', 1)
            ->where('visits.data.0.id', $unbilled->id)
            ->where('visits.data.0.bill', null));

    $this->actingAs($cashier)
        ->get(route('cashier.bills.index', ['status' => BillStatus::Closed->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('visits.data', 1)
            ->where('visits.data.0.bill.status', BillStatus::Closed->value));
});

it('shows the bill page with a summary', function () {
    $visit = billableVisit();
    $bill = app(BillingService::class)->generate($visit);

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('cashier.bills.show', $visit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cashier/bills/show')
            ->where('visit.id', $visit->id)
            ->where('visit.bill.id', $bill->id)
            ->where('summary.total_biaya', 195000)
            ->where('summary.ditanggung_pasien', 195000)
            ->where('summary.can_pay_cash', true)
            ->where('summary.can_submit_insurance', true)
            ->where('summary.can_close', false));

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('cashier.bills.show', billableVisit()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('visit.bill', null)
            ->where('summary', null));
});

it('refuses the cashier pages for other roles', function (string $factoryState) {
    $this->actingAs(User::factory()->{$factoryState}()->create())
        ->get(route('cashier.bills.index'))
        ->assertRedirect(route('dashboard'));
})->with(['admin', 'doctor']);

it('validates bill filters with Indonesian messages', function () {
    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('cashier.bills.index', ['status' => 'x', 'tanggal' => 'y']))
        ->assertSessionHasErrors([
            'tanggal' => 'Tanggal harus dalam format YYYY-MM-DD.',
            'status' => 'Status tagihan tidak valid.',
        ]);
});

it('does not regenerate a bill that already has payments', function () {
    $visit = billableVisit();
    $bill = app(BillingService::class)->generate($visit);
    Payment::factory()->create(['id_tagihan' => $bill->id, 'metode' => PaymentMethod::Cash, 'jumlah' => 1000, 'status' => PaymentStatus::Paid]);

    expect(fn () => app(BillingService::class)->regenerate($bill))
        ->toThrow(ValidationException::class, 'Tagihan sudah memiliki pembayaran dan tidak dapat dihitung ulang.');
});
