<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\PunchTerminal;
use App\Models\User;

class PunchTerminalPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->role === Role::Owner;
    }

    public function revoke(User $actor, PunchTerminal $terminal): bool
    {
        return $this->manage($actor) && $terminal->revoked_at === null;
    }
}
