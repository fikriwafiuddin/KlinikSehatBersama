<?php

namespace App\Http\Requests\Insurance;

use App\Enums\ClaimStatus;
use App\Models\InsuranceClaim;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * No authorize() check: the claim confirmation page is a public
 * demonstration of the insurance company's decision portal and is intended
 * solely for testing (see /insurance/confirm).
 */
class UpdateClaimRequest extends FormRequest
{
    /**
     * The approved amount is required for an approval.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ClaimStatus::class)->only([ClaimStatus::Approved, ClaimStatus::Rejected])],
            'jumlah_disetujui' => ['nullable', 'required_if:status,disetujui', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The approved amount may not exceed the submitted amount.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('jumlah_disetujui')) {
                    return;
                }

                $claim = $this->route('claim');

                if (! $claim instanceof InsuranceClaim || $this->input('status') !== ClaimStatus::Approved->value) {
                    return;
                }

                if ($this->integer('jumlah_disetujui') > $claim->jumlah_diajukan) {
                    $validator->errors()->add('jumlah_disetujui', "Jumlah disetujui tidak boleh melebihi jumlah diajukan (Rp {$claim->jumlah_diajukan}).");
                }
            },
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
            'status.required' => 'Hasil klaim harus dipilih.',
            'status.enum' => 'Hasil klaim tidak valid.',

            'jumlah_disetujui.required_if' => 'Jumlah yang disetujui harus diisi.',
            'jumlah_disetujui.integer' => 'Jumlah yang disetujui harus berupa angka.',
            'jumlah_disetujui.min' => 'Jumlah yang disetujui tidak boleh negatif.',

            'catatan.max' => 'Catatan tidak boleh lebih dari 255 karakter.',
        ];
    }
}
