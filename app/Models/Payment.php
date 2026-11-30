<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $id_tagihan
 * @property PaymentMethod $metode
 * @property int $jumlah
 * @property PaymentStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['id_tagihan', 'metode', 'jumlah', 'status'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pembayaran';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_tagihan' => 'integer',
            'metode' => PaymentMethod::class,
            'jumlah' => 'integer',
            'status' => PaymentStatus::class,
        ];
    }

    /**
     * The bill the payment settles.
     *
     * @return BelongsTo<Bill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'id_tagihan');
    }

    /**
     * The insurance claim attached to the payment, if the method is insurance.
     *
     * @return HasOne<InsuranceClaim, $this>
     */
    public function claim(): HasOne
    {
        return $this->hasOne(InsuranceClaim::class, 'id_pembayaran');
    }
}
