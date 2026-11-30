<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalActionRequest extends FormRequest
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
            'kode_tindakan' => ['required', 'string', 'max:20', Rule::unique('tindakan', 'kode_tindakan')],
            'nama_tindakan' => ['required', 'string', 'max:150'],
            'tarif' => ['required', 'integer', 'min:0', 'max:100000000'],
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
            'kode_tindakan.required' => 'Kolom kode tindakan harus diisi.',
            'kode_tindakan.max' => 'Kode tindakan tidak boleh lebih dari 20 karakter.',
            'kode_tindakan.unique' => 'Kode tindakan sudah terdaftar.',

            'nama_tindakan.required' => 'Kolom nama tindakan harus diisi.',
            'nama_tindakan.max' => 'Nama tindakan tidak boleh lebih dari 150 karakter.',

            'tarif.required' => 'Kolom tarif harus diisi.',
            'tarif.integer' => 'Tarif harus berupa angka.',
            'tarif.min' => 'Tarif tidak boleh negatif.',
            'tarif.max' => 'Tarif maksimal Rp100.000.000.',
        ];
    }
}
