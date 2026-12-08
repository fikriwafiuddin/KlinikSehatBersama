<?php

namespace App\Services;

use App\Models\ClinicSetting;

class ClinicSettingService
{
    /**
     * Get a setting value, falling back to the given default.
     */
    public function get(string $key, string $default = ''): string
    {
        $value = ClinicSetting::query()->where('kunci', $key)->value('nilai');

        return $value ?? $default;
    }

    /**
     * Get a setting value as an integer.
     */
    public function getInt(string $key, int $default = 0): int
    {
        $value = $this->get($key, (string) $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * Store a setting value.
     */
    public function set(string $key, string $value): ClinicSetting
    {
        /** @var ClinicSetting */
        return ClinicSetting::query()->updateOrCreate(
            ['kunci' => $key],
            ['nilai' => $value],
        );
    }

    /**
     * Registration fee (biaya pendaftaran) charged for every visit.
     */
    public function registrationFee(): int
    {
        return $this->getInt(ClinicSetting::REGISTRATION_FEE, 0);
    }

    /**
     * Clinic name shown on printed documents.
     */
    public function clinicName(): string
    {
        return $this->get(ClinicSetting::CLINIC_NAME, config('app.name'));
    }

    /**
     * Clinic address shown on printed documents.
     */
    public function clinicAddress(): string
    {
        return $this->get(ClinicSetting::CLINIC_ADDRESS);
    }

    /**
     * Clinic phone number shown on printed documents.
     */
    public function clinicPhone(): string
    {
        return $this->get(ClinicSetting::CLINIC_PHONE);
    }
}
