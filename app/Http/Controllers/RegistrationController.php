<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invitations\RegisterRequest;
use App\Models\Invitation;
use App\Services\RegisterInvitedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** 招待リンクからの本登録。 */
class RegistrationController extends Controller
{
    public function create(Request $request, string $token): HttpResponse
    {
        $invitation = $this->findUsable($request, $token);

        if ($invitation === null) {
            return $this->invalid($request);
        }

        return Inertia::render('auth/register', [
            'email' => $invitation->email,
            'submitUrl' => $request->fullUrl(),
        ])->toResponse($request);
    }

    public function store(RegisterRequest $request, string $token, RegisterInvitedUser $action): HttpResponse
    {
        $invitation = $this->findUsable($request, $token);

        if ($invitation === null) {
            return $this->invalid($request);
        }

        ['user' => $user, 'pin' => $pin] = $action->register(
            $invitation,
            $request->string('name')->toString(),
            $request->string('password')->toString(),
        );

        Auth::login($user);
        $request->session()->regenerate();

        // セッションは DB に保存されるため、PINは暗号化して次の画面にだけ渡す
        return to_route('registration.complete')->with('issued_pin', Crypt::encryptString($pin));
    }

    public function complete(Request $request): Response|RedirectResponse
    {
        $pin = $request->session()->get('issued_pin');

        if (! is_string($pin)) {
            return to_route('dashboard');
        }

        return Inertia::render('auth/registration-complete', [
            'staffCode' => $request->user()->staff_code,
            'pin' => Crypt::decryptString($pin),
        ]);
    }

    private function findUsable(Request $request, string $token): ?Invitation
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $invitation = Invitation::where('token_hash', Invitation::hashToken($token))->first();

        return $invitation?->isUsable() ? $invitation : null;
    }

    private function invalid(Request $request): HttpResponse
    {
        return Inertia::render('auth/invitation-invalid')->toResponse($request)->setStatusCode(403);
    }
}
