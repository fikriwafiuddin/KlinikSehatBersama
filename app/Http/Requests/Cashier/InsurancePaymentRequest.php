<?php

namespace App\Http\Requests\Cashier;

use App\Concerns\AuthorizesCashier;
use App\Models\Bill;
use App\Models\InsurancePolicy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InsurancePaymentRequest extends FormRequest
{
    use AuthorizesCashier;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_polis' => ['required', 'integer', Rule::exists('polis_asuransi', 'id')],
        ];
    }

    /**
     * The policy must belong to the patient of the visit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('id_polis')) {
                    return;
                }

                $policy = InsurancePolicy::query()->find($this->integer('id_polis'));
                $bill = $this->route('bill');

                if (! $bill instanceof Bill || $policy === null || $policy->id_pasien !== $bill->visit->id_pasien) {
                    $validator->errors()->add('id_polis', 'Polis asuransi tidak dimiliki oleh pasien pada kunjungan ini.');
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
            'id_polis.required' => 'Pilih polis asuransi.',
            'id_polis.integer' => 'Polis asuransi tidak valid.',
            'id_polis.exists' => 'Polis asuransi tidak ditemukan.',
        ];
    }
}
