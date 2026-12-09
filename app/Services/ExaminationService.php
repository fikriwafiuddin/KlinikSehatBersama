<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\VisitStatus;
use App\Models\Diagnosis;
use App\Models\MedicalAction;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitAction;
use App\Models\VisitDiagnosis;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExaminationService
{
    public function __construct(private readonly BillingService $billing) {}

    /**
     * Today's queue of the logged-in doctor, ordered by queue number.
     *
     * @return Collection<int, Visit>
     */
    public function todayQueue(User $actor): Collection
    {
        return Visit::query()
            ->with('patient')
            ->where('id_dokter', $this->doctorId($actor))
            ->where('tanggal', CarbonImmutable::now()->toDateString())
            ->whereNotIn('status', [VisitStatus::Cancelled->value])
            ->orderBy('no_antrean')
            ->get();
    }

    /**
     * Call the next registered patient (or a specific one) into examination.
     */
    public function callNext(User $actor, ?int $idKunjungan = null): Visit
    {
        $query = Visit::query()
            ->where('id_dokter', $this->doctorId($actor))
            ->where('tanggal', CarbonImmutable::now()->toDateString());

        if ($idKunjungan !== null) {
            /** @var Visit|null $visit */
            $visit = (clone $query)->whereKey($idKunjungan)->first();

            if ($visit === null) {
                throw ValidationException::withMessages([
                    'kunjungan' => 'Kunjungan tidak ditemukan pada antrean Anda hari ini.',
                ]);
            }

            if ($visit->status !== VisitStatus::Registered) {
                throw ValidationException::withMessages([
                    'kunjungan' => 'Hanya pasien dengan status terdaftar yang dapat dipanggil.',
                ]);
            }
        } else {
            $visit = (clone $query)
                ->where('status', VisitStatus::Registered->value)
                ->orderBy('no_antrean')
                ->lockForUpdate()
                ->first();

            if ($visit === null) {
                throw ValidationException::withMessages([
                    'kunjungan' => 'Tidak ada pasien dalam antrean hari ini.',
                ]);
            }
        }

        $visit->update(['status' => VisitStatus::InExamination]);

        return $visit;
    }

    /**
     * Finish the examination: complaints, findings, notes, one or more
     * diagnoses and optional actions (BR-12 .. BR-14).
     *
     * @param  array<string, mixed>  $data
     */
    public function complete(User $actor, Visit $visit, array $data): Visit
    {
        $this->ensureDoctorOwnsVisit($actor, $visit);

        if ($visit->status !== VisitStatus::InExamination) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Panggil pasien terlebih dahulu sebelum mencatat hasil pemeriksaan.',
            ]);
        }

        DB::transaction(function () use ($visit, $data): void {
            $this->syncExamination($visit, $data);

            $visit->update(['status' => VisitStatus::Completed]);
        });

        return $visit->refresh()->load(['diagnoses', 'actions.medicalAction']);
    }

    /**
     * Edit the examination of a finished visit ("ubah diagnosis"). Blocked
     * once the bill is closed; cost-affecting changes are blocked once a
     * payment exists.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Visit $visit, array $data): Visit
    {
        $this->ensureDoctorOwnsVisit($actor, $visit);

        if ($visit->status !== VisitStatus::Completed) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Hanya kunjungan yang sudah selesai diperiksa yang dapat diubah.',
            ]);
        }

        $bill = $visit->bill()->first();

        if ($bill !== null && $bill->status === BillStatus::Closed) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Transaksi sudah ditutup. Hasil pemeriksaan tidak dapat diubah.',
            ]);
        }

        $hasPayments = $bill !== null && $bill->payments()->exists();

        if ($hasPayments && $this->actionsChanged($visit, $data['tindakan'] ?? [])) {
            throw ValidationException::withMessages([
                'tindakan' => 'Tindakan tidak dapat diubah karena pembayaran sudah dicatat.',
            ]);
        }

        DB::transaction(function () use ($visit, $data): void {
            $this->syncExamination($visit, $data);
        });

        if ($bill !== null && ! $hasPayments) {
            $this->billing->regenerate($bill);
        }

        return $visit->refresh()->load(['diagnoses', 'actions.medicalAction']);
    }

    /**
     * Whether the doctor account is linked to a doctor record.
     */
    protected function doctorId(User $actor): int
    {
        if ($actor->id_dokter === null) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Akun Anda belum dihubungkan dengan data dokter.',
            ]);
        }

        return $actor->id_dokter;
    }

    /**
     * Doctors may only examine their own visits.
     */
    protected function ensureDoctorOwnsVisit(User $actor, Visit $visit): void
    {
        if ($visit->id_dokter !== $this->doctorId($actor)) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Anda hanya dapat memeriksa pasien pada antrean Anda sendiri.',
            ]);
        }
    }

    /**
     * Replace the diagnoses and actions of the visit with the submitted data.
     *
     * @param  array<string, mixed>  $data
     */
    protected function syncExamination(Visit $visit, array $data): void
    {
        $visit->update([
            'keluhan' => $data['keluhan'],
            'hasil_pemeriksaan' => $data['hasil_pemeriksaan'],
            'catatan_tambahan' => $data['catatan_tambahan'] ?? null,
        ]);

        $visit->diagnoses()->delete();

        foreach ($data['diagnoses'] as $item) {
            /** @var Diagnosis $diagnosis */
            $diagnosis = Diagnosis::query()->findOrFail($item['id_diagnosis']);

            VisitDiagnosis::query()->create([
                'id_kunjungan' => $visit->id,
                'id_diagnosis' => $diagnosis->id,
                'kode_diagnosis' => $diagnosis->kode_diagnosis,
                'nama_diagnosis' => $diagnosis->nama_diagnosis,
            ]);
        }

        $visit->actions()->delete();

        foreach ($data['tindakan'] ?? [] as $tindakan) {
            /** @var MedicalAction $action */
            $action = MedicalAction::query()->findOrFail($tindakan['id_tindakan']);
            $jumlah = (int) $tindakan['jumlah'];

            VisitAction::query()->create([
                'id_kunjungan' => $visit->id,
                'id_tindakan' => $action->id,
                'jumlah' => $jumlah,
                'biaya' => $action->tarif * $jumlah,
            ]);
        }
    }

    /**
     * Whether the submitted actions differ from the ones already recorded.
     *
     * @param  array<int, array<string, mixed>>  $submitted
     */
    protected function actionsChanged(Visit $visit, array $submitted): bool
    {
        $current = $visit->actions()
            ->get()
            ->map(fn (VisitAction $action): string => "{$action->id_tindakan}:{$action->jumlah}")
            ->sort()
            ->values()
            ->all();

        $next = collect($submitted)
            ->map(fn (array $tindakan): string => "{$tindakan['id_tindakan']}:{$tindakan['jumlah']}")
            ->sort()
            ->values()
            ->all();

        return $current !== $next;
    }
}
