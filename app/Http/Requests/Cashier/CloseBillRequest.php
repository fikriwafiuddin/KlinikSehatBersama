<?php

namespace App\Http\Requests\Cashier;

use App\Concerns\AuthorizesCashier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloseBillRequest extends FormRequest
{
    use AuthorizesCashier;

    /**
     * A closing note is optional; the service checks that no claim is pending.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catatan' => ['nullable', 'string', 'max:255'],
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
            'catatan.max' => 'Catatan tidak boleh lebih dari 255 karakter.',
        ];
    }
}
