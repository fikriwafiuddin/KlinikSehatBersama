<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\PatientTransfer;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PatientTransfer>
 */
class PatientTransferFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<PatientTransfer>
     */
    protected $model = PatientTransfer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_kunjungan' => Visit::factory(),
            'id_dokter_asal' => Doctor::factory(),
            'id_dokter_tujuan' => Doctor::factory(),
            'waktu' => now(),
            'alasan' => 'Dokter tidak hadir.',
        ];
    }
}
