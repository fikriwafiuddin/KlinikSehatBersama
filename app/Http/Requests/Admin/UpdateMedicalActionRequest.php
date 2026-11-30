<?php

namespace App\Http\Requests\Admin;

use App\Models\MedicalAction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateMedicalActionRequest extends StoreMedicalActionRequest
{
    /**
     * Same rules as creation, but the code may stay the same for this action.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var MedicalAction $action */
        $action = $this->route('action');

        return array_merge(parent::rules(), [
            'kode_tindakan' => ['required', 'string', 'max:20', Rule::unique('tindakan', 'kode_tindakan')->ignore($action)],
        ]);
    }
}
