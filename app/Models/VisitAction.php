<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\VisitActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_kunjungan
 * @property int $id_tindakan
 * @property int $jumlah
 * @property int $biaya
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_kunjungan', 'id_tindakan', 'jumlah', 'biaya'])]
class VisitAction extends Model
{
    /** @use HasFactory<VisitActionFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tindakan_kunjungan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_kunjungan' => 'integer',
            'id_tindakan' => 'integer',
            'jumlah' => 'integer',
            'biaya' => 'integer',
        ];
    }

    /**
     * The visit the action was performed on.
     *
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_kunjungan');
    }

    /**
     * The master action record the cost was derived from.
     *
     * @return BelongsTo<MedicalAction, $this>
     */
    public function medicalAction(): BelongsTo
    {
        return $this->belongsTo(MedicalAction::class, 'id_tindakan');
    }
}
