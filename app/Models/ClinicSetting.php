<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ClinicSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kunci
 * @property string $nilai
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['kunci', 'nilai'])]
class ClinicSetting extends Model
{
    /** @use HasFactory<ClinicSettingFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pengaturan';

    /**
     * Setting key for the registration fee (biaya pendaftaran) in IDR.
     *
     * @var string
     */
    public const REGISTRATION_FEE = 'biaya_pendaftaran';

    /**
     * Setting keys for the clinic identity printed on documents.
     *
     * @var string
     */
    public const CLINIC_NAME = 'nama_klinik';

    public const CLINIC_ADDRESS = 'alamat_klinik';

    public const CLINIC_PHONE = 'telepon_klinik';
}
