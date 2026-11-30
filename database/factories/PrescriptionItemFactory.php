<?php

namespace Database\Factories;

use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrescriptionItem>
 */
class PrescriptionItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<PrescriptionItem>
     */
    protected $model = PrescriptionItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_resep' => Prescription::factory(),
            'id_obat' => Medicine::factory(),
            'jumlah' => 1,
            'aturan_pakai' => '3x1 sehari sesudah makan',
            'harga_obat' => 5000,
            'stok_cukup' => true,
        ];
    }
}
