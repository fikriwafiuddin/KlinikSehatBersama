<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicSettingsRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'biaya_pendaftaran' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    /**
     * Get the Indonesian error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'biaya_pendaftaran.required' => 'Kolom biaya pendaftaran harus diisi.',
            'biaya_pendaftaran.integer' => 'Biaya pendaftaran harus berupa angka.',
            'biaya_pendaftaran.min' => 'Biaya pendaftaran tidak boleh negatif.',
            'biaya_pendaftaran.max' => 'Biaya pendaftaran maksimal Rp10.000.000.',
        ];
    }
}
