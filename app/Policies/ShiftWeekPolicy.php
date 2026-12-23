<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ShiftWeek;
use App\Models\User;

class ShiftWeekPolicy
{
    public function manageDeadlines(User $actor): bool
    {
        return $actor->role->isAdmin();
    }

    /** シフト希望を出すのはスタッフだけ。 */
    public function submitAny(User $actor): bool
    {
        return $actor->role === Role::Staff;
    }

    /** 締め切りが未設定の週は、まだ受付が始まっていない。締め切り後の週は閲覧だけできる。 */
    public function submit(User $actor, ShiftWeek $week): bool
    {
        return $this->submitAny($actor) && $week->submission_deadline_at !== null;
    }
}
