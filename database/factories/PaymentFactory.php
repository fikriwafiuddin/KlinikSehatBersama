<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Payment>
     */
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_tagihan' => Bill::factory(),
            'metode' => PaymentMethod::Cash->value,
            'jumlah' => 0,
            'status' => PaymentStatus::Paid->value,
        ];
    }

    /**
     * Record an insurance payment waiting for a claim decision.
     */
    public function insurance(int $jumlah): static
    {
        return $this->state(fn (array $attributes) => [
            'metode' => PaymentMethod::Insurance->value,
            'jumlah' => $jumlah,
            'status' => PaymentStatus::WaitingClaim->value,
        ]);
    }
}
