<?php

namespace App\Http\Requests\Admin;

use App\Models\Diagnosis;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateDiagnosisRequest extends StoreDiagnosisRequest
{
    /**
     * Same rules as creation, but the code may stay the same for this diagnosis.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Diagnosis $diagnosis */
        $diagnosis = $this->route('diagnosis');

        return array_merge(parent::rules(), [
            'kode_diagnosis' => ['required', 'string', 'max:20', Rule::unique('diagnosis', 'kode_diagnosis')->ignore($diagnosis)],
        ]);
    }
}

