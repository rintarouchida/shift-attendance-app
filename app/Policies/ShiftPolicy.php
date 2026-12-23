<?php

namespace App\Policies;

use App\Models\User;

class ShiftPolicy
{
    /** 公開済みのシフトは、全員が全員分を見られる。 */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    /** シフトの作成・変更・公開。 */
    public function manage(User $actor): bool
    {
        return $actor->role->isAdmin();
    }
}
