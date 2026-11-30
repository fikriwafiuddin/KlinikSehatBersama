<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SearchPatientRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * Query parameters accepted by the registration page.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nik' => ['nullable', 'digits:16'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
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
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'tanggal.date_format' => 'Tanggal harus dalam format YYYY-MM-DD.',
        ];
    }
}
