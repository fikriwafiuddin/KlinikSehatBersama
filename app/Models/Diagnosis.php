<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DiagnosisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $kode_diagnosis
 * @property string $nama_diagnosis
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['kode_diagnosis', 'nama_diagnosis'])]
class Diagnosis extends Model
{
    /** @use HasFactory<DiagnosisFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'diagnosis';

    /**
     * Visits where this diagnosis was recorded.
     *
     * @return HasMany<VisitDiagnosis, $this>
     */
    public function visitDiagnoses(): HasMany
    {
        return $this->hasMany(VisitDiagnosis::class, 'id_diagnosis');
    }
}
