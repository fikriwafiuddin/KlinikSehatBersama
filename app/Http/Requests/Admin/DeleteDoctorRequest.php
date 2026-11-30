<?php

namespace App\Http\Requests\Admin;

use App\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DeleteDoctorRequest extends FormRequest
{
    use AuthorizesAdmin;

    /**
     * No input is required; whether the doctor may be deleted depends on
     * visit history and linked accounts and is checked by the service.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
