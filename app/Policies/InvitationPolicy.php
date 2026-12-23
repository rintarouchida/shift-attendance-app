<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    /** ロールを省略したときは、招待そのものができるかを答える。 */
    public function create(User $actor, ?Role $role = null): bool
    {
        $invitable = $actor->role->invitableRoles();

        return $role === null ? $invitable !== [] : in_array($role, $invitable, true);
    }

    public function resend(User $actor, Invitation $invitation): bool
    {
        return $invitation->accepted_at === null && $this->create($actor, $invitation->role);
    }
}
