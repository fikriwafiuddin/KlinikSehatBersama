<?php

namespace App\Concerns;

use App\Enums\UserRole;
use App\Models\Prescription;
use App\Models\Visit;

trait AuthorizesDoctor
{
    /**
     * Only doctor accounts may perform this action, and only on their own
     * visits (route model binding of `visit` or `prescription`).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->hasRole(UserRole::Doctor) || $user->id_dokter === null) {
            return false;
        }

        $visit = $this->route('visit');

        if ($visit instanceof Visit) {
            return $visit->id_dokter === $user->id_dokter;
        }

        $prescription = $this->route('prescription');

        if ($prescription instanceof Prescription) {
            return $prescription->visit->id_dokter === $user->id_dokter;
        }

        return true;
    }
}
