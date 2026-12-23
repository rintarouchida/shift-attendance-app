<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Support\DemoAccounts;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->isAdmin();
    }

    /** スタッフ詳細（ロールと時給履歴）はオーナーだけが見られる。 */
    public function view(User $actor, User $target): bool
    {
        return $actor->role === Role::Owner;
    }

    /** 店舗からオーナーがいなくなるのを防ぐため、オーナー自身のロールは変えられない。 */
    public function updateRole(User $actor, User $target): bool
    {
        return $actor->role === Role::Owner && $target->role !== Role::Owner
            && ! DemoAccounts::isProtected($target->email);
    }

    /** 店長が無効化できるのはスタッフだけ。オーナーと自分自身は誰も無効化できない。 */
    public function deactivate(User $actor, User $target): bool
    {
        return $target->is_active && $this->canChangeStatus($actor, $target);
    }

    /** 無効化できる相手であれば、取り消しもできる。 */
    public function reactivate(User $actor, User $target): bool
    {
        return ! $target->is_active && $this->canChangeStatus($actor, $target);
    }

    public function viewWages(User $actor, User $target): bool
    {
        return $actor->role === Role::Owner
            || ($actor->role === Role::Staff && $actor->is($target));
    }

    public function manageWages(User $actor, User $target): bool
    {
        return $actor->role === Role::Owner;
    }

    private function canChangeStatus(User $actor, User $target): bool
    {
        return ! $actor->is($target) && ! DemoAccounts::isProtected($target->email) && match ($actor->role) {
            Role::Owner => $target->role !== Role::Owner,
            Role::Manager => $target->role === Role::Staff,
            Role::Staff => false,
        };
    }
}
