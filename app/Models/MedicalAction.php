<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\MedicalActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $kode_tindakan
 * @property string $nama_tindakan
 * @property int $tarif
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['kode_tindakan', 'nama_tindakan', 'tarif'])]
class MedicalAction extends Model
{
    /** @use HasFactory<MedicalActionFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tindakan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif' => 'integer',
        ];
    }

    /**
     * Visits on which the action was performed.
     *
     * @return HasMany<VisitAction, $this>
     */
    public function visitActions(): HasMany
    {
        return $this->hasMany(VisitAction::class, 'id_tindakan');
    }
}
