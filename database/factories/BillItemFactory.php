<?php

namespace Database\Factories;

use App\Enums\BillItemType;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\BillItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillItem>
 */
class BillItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<BillItem>
     */
    protected $model = BillItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_tagihan' => Bill::factory(),
            'jenis_biaya' => BillItemType::Registration->value,
            'nama_biaya' => BillItemType::Registration->label(),
            'referensi_tipe' => null,
            'referensi_id' => null,
            'nominal' => 50000,
            'ditanggung_asuransi' => 0,
            'ditanggung_pasien' => 50000,
            'status_bayar' => PaymentStatus::Unpaid->value,
        ];
    }

    /**
     * Create a line of the given type with the given amount.
     */
    public function forType(BillItemType $type, int $nominal, ?string $nama = null): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis_biaya' => $type->value,
            'nama_biaya' => $nama ?? $type->label(),
            'nominal' => $nominal,
            'ditanggung_pasien' => $nominal,
        ]);
    }
}
