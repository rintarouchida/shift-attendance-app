<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\StaffInvited;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class InvitationSender
{
    public const VALID_HOURS = 72;

    public function invite(User $inviter, string $email, Role $role): Invitation
    {
        return $this->issue(new Invitation(['email' => $email, 'role' => $role, 'invited_by' => $inviter->id]));
    }

    /** トークンを作り直すため、以前に送ったリンクは使えなくなる。 */
    public function resend(Invitation $invitation): Invitation
    {
        return $this->issue($invitation);
    }

    private function issue(Invitation $invitation): Invitation
    {
        $token = Str::random(64);
        $expiresAt = now()->addHours(self::VALID_HOURS);

        $invitation->fill(['token_hash' => Invitation::hashToken($token), 'expires_at' => $expiresAt])->save();

        Notification::route('mail', $invitation->email)->notify(new StaffInvited(
            URL::temporarySignedRoute('registration.create', $expiresAt, ['token' => $token]),
            $invitation->role,
        ));

        return $invitation;
    }
}
