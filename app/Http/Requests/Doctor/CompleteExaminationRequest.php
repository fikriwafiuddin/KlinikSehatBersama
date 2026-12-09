<?php

namespace App\Http\Requests\Doctor;

use App\Concerns\AuthorizesDoctor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteExaminationRequest extends FormRequest
{
    use AuthorizesDoctor;

    /**
     * At least one diagnosis is required; actions are optional.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keluhan' => ['required', 'string', 'max:2000'],
            'hasil_pemeriksaan' => ['required', 'string', 'max:2000'],
            'catatan_tambahan' => ['nullable', 'string', 'max:2000'],
            'diagnoses' => ['required', 'array', 'min:1'],
            'diagnoses.*.id_diagnosis' => ['required', 'integer', Rule::exists('diagnosis', 'id')],
            'tindakan' => ['nullable', 'array'],
            'tindakan.*.id_tindakan' => ['required', 'integer', Rule::exists('tindakan', 'id')],
            'tindakan.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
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
            'keluhan.required' => 'Keluhan pasien harus diisi.',
            'keluhan.max' => 'Keluhan tidak boleh lebih dari 2000 karakter.',

            'hasil_pemeriksaan.required' => 'Hasil pemeriksaan harus diisi.',
            'hasil_pemeriksaan.max' => 'Hasil pemeriksaan tidak boleh lebih dari 2000 karakter.',

            'catatan_tambahan.max' => 'Catatan tambahan tidak boleh lebih dari 2000 karakter.',

            'diagnoses.required' => 'Minimal satu diagnosis harus dicatat.',
            'diagnoses.min' => 'Minimal satu diagnosis harus dicatat.',
            'diagnoses.*.id_diagnosis.required' => 'Pilih diagnosis.',
            'diagnoses.*.id_diagnosis.exists' => 'Diagnosis tidak ditemukan.',

            'tindakan.*.id_tindakan.required' => 'Pilih tindakan.',
            'tindakan.*.id_tindakan.exists' => 'Tindakan tidak ditemukan.',
            'tindakan.*.jumlah.required' => 'Jumlah tindakan harus diisi.',
            'tindakan.*.jumlah.min' => 'Jumlah tindakan minimal 1.',
            'tindakan.*.jumlah.max' => 'Jumlah tindakan maksimal 100.',
        ];
    }
}
