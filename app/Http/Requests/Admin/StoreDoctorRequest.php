<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDoctorRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:100'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'biaya_pemeriksaan' => ['required', 'integer', 'min:0', 'max:10000000'],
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
            'nama.required' => 'Kolom nama dokter harus diisi.',
            'nama.max' => 'Nama dokter tidak boleh lebih dari 100 karakter.',

            'spesialisasi.max' => 'Spesialisasi tidak boleh lebih dari 100 karakter.',

            'biaya_pemeriksaan.required' => 'Kolom biaya pemeriksaan harus diisi.',
            'biaya_pemeriksaan.integer' => 'Biaya pemeriksaan harus berupa angka.',
            'biaya_pemeriksaan.min' => 'Biaya pemeriksaan tidak boleh negatif.',
            'biaya_pemeriksaan.max' => 'Biaya pemeriksaan maksimal Rp10.000.000.',
        ];
    }
}
