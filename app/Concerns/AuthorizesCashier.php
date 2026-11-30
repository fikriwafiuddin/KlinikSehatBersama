<?php

namespace App\Concerns;

use App\Enums\UserRole;

trait AuthorizesCashier
{
    /**
     * Only cashier accounts may perform this action.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Cashier) ?? false;
    }
}
