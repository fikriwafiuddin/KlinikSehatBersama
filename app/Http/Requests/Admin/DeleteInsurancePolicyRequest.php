<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DeleteInsurancePolicyRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * No input is required; whether the policy may be deleted depends on
     * the claim history and is checked by the service.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
