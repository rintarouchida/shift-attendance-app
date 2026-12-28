<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Invitations\StoreInvitationRequest;
use App\Models\Invitation;
use App\Services\InvitationSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class InvitationController extends Controller
{
    public function __construct(private InvitationSender $sender) {}

    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $this->sender->invite(
            $request->user(),
            $request->string('email')->toString(),
            Role::from($request->string('role')->toString()),
        );

        return to_route('staff.index')->with('message', '招待メールを送信しました。');
    }

    public function resend(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('resend', $invitation);
        $this->sender->resend($invitation);

        return to_route('staff.index')->with('message', '招待メールをもう一度送りました。前に送ったリンクは、もう使えません。');
    }
}
