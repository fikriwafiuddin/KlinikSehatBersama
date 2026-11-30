<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdatePrescriptionRequest extends StorePrescriptionRequest
{
    /**
     * The rules are identical to creating a prescription.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
