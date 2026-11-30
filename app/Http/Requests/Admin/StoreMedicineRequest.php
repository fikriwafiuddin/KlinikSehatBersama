<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicineRequest extends FormRequest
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
            'kode_obat' => ['required', 'string', 'max:20', Rule::unique('obat', 'kode_obat')],
            'nama_obat' => ['required', 'string', 'max:150'],
            'harga_obat' => ['required', 'integer', 'min:0', 'max:10000000'],
            'stok' => ['required', 'integer', 'min:0'],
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
            'kode_obat.required' => 'Kolom kode obat harus diisi.',
            'kode_obat.max' => 'Kode obat tidak boleh lebih dari 20 karakter.',
            'kode_obat.unique' => 'Kode obat sudah terdaftar.',

            'nama_obat.required' => 'Kolom nama obat harus diisi.',
            'nama_obat.max' => 'Nama obat tidak boleh lebih dari 150 karakter.',

            'harga_obat.required' => 'Kolom harga obat harus diisi.',
            'harga_obat.integer' => 'Harga obat harus berupa angka.',
            'harga_obat.min' => 'Harga obat tidak boleh negatif.',
            'harga_obat.max' => 'Harga obat maksimal Rp10.000.000.',

            'stok.required' => 'Kolom stok harus diisi.',
            'stok.integer' => 'Stok harus berupa angka.',
            'stok.min' => 'Stok tidak boleh negatif.',
        ];
    }
}
