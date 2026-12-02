<?php

use App\Enums\BillItemType;
use App\Enums\BillStatus;
use App\Enums\ClaimStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\InsurancePolicy;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PaymentService;

it('accepts a cash payment equal to the remaining balance and marks everything paid', function () {
    $visit = billableVisit();
    $bill = app(BillingService::class)->generate($visit);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.cash', $bill), ['jumlah' => 195000])
        ->assertRedirect(route('cashier.bills.show', $visit));

    $bill->refresh()->load('items', 'payments');

    expect($bill->payments)->toHaveCount(1)
        ->and($bill->payments->first()->metode)->toBe(PaymentMethod::Cash)
        ->and($bill->payments->first()->status)->toBe(PaymentStatus::Paid)
        ->and($bill->items->every(fn ($item) => $item->status_bayar === PaymentStatus::Paid && $item->ditanggung_pasien === 0))->toBeTrue();
});

it('rejects a cash payment that does not match the remaining balance', function () {
    $bill = app(BillingService::class)->generate(billableVisit());

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.cash', $bill), ['jumlah' => 100000])
        ->assertSessionHasErrors(['jumlah' => 'Jumlah pembayaran tunai harus sama dengan sisa tagihan pasien, yaitu Rp 195000.']);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.cash', $bill), ['jumlah' => 0])
        ->assertSessionHasErrors(['jumlah' => 'Jumlah pembayaran minimal Rp1.']);

    expect($bill->payments()->count())->toBe(0);
});

it('splits the bill by the policy percentage and submits the claim', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.insurance', $bill), ['id_polis' => $policy->id])
        ->assertRedirect(route('cashier.bills.show', $visit));

    $bill->refresh()->load('items', 'payments.claim');

    $registration = $bill->items->first(fn ($item) => $item->jenis_biaya === BillItemType::Registration);

    expect($registration->ditanggung_asuransi)->toBe(40000)
        ->and($registration->ditanggung_pasien)->toBe(10000)
        ->and($bill->items->every(fn ($item) => $item->status_bayar === PaymentStatus::WaitingClaim))->toBeTrue()
        ->and($bill->payments->first()->metode)->toBe(PaymentMethod::Insurance)
        ->and($bill->payments->first()->jumlah)->toBe(156000)
        ->and($bill->payments->first()->status)->toBe(PaymentStatus::WaitingClaim)
        ->and($bill->payments->first()->claim->status)->toBe(ClaimStatus::Submitted)
        ->and($bill->payments->first()->claim->jumlah_diajukan)->toBe(156000);
});

it('requires a policy that belongs to the patient and refuses insurance after a payment', function () {
    $visit = billableVisit();
    $foreignPolicy = InsurancePolicy::factory()->create();
    $bill = app(BillingService::class)->generate($visit);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.insurance', $bill), ['id_polis' => $foreignPolicy->id])
        ->assertSessionHasErrors(['id_polis' => 'Polis asuransi tidak dimiliki oleh pasien pada kunjungan ini.']);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.insurance', $bill), ['id_polis' => 999])
        ->assertSessionHasErrors(['id_polis' => 'Polis asuransi tidak ditemukan.']);

    app(PaymentService::class)->payCash($bill->refresh(), 195000);

    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien]);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.insurance', $bill), ['id_polis' => $policy->id])
        ->assertSessionHasErrors(['metode' => 'Tagihan sudah memiliki pembayaran. Metode asuransi hanya dapat diajukan sebelum pembayaran tunai.']);
});

it('blocks cash while a claim is pending', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);
    app(PaymentService::class)->submitInsurance($bill, $policy);

    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.cash', $bill), ['jumlah' => 39000])
        ->assertSessionHasErrors(['tagihan' => 'Masih ada klaim asuransi yang menunggu keputusan. Catat hasil klaim terlebih dahulu.']);
});

it('allows guests to view the insurance claim confirmation demo page without logging in', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);
    $claim = app(PaymentService::class)->submitInsurance($bill, $policy)->claim;

    $this->get(route('insurance.confirm'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('insurance/confirm')
            ->has('pending', 1)
            ->where('pending.0.id', $claim->id)
            ->has('decided', 0));
});

