<?php

namespace Database\Factories;

use App\Enums\VisitStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Visit>
     */
    protected $model = Visit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pasien' => Patient::factory(),
            'id_dokter' => Doctor::factory(),
            'tanggal' => today(),
            'no_antrean' => 1,
            'status' => VisitStatus::Registered->value,
        ];
    }

    /**
     * Leave the visit waiting in the queue (default state).
     */
    public function registered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Registered->value,
        ]);
    }

    /**
     * Mark the visit as currently being examined.
     */
    public function inExamination(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::InExamination->value,
        ]);
    }

    /**
     * Mark the visit as finished with examination notes.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Completed->value,
            'keluhan' => 'Demam dan sakit kepala sejak dua hari lalu.',
            'hasil_pemeriksaan' => 'Suhu 38,5°C, tenggorokan memerah.',
        ]);
    }

    /**
     * Mark the visit as cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VisitStatus::Cancelled->value,
            'alasan_pembatalan' => 'Pasien membatalkan pendaftaran.',
        ]);
    }
}
