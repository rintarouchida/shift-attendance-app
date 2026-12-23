<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === Role::Owner;
    }
}