it('moves the shortfall to the patient when a claim is partially approved', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);
    $payment = app(PaymentService::class)->submitInsurance($bill, $policy);
    $claim = $payment->claim;

    $this->patch(route('insurance.claims.update', $claim), [
        'status' => ClaimStatus::Approved->value,
        'jumlah_disetujui' => 100000,
        'catatan' => 'Disetujui sebagian.',
    ])
        ->assertRedirect(route('insurance.confirm'));

    $bill->refresh()->load('items');

    expect($claim->refresh()->status)->toBe(ClaimStatus::Approved)
        ->and($claim->jumlah_disetujui)->toBe(100000)
        ->and($claim->catatan)->toBe('Disetujui sebagian.')
        ->and((int) $bill->items->sum('ditanggung_asuransi'))->toBe(100000)
        ->and((int) $bill->items->sum('ditanggung_pasien'))->toBe(95000)
        ->and($bill->items->every(fn ($item) => $item->status_bayar === PaymentStatus::Unpaid))->toBeTrue()
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid);

    // The patient settles the remainder in cash, then the visit can be closed.
    $this->actingAs(User::factory()->cashier()->create())
        ->post(route('cashier.payments.cash', $bill), ['jumlah' => 95000])
        ->assertRedirect(route('cashier.bills.show', $visit));

    expect($bill->refresh()->items->every(fn ($item) => $item->status_bayar === PaymentStatus::Paid))->toBeTrue();
});

it('makes the patient liable for everything when a claim is rejected', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);
    $payment = app(PaymentService::class)->submitInsurance($bill, $policy);

    $this->patch(route('insurance.claims.update', $payment->claim), [
        'status' => ClaimStatus::Rejected->value,
        'catatan' => 'Polis tidak aktif.',
    ])
        ->assertRedirect(route('insurance.confirm'));

    $bill->refresh()->load('items');

    expect($payment->claim->refresh()->status)->toBe(ClaimStatus::Rejected)
        ->and($payment->claim->jumlah_disetujui)->toBeNull()
        ->and((int) $bill->items->sum('ditanggung_asuransi'))->toBe(0)
        ->and((int) $bill->items->sum('ditanggung_pasien'))->toBe(195000)
        ->and($bill->items->every(fn ($item) => $item->status_bayar === PaymentStatus::Unpaid))->toBeTrue()
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);
});

it('validates the claim decision with Indonesian messages', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);
    $claim = app(PaymentService::class)->submitInsurance($bill, $policy)->claim;

    $this->patch(route('insurance.claims.update', $claim), ['status' => 'diajukan'])
        ->assertSessionHasErrors(['status' => 'Hasil klaim tidak valid.']);

    $this->patch(route('insurance.claims.update', $claim), ['status' => ClaimStatus::Approved->value])
        ->assertSessionHasErrors(['jumlah_disetujui' => 'Jumlah yang disetujui harus diisi.']);

    $this->patch(route('insurance.claims.update', $claim), [
        'status' => ClaimStatus::Approved->value,
        'jumlah_disetujui' => 200000,
    ])
        ->assertSessionHasErrors(['jumlah_disetujui' => 'Jumlah disetujui tidak boleh melebihi jumlah diajukan (Rp 156000).']);

    expect($claim->refresh()->status)->toBe(ClaimStatus::Submitted);
});

it('closes the transaction only when every line has a clear status', function () {
    $visit = billableVisit();
    $policy = InsurancePolicy::factory()->create(['id_pasien' => $visit->id_pasien, 'persen_tanggungan' => 80]);
    $bill = app(BillingService::class)->generate($visit);

    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->post(route('cashier.bills.close', $bill), [])
        ->assertSessionHasErrors(['tagihan' => 'Transaksi belum memiliki pembayaran apa pun.']);

    $claim = app(PaymentService::class)->submitInsurance($bill, $policy)->claim;

    $this->actingAs($cashier)
        ->post(route('cashier.bills.close', $bill), [])
        ->assertSessionHasErrors(['tagihan' => 'Masih ada klaim asuransi yang menunggu keputusan. Catat hasil klaim terlebih dahulu.']);

    // Rejected claim: status "belum lunas" is a clear status, so closing is allowed.
    $this->patch(route('insurance.claims.update', $claim), ['status' => ClaimStatus::Rejected->value])
        ->assertRedirect(route('insurance.confirm'));

    $this->actingAs($cashier)
        ->post(route('cashier.bills.close', $bill), ['catatan' => 'Pasien akan membayar di kemudian hari.'])
        ->assertRedirect(route('cashier.bills.show', $visit));

    $bill->refresh();

    expect($bill->status)->toBe(BillStatus::Closed)
        ->and($bill->tanggal_tutup)->not->toBeNull()
        ->and($bill->catatan_tutup)->toBe('Pasien akan membayar di kemudian hari.');

    $this->actingAs($cashier)
        ->post(route('cashier.bills.close', $bill), [])
        ->assertSessionHasErrors(['tagihan' => 'Transaksi sudah ditutup.']);
});
