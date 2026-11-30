<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'peran' => ['required', Rule::enum(UserRole::class)],
            'id_dokter' => ['nullable', 'required_if:peran,dokter', 'integer', Rule::exists('dokter', 'id')],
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
            'name.required' => 'Kolom nama harus diisi.',
            'name.max' => 'Nama tidak boleh lebih dari 255 karakter.',

            'email.required' => 'Kolom email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email tidak boleh lebih dari 255 karakter.',
            'email.unique' => 'Email sudah terdaftar.',

            'password.required' => 'Kolom kata sandi harus diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi tidak boleh lebih dari 255 karakter.',

            'peran.required' => 'Peran pengguna harus dipilih.',
            'peran.enum' => 'Peran pengguna tidak valid.',

            'id_dokter.required_if' => 'Akun dokter harus dihubungkan dengan data dokter.',
            'id_dokter.integer' => 'Data dokter tidak valid.',
            'id_dokter.exists' => 'Data dokter tidak ditemukan.',
        ];
    }
}
