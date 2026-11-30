<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\BillStatus;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\FilterBillsRequest;
use App\Http\Requests\Cashier\GenerateBillRequest;
use App\Models\Visit;
use App\Services\BillingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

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
