<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Doctor>
     */
    protected $model = Doctor::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'dr. '.fake()->name(),
            'spesialisasi' => fake()->randomElement(['Umum', 'Anak', 'Gigi', 'Penyakit Dalam']),
            'biaya_pemeriksaan' => 75000,
        ];
    }
}
