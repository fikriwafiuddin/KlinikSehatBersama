<?php

namespace Database\Factories;

use App\Models\MedicalAction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalAction>
 */
class MedicalActionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<MedicalAction>
     */
    protected $model = MedicalAction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_tindakan' => 'TD-'.fake()->unique()->numerify('###'),
            'nama_tindakan' => fake()->randomElement(['Suntik', 'Perban balut', 'Nebulizer', 'EKG', 'Pemasangan infus']),
            'tarif' => fake()->randomElement([15000, 20000, 40000, 100000]),
        ];
    }
}
