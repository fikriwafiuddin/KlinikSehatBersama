<?php

namespace App\Http\Controllers\Insurance;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Insurance\UpdateClaimRequest;
use App\Models\InsuranceClaim;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClaimController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Public demonstration page: claims awaiting the insurance company's
     * decision, plus the history of decided claims.
     */
    public function index(): Response
    {
        $claims = InsuranceClaim::query()
            ->with(['payment.bill.visit.patient', 'policy'])
            ->orderBy('id')
            ->get();

        $pending = $claims
            ->filter(fn (InsuranceClaim $claim): bool => $claim->status === ClaimStatus::Submitted)
            ->values();

        $decided = $claims
            ->reject(fn (InsuranceClaim $claim): bool => $claim->status === ClaimStatus::Submitted)
            ->sortByDesc('updated_at')
            ->values();

        return Inertia::render('insurance/confirm', [
            'pending' => $pending,
            'decided' => $decided,
        ]);
    }

    /**
     * Record the insurance company's decision.
     */
    public function update(UpdateClaimRequest $request, InsuranceClaim $claim): RedirectResponse
    {
        $status = ClaimStatus::from($request->validated('status'));

        $this->payments->recordClaimResult(
            $claim,
            $status,
            $request->filled('jumlah_disetujui') ? $request->integer('jumlah_disetujui') : null,
            $request->validated('catatan'),
        );

        Inertia::flash('toast', [
            'type' => $status === ClaimStatus::Approved ? 'success' : 'warning',
            'message' => $status === ClaimStatus::Approved
                ? 'Klaim disetujui. Sisa pembayaran pasien telah dihitung ulang.'
                : 'Klaim ditolak. Seluruh biaya menjadi tanggungan pasien (belum lunas).',
        ]);

        return to_route('insurance.confirm');
    }
}
