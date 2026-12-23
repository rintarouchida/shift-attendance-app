<?php

namespace App\Policies;

use App\Models\User;

class StaffingRequirementPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->role->isAdmin();
    }
}
