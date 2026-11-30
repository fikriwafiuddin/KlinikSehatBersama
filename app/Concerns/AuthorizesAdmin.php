<?php

namespace App\Concerns;

use App\Enums\UserRole;

trait AuthorizesAdmin
{
    /**
     * Only administrators may perform this action.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin) ?? false;
    }
}
