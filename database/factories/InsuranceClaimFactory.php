<?php

namespace Database\Factories;

use App\Enums\ClaimStatus;
use App\Models\InsuranceClaim;
use App\Models\InsurancePolicy;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InsuranceClaim>
 */
class InsuranceClaimFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<InsuranceClaim>
     */
    protected $model = InsuranceClaim::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pembayaran' => Payment::factory(),
            'id_polis' => InsurancePolicy::factory(),
            'jumlah_diajukan' => 0,
            'jumlah_disetujui' => null,
            'status' => ClaimStatus::Submitted->value,
        ];
    }
}
