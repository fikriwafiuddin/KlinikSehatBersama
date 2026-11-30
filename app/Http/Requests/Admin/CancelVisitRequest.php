<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CancelVisitRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * A cancellation reason is required so the rejection can be explained
     * to the patient (BR-11).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'alasan_pembatalan' => ['required', 'string', 'max:255'],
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
            'alasan_pembatalan.required' => 'Alasan pembatalan harus diisi.',
            'alasan_pembatalan.max' => 'Alasan pembatalan tidak boleh lebih dari 255 karakter.',
        ];
    }
}
