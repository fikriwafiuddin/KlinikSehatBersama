<?php

namespace Database\Factories;

use App\Models\Diagnosis;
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
            'id_diagnosis' => null,
            'kode_diagnosis' => $kode,
            'nama_diagnosis' => $nama,
        ];
    }

    /**
     * Link the visit diagnosis to a master diagnosis record.
     */
    public function forDiagnosis(Diagnosis $diagnosis): static
    {
        return $this->state(fn (array $attributes) => [
            'id_diagnosis' => $diagnosis->id,
            'kode_diagnosis' => $diagnosis->kode_diagnosis,
            'nama_diagnosis' => $diagnosis->nama_diagnosis,
        ]);
    }
}
