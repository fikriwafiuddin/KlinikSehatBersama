<?php

namespace Database\Factories;

use App\Enums\DayOfWeek;
use App\Models\Doctor;
use App\Models\PracticeSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PracticeSchedule>
 */
class PracticeScheduleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<PracticeSchedule>
     */
    protected $model = PracticeSchedule::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_dokter' => Doctor::factory(),
            'hari' => fake()->randomElement(DayOfWeek::cases())->value,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ];
    }

    /**
     * Schedule the practice on a specific day of the week.
     */
    public function forDay(DayOfWeek $day): static
    {
        return $this->state(fn (array $attributes) => [
            'hari' => $day->value,
        ]);
    }
}
