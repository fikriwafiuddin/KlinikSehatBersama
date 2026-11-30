<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateExaminationRequest extends CompleteExaminationRequest
{
    /**
     * The rules are identical to completing the examination.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
