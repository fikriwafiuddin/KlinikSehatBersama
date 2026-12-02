<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\CashPaymentRequest;
use App\Http\Requests\Cashier\CloseBillRequest;
use App\Http\Requests\Cashier\InsurancePaymentRequest;
use App\Models\Bill;
use App\Models\InsurancePolicy;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Record a full cash payment.
     */
    public function storeCash(CashPaymentRequest $request, Bill $bill): RedirectResponse
    {
        $this->payments->payCash($bill, $request->integer('jumlah'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pembayaran tunai diterima. Seluruh biaya telah lunas.']);

        return to_route('cashier.bills.show', $bill->id_kunjungan);
    }

    /**
     * Pay with insurance: split the bill and submit the claim.
     */
    public function storeInsurance(InsurancePaymentRequest $request, Bill $bill): RedirectResponse
    {
        /** @var InsurancePolicy $policy */
        $policy = InsurancePolicy::query()->findOrFail($request->validated('id_polis'));

        $payment = $this->payments->submitInsurance($bill, $policy);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Klaim asuransi diajukan ke {$policy->perusahaan} sebesar Rp {$payment->jumlah}. Menunggu keputusan asuransi.",
        ]);

        return to_route('cashier.bills.show', $bill->id_kunjungan);
    }

    /**
     * Close the transaction.
     */
    public function close(CloseBillRequest $request, Bill $bill): RedirectResponse
    {
        $this->payments->close($bill, $request->validated('catatan'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Transaksi ditutup.']);

        return to_route('cashier.bills.show', $bill->id_kunjungan);
    }
}
