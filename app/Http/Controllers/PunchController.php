<?php

namespace App\Http\Controllers;

use App\Enums\PunchAction;
use App\Http\Requests\Punch\PunchRequest;
use App\Models\PunchTerminal;
use App\Services\PinAuthenticator;
use App\Services\PunchClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** 店舗端末の打刻画面。ログインは使わず、端末の Cookie とPINで確かめる。 */
class PunchController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('punch/show', [
            'terminalName' => $this->terminal($request)->name,
            // 端末の時計がずれていても、画面には記録される時刻を表示する
            'serverTime' => now()->getTimestampMs(),
        ]);
    }

    public function store(PunchRequest $request, PinAuthenticator $authenticator, PunchClock $clock): JsonResponse
    {
        $terminal = $this->terminal($request);
        $user = $authenticator->authenticate(
            $request->string('staff_code')->toString(),
            $request->string('pin')->toString(),
        );
        $action = PunchAction::from($request->string('action')->toString());

        ['attendance' => $attendance, 'has_forgotten' => $hasForgotten] = $clock->punch($user, $terminal, $action);
        $terminal->update(['last_used_at' => now()]);

        return response()->json([
            'name' => $user->name,
            'action' => $action,
            'time' => ($action === PunchAction::ClockIn ? $attendance->clock_in_at : $attendance->clock_out_at)?->format('H:i'),
            'has_forgotten' => $hasForgotten,
        ]);
    }

    private function terminal(Request $request): PunchTerminal
    {
        $terminal = $request->attributes->get('punchTerminal');
        assert($terminal instanceof PunchTerminal);

        return $terminal;
    }
}
