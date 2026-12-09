<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDiagnosisRequest extends FormRequest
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
            'kode_diagnosis' => ['required', 'string', 'max:20', Rule::unique('diagnosis', 'kode_diagnosis')],
            'nama_diagnosis' => ['required', 'string', 'max:150'],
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
            'kode_diagnosis.required' => 'Kolom kode diagnosis harus diisi.',
            'kode_diagnosis.max' => 'Kode diagnosis tidak boleh lebih dari 20 karakter.',
            'kode_diagnosis.unique' => 'Kode diagnosis sudah terdaftar.',

            'nama_diagnosis.required' => 'Kolom nama diagnosis harus diisi.',
            'nama_diagnosis.max' => 'Nama diagnosis tidak boleh lebih dari 150 karakter.',
        ];
    }
}

