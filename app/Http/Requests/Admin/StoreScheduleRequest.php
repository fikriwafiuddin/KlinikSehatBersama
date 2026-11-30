<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * The weekday arrives as a string from the select input; cast it before
     * validation so validated() returns an integer the enum cast accepts.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('hari')) {
            $this->merge(['hari' => (int) $this->input('hari')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hari' => ['required', 'integer', 'between:1,7'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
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
            'hari.required' => 'Hari praktik harus dipilih.',
            'hari.integer' => 'Hari praktik tidak valid.',
            'hari.between' => 'Hari praktik harus antara Senin sampai Minggu.',

            'jam_mulai.required' => 'Jam mulai harus diisi.',
            'jam_mulai.date_format' => 'Jam mulai harus dalam format JJ:MM (contoh 08:00).',

            'jam_selesai.required' => 'Jam selesai harus diisi.',
            'jam_selesai.date_format' => 'Jam selesai harus dalam format JJ:MM (contoh 12:00).',
        ];
    }
}
