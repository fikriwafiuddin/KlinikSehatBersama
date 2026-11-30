<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Enums\ClaimStatus;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Bill;
use App\Models\DoctorAttendance;
use App\Models\InsuranceClaim;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    /**
     * Role-specific counters for the dashboard.
     *
     * @return array<string, int>
     */
    public function statsFor(User $user): array
    {
        return match ($user->peran) {
            UserRole::Admin => $this->adminStats(),
            UserRole::Doctor => $this->doctorStats($user),
            UserRole::Cashier => $this->cashierStats(),
            default => [],
        };
    }

    /**
     * @return array<string, int>
     */
    protected function adminStats(): array
    {
        $today = Visit::query()->where('tanggal', today()->toDateString());

        return [
            'menunggu' => (clone $today)->where('status', VisitStatus::Registered->value)->count(),
            'diperiksa' => (clone $today)->where('status', VisitStatus::InExamination->value)->count(),
            'selesai' => (clone $today)->where('status', VisitStatus::Completed->value)->count(),
            'pasien' => Patient::query()->count(),
            'tidak_hadir' => DoctorAttendance::query()
                ->where('tanggal', today()->toDateString())
                ->where('status', AttendanceStatus::Absent->value)
                ->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function doctorStats(User $user): array
    {
        if ($user->id_dokter === null) {
            return [];
        }

        $today = Visit::query()
            ->where('id_dokter', $user->id_dokter)
            ->where('tanggal', today()->toDateString());

        return [
            'menunggu' => (clone $today)->where('status', VisitStatus::Registered->value)->count(),
            'diperiksa' => (clone $today)->where('status', VisitStatus::InExamination->value)->count(),
            'selesai' => (clone $today)->where('status', VisitStatus::Completed->value)->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function cashierStats(): array
    {
        $finished = Visit::query()->where('status', VisitStatus::Completed->value);

        $pendingClaims = InsuranceClaim::query()
            ->where('status', ClaimStatus::Submitted->value)
            ->whereHas('payment.bill.visit', fn (Builder $query) => $query->where('status', VisitStatus::Completed->value))
            ->count();

        return [
            'belum_ditagih' => (clone $finished)->doesntHave('bill')->count(),
            'terbuka' => Bill::query()->where('status', BillStatus::Open->value)->count(),
            'menunggu_klaim' => $pendingClaims,
            'ditutup' => Bill::query()->where('status', BillStatus::Closed->value)->count(),
        ];
    }
}
