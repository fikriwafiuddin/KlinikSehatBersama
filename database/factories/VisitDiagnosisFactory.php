<?php

namespace Database\Factories;

use App\Models\Visit;
use App\Models\VisitDiagnosis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitDiagnosis>
 */
class VisitDiagnosisFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<VisitDiagnosis>
     */
    protected $model = VisitDiagnosis::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$kode, $nama] = fake()->randomElement([
            ['J00', 'Common cold (influenza)'],
            ['J02', 'Faringitis akut'],
            ['K29', 'Gastritis'],
            ['M54', 'Dorsalgia (nyeri punggung)'],
            ['E11', 'Diabetes melitus tipe 2'],
            ['A91', 'Demam berdarah dengue'],
        ]);

        return [
            'id_kunjungan' => Visit::factory(),
            'kode_diagnosis' => $kode,
            'nama_diagnosis' => $nama,
        ];
    }
}
