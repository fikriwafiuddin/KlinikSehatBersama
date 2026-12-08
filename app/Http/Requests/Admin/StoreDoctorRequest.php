<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'create_account' => ['sometimes', 'boolean'],
            'email' => [
                'nullable',
                'required_if_accepted:create_account',
                'required_with:password',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'password' => [
                'nullable',
                'required_if_accepted:create_account',
                'required_with:email',
                'string',
                'min:8',
                'max:255',
            ],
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

            'email.required_if_accepted' => 'Kolom email harus diisi.',
            'email.required_with' => 'Kolom email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email tidak boleh lebih dari 255 karakter.',
            'email.unique' => 'Email sudah terdaftar.',

            'password.required_if_accepted' => 'Kolom kata sandi harus diisi.',
            'password.required_with' => 'Kolom kata sandi harus diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi tidak boleh lebih dari 255 karakter.',
        ];
    }
}
