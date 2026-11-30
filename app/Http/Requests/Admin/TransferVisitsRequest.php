<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferVisitsRequest extends FormRequest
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
            'id_kunjungan' => ['required', 'array', 'min:1'],
            'id_kunjungan.*' => ['integer', Rule::exists('kunjungan', 'id')],
            'id_dokter_tujuan' => ['required', 'integer', Rule::exists('dokter', 'id')],
            'alasan' => ['required', 'string', 'max:255'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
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
            'id_kunjungan.required' => 'Pilih minimal satu pasien untuk dipindahkan.',
            'id_kunjungan.min' => 'Pilih minimal satu pasien untuk dipindahkan.',
            'id_kunjungan.*.exists' => 'Data kunjungan tidak ditemukan.',

            'id_dokter_tujuan.required' => 'Pilih dokter pengganti.',
            'id_dokter_tujuan.exists' => 'Dokter pengganti tidak ditemukan.',

            'alasan.required' => 'Alasan pemindahan harus diisi.',
            'alasan.max' => 'Alasan tidak boleh lebih dari 255 karakter.',

            'tanggal.date_format' => 'Tanggal harus dalam format YYYY-MM-DD.',
        ];
    }
}
