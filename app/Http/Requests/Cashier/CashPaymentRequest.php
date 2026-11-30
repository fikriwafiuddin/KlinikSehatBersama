<?php

namespace App\Http\Requests\Cashier;

use App\Concerns\AuthorizesCashier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CashPaymentRequest extends FormRequest
{
    use AuthorizesCashier;

    /**
     * The exact amount is checked by the service against the remaining balance.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000000'],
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
            'jumlah.required' => 'Jumlah pembayaran harus diisi.',
            'jumlah.integer' => 'Jumlah pembayaran harus berupa angka.',
            'jumlah.min' => 'Jumlah pembayaran minimal Rp1.',
            'jumlah.max' => 'Jumlah pembayaran maksimal Rp100.000.000.',
        ];
    }
}
