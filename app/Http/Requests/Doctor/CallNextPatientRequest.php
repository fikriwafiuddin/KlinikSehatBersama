<?php

namespace App\Http\Requests\Doctor;

use App\Concerns\AuthorizesDoctor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CallNextPatientRequest extends FormRequest
{
    use AuthorizesDoctor;

    /**
     * The next patient is chosen automatically unless a specific visit is given.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_kunjungan' => ['nullable', 'integer', Rule::exists('kunjungan', 'id')],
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
            'id_kunjungan.integer' => 'Data kunjungan tidak valid.',
            'id_kunjungan.exists' => 'Kunjungan tidak ditemukan.',
        ];
    }
}
