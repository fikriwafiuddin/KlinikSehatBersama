<?php

namespace App\Services;

use App\Enums\BillItemType;
use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Enums\VisitStatus;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Visit;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(private readonly ClinicSettingService $settings) {}

    /**
     * Build the bill of a finished visit from its four cost components
     * (BR-19). Calling it again on an open bill recomputes the lines.
     */
    public function generate(Visit $visit): Bill
    {
        if ($visit->status !== VisitStatus::Completed) {
            throw ValidationException::withMessages([
                'tagihan' => 'Tagihan hanya dapat dihitung setelah pemeriksaan selesai.',
            ]);
        }

        $bill = $visit->bill()->first();

        if ($bill !== null && $bill->status === BillStatus::Closed) {
            throw ValidationException::withMessages([
                'tagihan' => 'Transaksi sudah ditutup dan tidak dapat dihitung ulang.',
            ]);
        }

        if ($bill !== null) {
            return $this->regenerate($bill);
        }

        /** @var Bill $bill */
        $bill = $visit->bill()->create([
            'total_biaya' => 0,
            'status' => BillStatus::Open,
        ]);

        $this->fillItems($bill, $visit);

        return $bill;
    }

    /**
     * Recompute the lines of an open bill that has no payments yet.
     */
    public function regenerate(Bill $bill): Bill
    {
        if ($bill->status === BillStatus::Closed) {
            throw ValidationException::withMessages([
                'tagihan' => 'Transaksi sudah ditutup dan tidak dapat dihitung ulang.',
            ]);
        }

        if ($bill->payments()->exists()) {
            throw ValidationException::withMessages([
                'tagihan' => 'Tagihan sudah memiliki pembayaran dan tidak dapat dihitung ulang.',
            ]);
        }

        $this->fillItems($bill, $visit = $bill->visit);

        return $bill;
    }

    /**
     * Totals and the actions the cashier may take on a bill.
     *
     * @return array<string, mixed>
     */
    public function summary(Bill $bill): array
    {
        $bill->loadMissing(['items', 'payments.claim']);

        $total = (int) $bill->items()->sum('nominal');
        $asuransi = (int) $bill->items()->sum('ditanggung_asuransi');
        $pasien = (int) $bill->items()->sum('ditanggung_pasien');
        $hasPendingClaim = $bill->items->contains(fn (BillItem $item): bool => $item->status_bayar === PaymentStatus::WaitingClaim);

        return [
            'total_biaya' => $total,
            'ditanggung_asuransi' => $asuransi,
            'ditanggung_pasien' => $pasien,
            'sisa_pasien' => $pasien,
            'has_payments' => $bill->payments->isNotEmpty(),
            'has_pending_claim' => $hasPendingClaim,
            'is_open' => $bill->status === BillStatus::Open,
            'can_pay_cash' => $bill->status === BillStatus::Open && ! $hasPendingClaim && $pasien > 0,
            'can_submit_insurance' => $bill->status === BillStatus::Open && ! $hasPendingClaim && $bill->payments->isEmpty(),
            'can_close' => $bill->status === BillStatus::Open && ! $hasPendingClaim && $bill->payments->isNotEmpty(),
        ];
    }

    /**
     * Replace the bill lines with the current cost components of the visit.
     */
    protected function fillItems(Bill $bill, Visit $visit): Bill
    {
        $visit->load(['doctor', 'actions.medicalAction', 'prescription.items.medicine']);

        $bill->items()->delete();

        $items = [];
        $registrationFee = $this->settings->registrationFee();

        $items[] = $this->item(BillItemType::Registration, 'Biaya Pendaftaran', $registrationFee);
        $items[] = $this->item(BillItemType::Examination, "Biaya Pemeriksaan {$visit->doctor->nama}", (int) $visit->doctor->biaya_pemeriksaan);

        foreach ($visit->actions as $action) {
            $items[] = $this->item(
                BillItemType::Action,
                "{$action->medicalAction->nama_tindakan} × {$action->jumlah}",
                (int) $action->biaya,
                'tindakan_kunjungan',
                $action->id,
            );
        }

        $prescription = $visit->prescription;

        foreach ($prescription === null ? [] : $prescription->items as $line) {
            $items[] = $this->item(
                BillItemType::Medicine,
                "{$line->medicine->nama_obat} × {$line->jumlah}",
                (int) $line->harga_obat * (int) $line->jumlah,
                'detail_resep',
                $line->id,
            );
        }

        $bill->items()->createMany($items);

        $bill->update(['total_biaya' => (int) collect($items)->sum('nominal')]);

        return $bill->refresh()->load('items');
    }

    /**
     * @return array<string, mixed>
     */
    protected function item(BillItemType $type, string $nama, int $nominal, ?string $referensiTipe = null, ?int $referensiId = null): array
    {
        return [
            'jenis_biaya' => $type,
            'nama_biaya' => $nama,
            'referensi_tipe' => $referensiTipe,
            'referensi_id' => $referensiId,
            'nominal' => $nominal,
            'ditanggung_asuransi' => 0,
            'ditanggung_pasien' => $nominal,
            'status_bayar' => PaymentStatus::Unpaid,
        ];
    }
}
