<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\AttendanceCorrection;
use App\Models\User;

class AttendanceCorrectionPolicy
{
    public function reviewAny(User $actor): bool
    {
        return $actor->role->isAdmin();
    }

    /** 自分の申請は、別の管理者が承認する。管理者がオーナー1人だけのときに限り、自己承認できる。 */
    public function review(User $actor, AttendanceCorrection $correction): bool
    {
        return $this->reviewAny($actor)
            && ($correction->user_id !== $actor->id || $this->isOnlyAdmin($actor));
    }

    private function isOnlyAdmin(User $actor): bool
    {
        return $actor->role === Role::Owner
            && User::admins()->whereKeyNot($actor->id)->doesntExist();
    }
}
