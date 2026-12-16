<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * The registration form pre-fills the patient sub-form with the data of
     * the patient found by NIK, so id_pasien and pasien.* are submitted
     * together. When an existing patient is referenced, drop the sub-form
     * data: its NIK would fail the uniqueness rule against the very patient
     * being registered.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('id_pasien')) {
            $this->merge(['pasien' => null]);
        }
    }

    /**
     * Either an existing patient (id_pasien) or the data of a new patient
     * (pasien.*) must be submitted, plus the doctor and the visit date.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_pasien' => ['nullable', 'integer', Rule::exists('pasien', 'id')],
            'pasien.nik' => ['required_without:id_pasien', 'nullable', 'digits:16', Rule::unique('pasien', 'nik')],
            'pasien.nama' => ['required_without:id_pasien', 'nullable', 'string', 'max:100'],
            'pasien.tanggal_lahir' => ['required_without:id_pasien', 'nullable', 'date', 'before:today'],
            'pasien.no_tlp' => ['nullable', 'string', 'max:20'],
            'pasien.alamat' => ['nullable', 'string', 'max:500'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'id_dokter' => ['required', 'integer', Rule::exists('dokter', 'id')],
            'keluhan' => ['nullable', 'string', 'max:2000'],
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
            'id_pasien.integer' => 'Data pasien tidak valid.',
            'id_pasien.exists' => 'Data pasien tidak ditemukan.',

            'pasien.nik.required_without' => 'Kolom NIK harus diisi.',
            'pasien.nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'pasien.nik.unique' => 'NIK sudah terdaftar. Gunakan data pasien yang sudah ada.',

            'pasien.nama.required_without' => 'Kolom nama pasien harus diisi.',
            'pasien.nama.max' => 'Nama pasien tidak boleh lebih dari 100 karakter.',

            'pasien.tanggal_lahir.required_without' => 'Kolom tanggal lahir harus diisi.',
            'pasien.tanggal_lahir.date' => 'Tanggal lahir harus berupa tanggal yang valid.',
            'pasien.tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',

            'pasien.no_tlp.max' => 'Nomor telepon tidak boleh lebih dari 20 karakter.',
            'pasien.alamat.max' => 'Alamat tidak boleh lebih dari 500 karakter.',

            'tanggal.required' => 'Tanggal kunjungan harus diisi.',
            'tanggal.date_format' => 'Tanggal kunjungan harus dalam format YYYY-MM-DD.',
            'tanggal.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',

            'id_dokter.required' => 'Pilih dokter tujuan.',
            'id_dokter.integer' => 'Data dokter tidak valid.',
            'id_dokter.exists' => 'Dokter tidak ditemukan.',

            'keluhan.max' => 'Keluhan tidak boleh lebih dari 2000 karakter.',
        ];
    }
}
