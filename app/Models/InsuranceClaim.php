<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use Carbon\CarbonImmutable;
use Database\Factories\InsuranceClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_pembayaran
 * @property int $id_polis
 * @property int $jumlah_diajukan
 * @property int|null $jumlah_disetujui
 * @property ClaimStatus $status
 * @property string|null $catatan
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_pembayaran', 'id_polis', 'jumlah_diajukan', 'jumlah_disetujui', 'status', 'catatan'])]
class InsuranceClaim extends Model
{
    /** @use HasFactory<InsuranceClaimFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'klaim_asuransi';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_pembayaran' => 'integer',
            'id_polis' => 'integer',
            'jumlah_diajukan' => 'integer',
            'jumlah_disetujui' => 'integer',
            'status' => ClaimStatus::class,
        ];
    }

    /**
     * The insurance payment the claim belongs to.
     *
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'id_pembayaran');
    }

    /**
     * The policy the claim was submitted under.
     *
     * @return BelongsTo<InsurancePolicy, $this>
     */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(InsurancePolicy::class, 'id_polis');
    }
}
