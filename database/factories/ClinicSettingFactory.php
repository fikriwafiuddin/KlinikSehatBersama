<?php

namespace Database\Factories;

use App\Models\ClinicSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClinicSetting>
 */
class ClinicSettingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<ClinicSetting>
     */
    protected $model = ClinicSetting::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kunci' => ClinicSetting::REGISTRATION_FEE,
            'nilai' => '50000',
        ];
    }

    /**
     * Define an arbitrary setting.
     */
    public function forKey(string $kunci, string $nilai): static
    {
        return $this->state(fn (array $attributes) => [
            'kunci' => $kunci,
            'nilai' => $nilai,
        ]);
    }
}
