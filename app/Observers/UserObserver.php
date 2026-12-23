<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AuditLogger;

/** ユーザーはロールの変更だけを監査ログに残す。本登録時のロールは RegisterInvitedUser が記録する。 */
class UserObserver
{
    public function __construct(private AuditLogger $logger) {}

    public function updated(User $user): void
    {
        if ($user->wasChanged('role')) {
            $this->logger->record(
                'updated',
                $user,
                ['role' => $user->getRawOriginal('role')],
                ['role' => $user->role->value],
            );
        }
    }
}
