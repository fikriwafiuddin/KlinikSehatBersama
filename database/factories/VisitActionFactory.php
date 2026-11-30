<?php

namespace Database\Factories;

use App\Models\MedicalAction;
use App\Models\Visit;
use App\Models\VisitAction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitAction>
 */
class VisitActionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<VisitAction>
     */
    protected $model = VisitAction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_kunjungan' => Visit::factory(),
            'id_tindakan' => MedicalAction::factory(),
            'jumlah' => 1,
            'biaya' => 20000,
        ];
    }

    /**
     * Perform the action the given number of times with the matching cost.
     */
    public function forAction(MedicalAction $action, int $jumlah = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'id_tindakan' => $action->id,
            'jumlah' => $jumlah,
            'biaya' => $action->tarif * $jumlah,
        ]);
    }
}
