<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInsurancePolicyRequest extends FormRequest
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
            'no_polis' => ['required', 'string', 'max:50', Rule::unique('polis_asuransi', 'no_polis')],
            'perusahaan' => ['required', 'string', 'max:100'],
            'persen_tanggungan' => ['required', 'integer', 'min:0', 'max:100'],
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
            'no_polis.required' => 'Kolom nomor polis harus diisi.',
            'no_polis.max' => 'Nomor polis tidak boleh lebih dari 50 karakter.',
            'no_polis.unique' => 'Nomor polis sudah terdaftar.',

            'perusahaan.required' => 'Kolom perusahaan asuransi harus diisi.',
            'perusahaan.max' => 'Nama perusahaan tidak boleh lebih dari 100 karakter.',

            'persen_tanggungan.required' => 'Kolom persen tanggungan harus diisi.',
            'persen_tanggungan.integer' => 'Persen tanggungan harus berupa angka.',
            'persen_tanggungan.min' => 'Persen tanggungan minimal 0.',
            'persen_tanggungan.max' => 'Persen tanggungan maksimal 100.',
        ];
    }
}
