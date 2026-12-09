<?php

namespace Database\Seeders;

use App\Enums\DayOfWeek;
use App\Enums\UserRole;
use App\Models\ClinicSetting;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\InsurancePolicy;
use App\Models\MedicalAction;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PracticeSchedule;
use App\Models\User;
use App\Models\Visit;
use App\Services\BillingService;
use App\Services\ExaminationService;
use App\Services\PaymentService;
use App\Services\PrescriptionService;
use App\Services\RegistrationService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Throwable;

class ClinicSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo data used to review the whole clinic flow: master data plus a
     * set of today's visits in every state, created through the real
     * services so the business rules are respected. Master records are
     * keyed by unique columns so the seeder can be run repeatedly.
     *
     * @param  array<string, User>  $staff
     */
    public function run(array $staff = []): void
    {
        $this->seedSettings();
        $doctors = $this->seedDoctors();
        $this->seedPatients();
        $this->seedMedicines();
        $this->seedMedicalActions();
        $this->seedDiagnoses();
        $this->seedTodaysVisits();

        $this->command?->info('Clinic demo data seeded: '.count($doctors).' doctors, '.Visit::count().' visits.');
    }

    /**
     * @return array<string, Doctor>
     */
    protected function seedDoctors(): array
    {
        $doctors = [
            'ahmad' => ['nama' => 'dr. Ahmad Suryadi', 'spesialisasi' => 'Umum', 'biaya_pemeriksaan' => 75000],
            'siti' => ['nama' => 'dr. Siti Rahma', 'spesialisasi' => 'Anak', 'biaya_pemeriksaan' => 90000],
            'budi' => ['nama' => 'drg. Budi Hartono', 'spesialisasi' => 'Gigi', 'biaya_pemeriksaan' => 120000],
        ];

        $schedules = [
            'ahmad' => [
                [DayOfWeek::Monday, '08:00', '12:00'],
                [DayOfWeek::Tuesday, '08:00', '12:00'],
                [DayOfWeek::Wednesday, '08:00', '12:00'],
                [DayOfWeek::Thursday, '08:00', '12:00'],
                [DayOfWeek::Friday, '08:00', '12:00'],
                [DayOfWeek::Saturday, '09:00', '12:00'],
            ],
            'siti' => [
                [DayOfWeek::Monday, '14:00', '18:00'],
                [DayOfWeek::Tuesday, '08:00', '12:00'],
                [DayOfWeek::Wednesday, '14:00', '18:00'],
                [DayOfWeek::Thursday, '08:00', '12:00'],
                [DayOfWeek::Friday, '14:00', '18:00'],
            ],
            'budi' => [
                [DayOfWeek::Tuesday, '09:00', '14:00'],
                [DayOfWeek::Thursday, '09:00', '14:00'],
                [DayOfWeek::Saturday, '09:00', '14:00'],
                [DayOfWeek::Sunday, '09:00', '13:00'],
            ],
        ];

        $result = [];

        foreach ($doctors as $key => $attributes) {
            $doctor = Doctor::firstOrCreate(['nama' => $attributes['nama']], $attributes);

            foreach ($schedules[$key] as [$hari, $jamMulai, $jamSelesai]) {
                PracticeSchedule::firstOrCreate(
                    ['id_dokter' => $doctor->id, 'hari' => $hari->value],
                    ['jam_mulai' => $jamMulai, 'jam_selesai' => $jamSelesai],
                );
            }

            $result[$key] = $doctor;
        }

        return $result;
    }

    protected function seedPatients(): void
    {
        $patients = [
            ['nik' => '3200000000000001', 'nama' => 'Budi Santoso', 'tanggal_lahir' => '1985-03-12', 'no_tlp' => '081234567801', 'alamat' => 'Jl. Merdeka No. 12, Kediri'],
            ['nik' => '3200000000000002', 'nama' => 'Siti Aminah', 'tanggal_lahir' => '1990-07-25', 'no_tlp' => '081234567802', 'alamat' => 'Jl. Dharmahusada No. 5, Kediri'],
            ['nik' => '3200000000000003', 'nama' => 'Agus Wijaya', 'tanggal_lahir' => '1978-01-30', 'no_tlp' => '081234567803', 'alamat' => 'Jl. Basuki Rahmat No. 20, Kediri'],
            ['nik' => '3200000000000004', 'nama' => 'Dewi Lestari', 'tanggal_lahir' => '1995-11-05', 'no_tlp' => '081234567804', 'alamat' => 'Perum Griya Asri Blok C2, Kediri'],
            ['nik' => '3200000000000005', 'nama' => 'Rudi Hermawan', 'tanggal_lahir' => '1968-09-18', 'no_tlp' => '081234567805', 'alamat' => 'Jl. Pattimura No. 8, Kediri'],
            ['nik' => '3200000000000006', 'nama' => 'Nurul Hidayah', 'tanggal_lahir' => '2001-04-22', 'no_tlp' => '081234567806', 'alamat' => 'Jl. Cendana No. 3, Kediri'],
            ['nik' => '3200000000000007', 'nama' => 'Joko Prasetyo', 'tanggal_lahir' => '1982-08-09', 'no_tlp' => '081234567807', 'alamat' => 'Jl. Semampir Kidul No. 45, Kediri'],
            ['nik' => '3200000000000008', 'nama' => 'Maya Anggraini', 'tanggal_lahir' => '1993-02-14', 'no_tlp' => '081234567808', 'alamat' => 'Jl. Brawijaya No. 17, Kediri'],
            ['nik' => '3200000000000009', 'nama' => 'Hendra Gunawan', 'tanggal_lahir' => '1975-12-03', 'no_tlp' => '081234567809', 'alamat' => 'Jl. Tumenggung Suryo No. 9, Kediri'],
            ['nik' => '3200000000000010', 'nama' => 'Ratna Sari', 'tanggal_lahir' => '1988-06-27', 'no_tlp' => '081234567810', 'alamat' => 'Jl. Kapt. Tendean No. 2, Kediri'],
        ];

        foreach ($patients as $attributes) {
            Patient::firstOrCreate(['nik' => $attributes['nik']], $attributes);
        }

        $policies = [
            ['no_polis' => 'POL-000101', 'nik' => '3200000000000001', 'perusahaan' => 'Asuransi Sehat Nusantara', 'persen_tanggungan' => 80],
            ['no_polis' => 'POL-000201', 'nik' => '3200000000000002', 'perusahaan' => 'Mandiri Health', 'persen_tanggungan' => 60],
            ['no_polis' => 'POL-000202', 'nik' => '3200000000000002', 'perusahaan' => 'BPJS Kesehatan', 'persen_tanggungan' => 100],
            ['no_polis' => 'POL-000301', 'nik' => '3200000000000003', 'perusahaan' => 'BPJS Kesehatan', 'persen_tanggungan' => 100],
        ];

        foreach ($policies as $policy) {
            $idPasien = Patient::where('nik', $policy['nik'])->value('id');

            InsurancePolicy::firstOrCreate(
                ['no_polis' => $policy['no_polis']],
                ['id_pasien' => $idPasien, 'perusahaan' => $policy['perusahaan'], 'persen_tanggungan' => $policy['persen_tanggungan']],
            );
        }
    }

    protected function seedMedicines(): void
    {
        $medicines = [
            ['kode_obat' => 'OB-001', 'nama_obat' => 'Paracetamol 500 mg', 'harga_obat' => 5000, 'stok' => 120],
            ['kode_obat' => 'OB-002', 'nama_obat' => 'Amoxicillin 500 mg', 'harga_obat' => 12000, 'stok' => 60],
            ['kode_obat' => 'OB-003', 'nama_obat' => 'Vitamin C 500 mg', 'harga_obat' => 3000, 'stok' => 0],
            ['kode_obat' => 'OB-004', 'nama_obat' => 'OBH Sirup 100 ml', 'harga_obat' => 18000, 'stok' => 25],
            ['kode_obat' => 'OB-005', 'nama_obat' => 'Antasida Doen 10 mg', 'harga_obat' => 7000, 'stok' => 40],
            ['kode_obat' => 'OB-006', 'nama_obat' => 'Loratadine 10 mg', 'harga_obat' => 9000, 'stok' => 15],
        ];

        foreach ($medicines as $attributes) {
            Medicine::firstOrCreate(['kode_obat' => $attributes['kode_obat']], $attributes);
        }
    }

    protected function seedMedicalActions(): void
    {
        $actions = [
            ['kode_tindakan' => 'TD-001', 'nama_tindakan' => 'Suntik', 'tarif' => 20000],
            ['kode_tindakan' => 'TD-002', 'nama_tindakan' => 'Perban balut', 'tarif' => 15000],
            ['kode_tindakan' => 'TD-003', 'nama_tindakan' => 'Nebulizer', 'tarif' => 40000],
            ['kode_tindakan' => 'TD-004', 'nama_tindakan' => 'Cabut gigi', 'tarif' => 300000],
            ['kode_tindakan' => 'TD-005', 'nama_tindakan' => 'EKG', 'tarif' => 100000],
        ];

        foreach ($actions as $attributes) {
            MedicalAction::firstOrCreate(['kode_tindakan' => $attributes['kode_tindakan']], $attributes);
        }
    }

    protected function seedDiagnoses(): void
    {
        $diagnoses = [
            ['kode_diagnosis' => 'J00', 'nama_diagnosis' => 'Common cold (influenza)'],
            ['kode_diagnosis' => 'J02', 'nama_diagnosis' => 'Faringitis akut'],
            ['kode_diagnosis' => 'J18', 'nama_diagnosis' => 'Pneumonia'],
            ['kode_diagnosis' => 'K29', 'nama_diagnosis' => 'Gastritis'],
            ['kode_diagnosis' => 'R50', 'nama_diagnosis' => 'Demam'],
            ['kode_diagnosis' => 'M54', 'nama_diagnosis' => 'Dorsalgia (nyeri punggung)'],
            ['kode_diagnosis' => 'E11', 'nama_diagnosis' => 'Diabetes melitus tipe 2'],
            ['kode_diagnosis' => 'A91', 'nama_diagnosis' => 'Demam berdarah dengue'],
        ];

        foreach ($diagnoses as $attributes) {
            Diagnosis::firstOrCreate(['kode_diagnosis' => $attributes['kode_diagnosis']], $attributes);
        }
    }

    protected function seedSettings(): void
    {
        ClinicSetting::firstOrCreate(
            ['kunci' => ClinicSetting::REGISTRATION_FEE],
            ['nilai' => '50000'],
        );

        ClinicSetting::firstOrCreate(
            ['kunci' => ClinicSetting::CLINIC_NAME],
            ['nilai' => 'Klinik Sehat Bersama'],
        );

        ClinicSetting::firstOrCreate(
            ['kunci' => ClinicSetting::CLINIC_ADDRESS],
            ['nilai' => 'Jl. Soekarno Hatta No. 45, Malang, Jawa Timur'],
        );

        ClinicSetting::firstOrCreate(
            ['kunci' => ClinicSetting::CLINIC_PHONE],
            ['nilai' => '0341-555123'],
        );
    }

    /**
     * Today's visits in every state, created through the services so the
     * queue numbers, examination, prescription, billing, and payment rules
     * are all applied. Skipped when today already has visits.
     */
    protected function seedTodaysVisits(): void
    {
        if (Visit::where('tanggal', today()->toDateString())->exists()) {
            return;
        }

        $today = today()->toDateString();
        $hariIni = DayOfWeek::fromDate(today())->value;

        $scheduled = Doctor::query()
            ->whereHas('schedules', fn ($query) => $query->where('hari', $hariIni))
            ->orderBy('nama')
            ->get();

        if ($scheduled->isEmpty()) {
            $this->command?->warn('No doctor is scheduled today; demo visits were not created.');

            return;
        }

        $main = $scheduled->first();
        $second = $scheduled->get(1) ?? $main;

        $patient = fn (string $nik): Patient => Patient::where('nik', $nik)->firstOrFail();
        $actor = fn (Doctor $doctor): User => new User(['peran' => UserRole::Doctor, 'id_dokter' => $doctor->id]);

        $registrations = app(RegistrationService::class);
        $examinations = app(ExaminationService::class);
        $prescriptions = app(PrescriptionService::class);
        $billing = app(BillingService::class);
        $payments = app(PaymentService::class);

        $examination = fn (string $keluhan, string $hasil, array $diagnoses, array $tindakan = []) => [
            'keluhan' => $keluhan,
            'hasil_pemeriksaan' => $hasil,
            'catatan_tambahan' => 'Kontrol bila keluhan berlanjut.',
            'diagnoses' => $diagnoses,
            'tindakan' => $tindakan,
        ];

        try {
            // Waiting queue on the main doctor.
            foreach (['3200000000000009', '3200000000000010', '3200000000000008'] as $nik) {
                $registrations->register(['id_pasien' => $patient($nik)->id, 'tanggal' => $today, 'id_dokter' => $main->id]);
            }

            // One patient already in the examination room.
            $diperiksa = $registrations->register(['id_pasien' => $patient('3200000000000004')->id, 'tanggal' => $today, 'id_dokter' => $second->id]);
            $examinations->callNext($actor($second), $diperiksa->id);

            // One cancelled registration.
            $dibatalkan = $registrations->register(['id_pasien' => $patient('3200000000000006')->id, 'tanggal' => $today, 'id_dokter' => $main->id]);
            $registrations->cancel($dibatalkan, 'Pasien berhalangan hadir.');

            // Finished examination with a prescription (incl. an out-of-stock medicine), not billed yet.
            $rudi = $registrations->register(['id_pasien' => $patient('3200000000000005')->id, 'tanggal' => $today, 'id_dokter' => $main->id]);
            $examinations->callNext($actor($main), $rudi->id);
            $rudi->refresh();
            $examinations->complete($actor($main), $rudi, $examination(
                'Batuk dan pilek sejak tiga hari lalu.',
                'Tenggorokan memerah, suhu 37,8°C.',
                [['id_diagnosis' => Diagnosis::where('kode_diagnosis', 'J00')->value('id')]],
                [['id_tindakan' => MedicalAction::where('kode_tindakan', 'TD-001')->value('id'), 'jumlah' => 1]],
            ));
            $prescriptions->store($rudi->refresh(), [
                ['id_obat' => Medicine::where('kode_obat', 'OB-001')->value('id'), 'jumlah' => 10, 'aturan_pakai' => '3x1 sehari sesudah makan'],
                ['id_obat' => Medicine::where('kode_obat', 'OB-003')->value('id'), 'jumlah' => 2, 'aturan_pakai' => '1x1 sehari'],
            ]);

            // Finished, billed, waiting for an insurance decision.
            $budi = $registrations->register(['id_pasien' => $patient('3200000000000001')->id, 'tanggal' => $today, 'id_dokter' => $main->id]);
            $examinations->callNext($actor($main), $budi->id);
            $budi->refresh();
            $examinations->complete($actor($main), $budi, $examination(
                'Demam dan sakit kepala sejak dua hari lalu.',
                'Suhu 38,5°C, tenggorokan memerah.',
                [
                    ['id_diagnosis' => Diagnosis::where('kode_diagnosis', 'R50')->value('id')],
                    ['id_diagnosis' => Diagnosis::where('kode_diagnosis', 'J02')->value('id')],
                ],
                [['id_tindakan' => MedicalAction::where('kode_tindakan', 'TD-001')->value('id'), 'jumlah' => 1]],
            ));
            $prescriptions->store($budi->refresh(), [
                ['id_obat' => Medicine::where('kode_obat', 'OB-002')->value('id'), 'jumlah' => 6, 'aturan_pakai' => '3x1 sehari'],
            ]);
            $billBudi = $billing->generate($budi->refresh());
            $payments->submitInsurance($billBudi, InsurancePolicy::where('no_polis', 'POL-000101')->firstOrFail());

            // Finished and billed, no payment yet (cashier chooses cash or insurance).
            $siti = $registrations->register(['id_pasien' => $patient('3200000000000002')->id, 'tanggal' => $today, 'id_dokter' => $main->id]);
            $examinations->callNext($actor($main), $siti->id);
            $siti->refresh();
            $examinations->complete($actor($main), $siti, $examination(
                'Anak menangis dan tarik napas cepat.',
                'Napas 40x/menit, rales di kedua paru.',
                [['id_diagnosis' => Diagnosis::where('kode_diagnosis', 'J18')->value('id')]],
                [['id_tindakan' => MedicalAction::where('kode_tindakan', 'TD-003')->value('id'), 'jumlah' => 1]],
            ));
            $billing->generate($siti->refresh());

            // Finished, paid in cash, and closed.
            $agus = $registrations->register(['id_pasien' => $patient('3200000000000003')->id, 'tanggal' => $today, 'id_dokter' => $main->id]);
            $examinations->callNext($actor($main), $agus->id);
            $agus->refresh();
            $examinations->complete($actor($main), $agus, $examination(
                'Nyeri ulu hati setelah makan.',
                'Epigastrium nyeri tekan, tidak ada ikterus.',
                [['id_diagnosis' => Diagnosis::where('kode_diagnosis', 'K29')->value('id')]],
            ));
            $billAgus = $billing->generate($agus->refresh());
            $payments->payCash($billAgus, $payments->patientRemainder($billAgus));
            $payments->close($billAgus->refresh(), 'Lunas tunai.');
        } catch (Throwable $exception) {
            $this->command?->warn('Demo visits were not fully created: '.$exception->getMessage());
        }
    }
}
