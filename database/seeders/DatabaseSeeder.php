<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $staff = $this->seedStaffAccounts();

        $this->callWith(ClinicSeeder::class, ['staff' => $staff]);
    }

    /**
     * Create one account per role so every part of the clinic flow can be
     * reviewed. All accounts use the password "password".
     *
     * @return array<string, User>
     */
    protected function seedStaffAccounts(): array
    {
        $doctor = Doctor::firstOrCreate(
            ['nama' => 'dr. Ahmad Suryadi'],
            ['spesialisasi' => 'Umum', 'biaya_pemeriksaan' => 75000],
        );

        $accounts = [
            'test' => [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'peran' => null,
                'id_dokter' => null,
            ],
            'admin' => [
                'name' => 'Admin Klinik',
                'email' => 'admin@klinik.test',
                'peran' => UserRole::Admin,
                'id_dokter' => null,
            ],
            'doctor' => [
                'name' => 'Dokter Klinik',
                'email' => 'dokter@klinik.test',
                'peran' => UserRole::Doctor,
                'id_dokter' => $doctor->id,
            ],
            'cashier' => [
                'name' => 'Kasir Klinik',
                'email' => 'kasir@klinik.test',
                'peran' => UserRole::Cashier,
                'id_dokter' => null,
            ],
        ];

        $users = [];

        foreach ($accounts as $key => $attributes) {
            $users[$key] = User::firstOrCreate(
                ['email' => $attributes['email']],
                [
                    ...$attributes,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
        }

        return $users;
    }
}
