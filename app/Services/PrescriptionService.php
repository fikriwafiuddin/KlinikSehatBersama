<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\VisitStatus;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionService
{
    public function __construct(private readonly BillingService $billing) {}

    /**
     * Create the prescription of a visit with one or more medicines. Stock
     * is only checked and flagged: an out-of-stock medicine never blocks
     * saving (BR-15 .. BR-18).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function store(Visit $visit, array $items): Prescription
    {
        $this->ensureEditable($visit);

        if ($visit->prescription()->exists()) {
            throw ValidationException::withMessages([
                'resep' => 'Kunjungan ini sudah memiliki resep. Ubah resep yang ada.',
            ]);
        }

        return DB::transaction(function () use ($visit, $items): Prescription {
            /** @var Prescription $prescription */
            $prescription = $visit->prescription()->create([
                'status' => PrescriptionStatus::Unfulfilled,
            ]);

            $this->syncItems($prescription, $items);

            $this->refreshBill($visit);

            return $prescription->load('items.medicine');
        });
    }

    /**
     * Replace the medicines of an existing prescription.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function update(Prescription $prescription, array $items): Prescription
    {
        $visit = $prescription->visit;

        $this->ensureEditable($visit);

        DB::transaction(function () use ($prescription, $visit, $items): void {
            $this->syncItems($prescription, $items);

            $this->refreshBill($visit);
        });

        return $prescription->refresh()->load('items.medicine');
    }

    /**
     * Names of medicines whose stock was insufficient when the prescription
     * was saved (shown to the doctor as a warning, never a blocker).
     *
     * @return array<int, string>
     */
    public function stockWarnings(Prescription $prescription): array
    {
        return $prescription->items
            ->filter(fn (PrescriptionItem $item): bool => ! $item->stok_cukup)
            ->map(fn (PrescriptionItem $item): string => "{$item->medicine->nama_obat} (stok {$item->medicine->stok}, diminta {$item->jumlah})")
            ->values()
            ->all();
    }

    /**
     * Prescriptions may only change while the visit is being examined or
     * finished, the bill is not closed, and nothing has been paid yet.
     */
    protected function ensureEditable(Visit $visit): void
    {
        if (! in_array($visit->status, [VisitStatus::InExamination, VisitStatus::Completed], true)) {
            throw ValidationException::withMessages([
                'resep' => 'Resep hanya dapat dibuat setelah pasien dipanggil.',
            ]);
        }

        $bill = $visit->bill()->first();

        if ($bill !== null && $bill->status === BillStatus::Closed) {
            throw ValidationException::withMessages([
                'resep' => 'Transaksi sudah ditutup. Resep tidak dapat diubah.',
            ]);
        }

        if ($bill !== null && $bill->payments()->exists()) {
            throw ValidationException::withMessages([
                'resep' => 'Resep tidak dapat diubah karena pembayaran sudah dicatat.',
            ]);
        }
    }

    /**
     * Replace the prescription lines, snapshotting the current price and
     * whether the stock covered the requested quantity.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(Prescription $prescription, array $items): void
    {
        $prescription->items()->delete();

        $lines = collect($items)->map(function (array $item): array {
            /** @var Medicine $medicine */
            $medicine = Medicine::query()->findOrFail($item['id_obat']);
            $jumlah = (int) $item['jumlah'];

            return [
                'id_obat' => $medicine->id,
                'jumlah' => $jumlah,
                'aturan_pakai' => $item['aturan_pakai'],
                'harga_obat' => $medicine->harga_obat,
                'stok_cukup' => $medicine->stok >= $jumlah,
            ];
        })->all();

        $prescription->items()->createMany($lines);
    }

    /**
     * Keep an existing open bill in sync with the new prescription cost.
     */
    protected function refreshBill(Visit $visit): void
    {
        $bill = $visit->bill()->first();

        if ($bill !== null && $bill->status === BillStatus::Open && ! $bill->payments()->exists()) {
            $this->billing->regenerate($bill);
        }
    }
}
