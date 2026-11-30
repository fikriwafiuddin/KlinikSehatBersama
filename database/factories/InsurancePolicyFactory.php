<?php

namespace Database\Factories;

use App\Models\InsurancePolicy;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InsurancePolicy>
 */
class InsurancePolicyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<InsurancePolicy>
     */
    protected $model = InsurancePolicy::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pasien' => Patient::factory(),
            'no_polis' => 'POL-'.fake()->unique()->numerify('######'),
            'perusahaan' => fake()->randomElement(['Asuransi Sehat Nusantara', 'Mandiri Health', 'BPJS Kesehatan']),
            'persen_tanggungan' => fake()->randomElement([60, 70, 80, 100]),
        ];
    }
}
