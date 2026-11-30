<?php

namespace App\Http\Requests\Doctor;

use App\Concerns\AuthorizesDoctor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrescriptionRequest extends FormRequest
{
    use AuthorizesDoctor;

    /**
     * A prescription needs at least one medicine with a quantity and dosage.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_obat' => ['required', 'integer', Rule::exists('obat', 'id')],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.aturan_pakai' => ['required', 'string', 'max:100'],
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
            'items.required' => 'Minimal satu obat harus diresepkan.',
            'items.min' => 'Minimal satu obat harus diresepkan.',
            'items.*.id_obat.required' => 'Pilih obat.',
            'items.*.id_obat.exists' => 'Obat tidak ditemukan.',
            'items.*.jumlah.required' => 'Jumlah obat harus diisi.',
            'items.*.jumlah.min' => 'Jumlah obat minimal 1.',
            'items.*.jumlah.max' => 'Jumlah obat maksimal 100.',
            'items.*.aturan_pakai.required' => 'Aturan pakai harus diisi.',
            'items.*.aturan_pakai.max' => 'Aturan pakai tidak boleh lebih dari 100 karakter.',
        ];
    }
}
