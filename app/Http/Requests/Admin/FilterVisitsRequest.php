<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use App\Enums\VisitStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterVisitsRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(array_column(VisitStatus::cases(), 'value'))],
            'id_dokter' => ['nullable', 'integer', Rule::exists('dokter', 'id')],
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
            'q.max' => 'Kata pencarian tidak boleh lebih dari 50 karakter.',
            'tanggal.date_format' => 'Tanggal harus dalam format YYYY-MM-DD.',
            'status.in' => 'Status kunjungan tidak valid.',
            'id_dokter.exists' => 'Dokter tidak ditemukan.',
        ];
    }
}
