<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\VisitDiagnosisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_kunjungan
 * @property int|null $id_diagnosis
 * @property string $kode_diagnosis
 * @property string $nama_diagnosis
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_kunjungan', 'id_diagnosis', 'kode_diagnosis', 'nama_diagnosis'])]
class VisitDiagnosis extends Model
{
    /** @use HasFactory<VisitDiagnosisFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'diagnosis_kunjungan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_kunjungan' => 'integer',
            'id_diagnosis' => 'integer',
        ];
    }

    /**
     * The visit the diagnosis belongs to.
     *
     * @return BelongsTo<Visit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_kunjungan');
    }

    /**
     * The master diagnosis record.
     *
     * @return BelongsTo<Diagnosis, $this>
     */
    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class, 'id_diagnosis');
    }
}
