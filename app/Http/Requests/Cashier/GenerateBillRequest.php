<?php

namespace App\Http\Requests\Cashier;

use App\Concerns\AuthorizesCashier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GenerateBillRequest extends FormRequest
{
    use AuthorizesCashier;

    /**
     * The bill is computed from the visit; the service checks that the
     * examination is finished.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
