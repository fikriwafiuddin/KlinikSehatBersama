<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Doctor;
use App\Models\DoctorAttendance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DoctorAttendance>
 */
class DoctorAttendanceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<DoctorAttendance>
     */
    protected $model = DoctorAttendance::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_dokter' => Doctor::factory(),
            'tanggal' => today(),
            'status' => AttendanceStatus::Present->value,
        ];
    }

    /**
     * Mark the doctor as absent.
     */
    public function absent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AttendanceStatus::Absent->value,
        ]);
    }
}
