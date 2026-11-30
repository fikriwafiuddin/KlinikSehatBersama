<?php

namespace App\Http\Requests\Admin;

use App\Models\InsurancePolicy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateInsurancePolicyRequest extends StoreInsurancePolicyRequest
{
    /**
     * Same rules as creation, but the policy number may stay the same.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var InsurancePolicy $policy */
        $policy = $this->route('policy');

        return array_merge(parent::rules(), [
            'no_polis' => ['required', 'string', 'max:50', Rule::unique('polis_asuransi', 'no_polis')->ignore($policy)],
        ]);
    }
}
