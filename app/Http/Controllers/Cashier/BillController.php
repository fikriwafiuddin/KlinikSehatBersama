<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\BillStatus;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\FilterBillsRequest;
use App\Http\Requests\Cashier\GenerateBillRequest;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Visit;
use App\Services\BillingService;
use App\Services\ClinicSettingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly ClinicSettingService $settings,
    ) {}

    /**
     * Finished visits with the state of their bill.
     */
    public function index(FilterBillsRequest $request): Response
    {
        $validated = $request->validated();

        $search = (string) ($validated['q'] ?? '');
        $tanggal = (string) ($validated['tanggal'] ?? '');
        $status = (string) ($validated['status'] ?? '');

        $visits = Visit::query()
            ->with(['patient', 'doctor', 'bill.payments.claim'])
            ->where('status', VisitStatus::Completed->value)
            ->when(
                $search !== '',
                fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                    $nested->whereHas('patient', fn (Builder $patient) => $patient
                        ->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%"))
                        ->orWhere('no_antrean', 'like', "%{$search}%");
                }),
            )
            ->when($tanggal !== '', fn (Builder $query) => $query->where('tanggal', $tanggal))
            ->when(
                $status === 'belum ditagih',
                fn (Builder $query) => $query->doesntHave('bill'),
            )
            ->when(
                $status === BillStatus::Open->value,
                fn (Builder $query) => $query->whereHas('bill', fn (Builder $bill) => $bill->where('status', BillStatus::Open->value)),
            )
            ->when(
                $status === BillStatus::Closed->value,
                fn (Builder $query) => $query->whereHas('bill', fn (Builder $bill) => $bill->where('status', BillStatus::Closed->value)),
            )
            ->orderByDesc('tanggal')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('cashier/bills/index', [
            'visits' => $visits,
            'filters' => ['q' => $search, 'tanggal' => $tanggal, 'status' => $status],
            'counts' => $this->counts(),
        ]);
    }

    /**
     * Bill of a finished visit (may not exist yet).
     */
    public function show(Visit $visit): Response
    {
        $visit->load([
            'patient.policies',
            'doctor',
            'diagnoses',
            'actions.medicalAction',
            'prescription.items.medicine',
            'bill.items',
            'bill.payments.claim.policy',
        ]);

        return Inertia::render('cashier/bills/show', [
            'visit' => $visit,
            'summary' => $visit->bill !== null ? $this->billing->summary($visit->bill) : null,
        ]);
    }

    /**
     * Compute (or recompute) the bill of a finished visit.
     */
    public function generate(GenerateBillRequest $request, Visit $visit): RedirectResponse
    {
        $bill = $this->billing->generate($visit);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Tagihan dihitung: total Rp {$bill->total_biaya}."]);

        return to_route('cashier.bills.show', $visit);
    }

    /**
     * Printable payment receipt (struk) of a closed bill.
     */
    public function receipt(Bill $bill): Response|RedirectResponse
    {
        $bill->load(['visit.patient', 'visit.doctor', 'items', 'payments.claim.policy']);

        if ($redirect = $this->requireClosed($bill)) {
            return $redirect;
        }

        return Inertia::render('cashier/bills/receipt', [
            'bill' => $bill,
            'summary' => $this->billing->summary($bill),
            'clinic' => $this->clinic(),
            'receiptNumber' => sprintf('STR-%05d', $bill->id),
        ]);
    }

    /**
     * Printable usage record (catatan pemakaian) of a closed bill.
     */
    public function usage(Bill $bill): Response|RedirectResponse
    {
        $bill->load([
            'visit.patient',
            'visit.doctor',
            'visit.actions.medicalAction',
            'visit.prescription.items.medicine',
            'items',
            'payments.claim.policy',
        ]);

        if ($redirect = $this->requireClosed($bill)) {
            return $redirect;
        }

        return Inertia::render('cashier/bills/usage', [
            'bill' => $bill,
            'summary' => $this->billing->summary($bill),
            'clinic' => $this->clinic(),
            'receiptNumber' => sprintf('STR-%05d', $bill->id),
            'usageLines' => $this->usageLines($bill),
        ]);
    }

    /**
     * Only closed bills have a finished payment story to print.
     */
    protected function requireClosed(Bill $bill): ?RedirectResponse
    {
        if ($bill->status === BillStatus::Closed) {
            return null;
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => 'Struk hanya dapat dicetak setelah transaksi ditutup.']);

        return to_route('cashier.bills.show', $bill->id_kunjungan);
    }

    /**
     * Clinic identity for printed documents.
     *
     * @return array<string, string>
     */
    protected function clinic(): array
    {
        return [
            'name' => $this->settings->clinicName(),
            'address' => $this->settings->clinicAddress(),
            'phone' => $this->settings->clinicPhone(),
        ];
    }

    /**
     * Bill lines enriched with the quantity and unit price of the source
     * rows, so the usage record can show real numbers instead of the
     * "Nama × jumlah" strings stored in nama_biaya.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function usageLines(Bill $bill): array
    {
        $visit = $bill->visit;

        $actions = $visit->actions->keyBy('id');
        $prescriptionItems = $visit->prescription?->items->keyBy('id') ?? collect();

        return $bill->items
            ->map(function (BillItem $item) use ($actions, $prescriptionItems): array {
                $source = match ($item->referensi_tipe) {
                    'tindakan_kunjungan' => $actions->get($item->referensi_id),
                    'detail_resep' => $prescriptionItems->get($item->referensi_id),
                    default => null,
                };

                $jumlah = 1;
                $hargaSatuan = $item->nominal;
                $aturanPakai = null;
                $kode = null;

                if ($source !== null && $item->referensi_tipe === 'tindakan_kunjungan') {
                    $jumlah = (int) $source->jumlah;
                    $hargaSatuan = $jumlah > 0 ? intdiv((int) $source->biaya, $jumlah) : $item->nominal;
                    $kode = $source->medicalAction?->kode_tindakan;
                }

                if ($source !== null && $item->referensi_tipe === 'detail_resep') {
                    $jumlah = (int) $source->jumlah;
                    $hargaSatuan = (int) $source->harga_obat;
                    $aturanPakai = $source->aturan_pakai;
                    $kode = $source->medicine?->kode_obat;
                }

                return [
                    'jenis' => $item->jenis_biaya->value,
                    'nama' => $item->nama_biaya,
                    'kode' => $kode,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'nominal' => $item->nominal,
                    'ditanggung_asuransi' => $item->ditanggung_asuransi,
                    'ditanggung_pasien' => $item->ditanggung_pasien,
                    'aturan_pakai' => $aturanPakai,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, int>
     */
    protected function counts(): array
    {
        $finished = Visit::query()->where('status', VisitStatus::Completed->value);

        return [
            'belum_ditagih' => (clone $finished)->doesntHave('bill')->count(),
            'terbuka' => (clone $finished)->whereHas('bill', fn (Builder $bill) => $bill->where('status', BillStatus::Open->value))->count(),
            'ditutup' => (clone $finished)->whereHas('bill', fn (Builder $bill) => $bill->where('status', BillStatus::Closed->value))->count(),
        ];
    }
}
