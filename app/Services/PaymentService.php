<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\ClaimStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\InsuranceClaim;
use App\Models\InsurancePolicy;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Cash payment of the full remaining patient portion (BR-20). Cash is
     * blocked while an insurance claim is still pending (A17).
     */
    public function payCash(Bill $bill, int $jumlah): Payment
    {
        $this->ensureOpen($bill);
        $this->ensureNoPendingClaim($bill);

        $remaining = $this->patientRemainder($bill);

        if ($remaining <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => 'Tidak ada sisa pembayaran pasien pada tagihan ini.',
            ]);
        }

        if ($jumlah !== $remaining) {
            throw ValidationException::withMessages([
                'jumlah' => "Jumlah pembayaran tunai harus sama dengan sisa tagihan pasien, yaitu Rp {$remaining}.",
            ]);
        }

        return DB::transaction(function () use ($bill, $jumlah): Payment {
            /** @var Payment $payment */
            $payment = $bill->payments()->create([
                'metode' => PaymentMethod::Cash,
                'jumlah' => $jumlah,
                'status' => PaymentStatus::Paid,
            ]);

            $bill->items()->update(['ditanggung_pasien' => 0, 'status_bayar' => PaymentStatus::Paid]);

            return $payment;
        });
    }

    /**
     * Insurance payment: split every line into the covered and patient
     * portions, record the payment and submit the claim (BR-21, BR-22).
     */
    public function submitInsurance(Bill $bill, InsurancePolicy $policy): Payment
    {
        $this->ensureOpen($bill);
        $this->ensureNoPendingClaim($bill);

        if ($bill->payments()->exists()) {
            throw ValidationException::withMessages([
                'metode' => 'Tagihan sudah memiliki pembayaran. Metode asuransi hanya dapat diajukan sebelum pembayaran tunai.',
            ]);
        }

        if ($policy->id_pasien !== $bill->visit->id_pasien) {
            throw ValidationException::withMessages([
                'id_polis' => 'Polis asuransi tidak dimiliki oleh pasien pada kunjungan ini.',
            ]);
        }

        return DB::transaction(function () use ($bill, $policy): Payment {
            $bill->load('items');

            $claimed = 0;

            foreach ($bill->items as $item) {
                $covered = (int) round($item->nominal * $policy->persen_tanggungan / 100);

                $item->update([
                    'ditanggung_asuransi' => $covered,
                    'ditanggung_pasien' => $item->nominal - $covered,
                    'status_bayar' => PaymentStatus::WaitingClaim,
                ]);

                $claimed += $covered;
            }

            /** @var Payment $payment */
            $payment = $bill->payments()->create([
                'metode' => PaymentMethod::Insurance,
                'jumlah' => $claimed,
                'status' => PaymentStatus::WaitingClaim,
            ]);

            $payment->claim()->create([
                'id_polis' => $policy->id,
                'jumlah_diajukan' => $claimed,
                'status' => ClaimStatus::Submitted,
            ]);

            return $payment;
        });
    }

    /**
     * Record the insurance company's decision. A shortfall on approval is
     * moved to the patient's portion; a rejection makes the patient liable
     * for the whole amount (BR-22).
     */
    public function recordClaimResult(InsuranceClaim $claim, ClaimStatus $status, ?int $jumlahDisetujui, ?string $catatan): InsuranceClaim
    {
        if ($claim->status !== ClaimStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => 'Klaim ini sudah diputuskan dan tidak dapat diubah.',
            ]);
        }

        if (! in_array($status, [ClaimStatus::Approved, ClaimStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hasil klaim harus disetujui atau ditolak.',
            ]);
        }

        $payment = $claim->payment;
        $bill = $payment->bill;

        $this->ensureOpen($bill);

        $approved = $status === ClaimStatus::Approved ? ($jumlahDisetujui ?? 0) : 0;

        if ($approved < 0 || $approved > $claim->jumlah_diajukan) {
            throw ValidationException::withMessages([
                'jumlah_disetujui' => "Jumlah disetujui harus antara Rp 0 dan jumlah diajukan (Rp {$claim->jumlah_diajukan}).",
            ]);
        }

        return DB::transaction(function () use ($claim, $status, $approved, $catatan, $payment, $bill): InsuranceClaim {
            $this->allocateApprovedAmount($bill, $approved);

            $payment->update([
                'status' => $status === ClaimStatus::Approved ? PaymentStatus::Paid : PaymentStatus::Unpaid,
            ]);

            $claim->update([
                'status' => $status,
                'jumlah_disetujui' => $status === ClaimStatus::Approved ? $approved : null,
                'catatan' => $catatan,
            ]);

            return $claim->refresh();
        });
    }

    /**
     * Close the transaction. Every line must have a clear payment status
     * (nothing waiting on a claim) and at least one payment must exist
     * (BR-23). Unpaid patient portions are allowed but warned about in the UI.
     */
    public function close(Bill $bill, ?string $catatan): Bill
    {
        $this->ensureOpen($bill);
        $this->ensureNoPendingClaim($bill);

        if (! $bill->payments()->exists()) {
            throw ValidationException::withMessages([
                'tagihan' => 'Transaksi belum memiliki pembayaran apa pun.',
            ]);
        }

        $bill->update([
            'status' => BillStatus::Closed,
            'tanggal_tutup' => now(),
            'catatan_tutup' => $catatan,
        ]);

        return $bill;
    }

    /**
     * Sum of what the patient still owes.
     */
    public function patientRemainder(Bill $bill): int
    {
        return (int) $bill->items()->sum('ditanggung_pasien');
    }

    protected function ensureOpen(Bill $bill): void
    {
        if ($bill->status !== BillStatus::Open) {
            throw ValidationException::withMessages([
                'tagihan' => 'Transaksi sudah ditutup.',
            ]);
        }
    }

    protected function ensureNoPendingClaim(Bill $bill): void
    {
        $pending = $bill->items()
            ->where('status_bayar', PaymentStatus::WaitingClaim->value)
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'tagihan' => 'Masih ada klaim asuransi yang menunggu keputusan. Catat hasil klaim terlebih dahulu.',
            ]);
        }
    }

    /**
     * Spread the approved amount proportionally over the claimed lines
     * (floor, remainder to the last line) and move any shortfall to the
     * patient's portion.
     */
    protected function allocateApprovedAmount(Bill $bill, int $approved): void
    {
        $items = $bill->items()
            ->where('ditanggung_asuransi', '>', 0)
            ->orderBy('id')
            ->get();

        $claimed = (int) $items->sum('ditanggung_asuransi');
        $allocated = 0;
        $lastIndex = $items->count() - 1;

        $items->each(function (BillItem $item, int $index) use ($approved, $claimed, &$allocated, $lastIndex): void {
            $share = $claimed > 0
                ? ($index === $lastIndex ? $approved - $allocated : intdiv($approved * $item->ditanggung_asuransi, $claimed))
                : 0;

            $allocated += $share;

            $item->update([
                'ditanggung_asuransi' => $share,
                'ditanggung_pasien' => $item->nominal - $share,
                'status_bayar' => $item->nominal - $share > 0 ? PaymentStatus::Unpaid : PaymentStatus::Paid,
            ]);
        });
    }
}
