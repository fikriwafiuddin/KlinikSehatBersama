<?php

namespace Database\Factories;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Medicine>
     */
    protected $model = Medicine::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_obat' => 'OB-'.fake()->unique()->numerify('###'),
            'nama_obat' => fake()->randomElement([
                'Paracetamol 500 mg',
                'Amoxicillin 500 mg',
                'Vitamin C 500 mg',
                'OBH Sirup 100 ml',
                'Antasida Doen 10 mg',
                'Loratadine 10 mg',
            ]),
            'harga_obat' => fake()->randomElement([5000, 12000, 25000]),
            'stok' => fake()->numberBetween(1, 100),
        ];
    }

    /**
     * Leave the medicine out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => 0,
        ]);
    }
}
