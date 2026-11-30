<?php

namespace App\Http\Requests\Admin;

use App\Models\Medicine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateMedicineRequest extends StoreMedicineRequest
{
    /**
     * Same rules as creation, but the code may stay the same for this medicine.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Medicine $medicine */
        $medicine = $this->route('medicine');

        return array_merge(parent::rules(), [
            'kode_obat' => ['required', 'string', 'max:20', Rule::unique('obat', 'kode_obat')->ignore($medicine)],
        ]);
    }
}
