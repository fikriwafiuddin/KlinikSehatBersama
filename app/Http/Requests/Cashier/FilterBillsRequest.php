<?php

namespace App\Http\Requests\Cashier;

use App\Concerns\AuthorizesCashier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterBillsRequest extends FormRequest
{
    use AuthorizesCashier;

    /**
     * Query parameters accepted by the bill list.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['belum ditagih', 'terbuka', 'ditutup'])],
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
            'status.in' => 'Status tagihan tidak valid.',
        ];
    }
}
