<?php

namespace App\Http\Requests\Admin;

use App\Models\Patient;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends StorePatientRequest
{
    /**
     * Same rules as creation, but the NIK may stay the same for this patient.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Patient $patient */
        $patient = $this->route('patient');

        return array_merge(parent::rules(), [
            'nik' => ['required', 'digits:16', Rule::unique('pasien', 'nik')->ignore($patient)],
        ]);
    }
}
