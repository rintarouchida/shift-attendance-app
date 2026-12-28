<?php

namespace App\Http\Controllers;

use App\Http\Requests\Punch\StoreTerminalRequest;
use App\Models\PunchTerminal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** 打刻端末の登録と無効化。 */
class PunchTerminalController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage', PunchTerminal::class);
        $current = $this->current($request);

        return Inertia::render('punch-terminals/index', [
            'isRegistered' => $current !== null,
            'terminals' => PunchTerminal::orderByRaw('revoked_at IS NOT NULL')->latest('id')->get()
                ->map(fn (PunchTerminal $terminal): array => [
                    'id' => $terminal->id,
                    'name' => $terminal->name,
                    'registered_at' => $terminal->created_at?->format('Y/m/d H:i'),
                    'last_used_at' => $terminal->last_used_at?->format('Y/m/d H:i'),
                    'is_revoked' => $terminal->revoked_at !== null,
                    'is_current' => $terminal->is($current),
                ]),
        ]);
    }

    /** いま操作しているブラウザを、打刻端末として登録する。 */
    public function store(StoreTerminalRequest $request): RedirectResponse
    {
        if ($this->current($request) !== null) {
            throw ValidationException::withMessages(['name' => 'この端末は、すでに登録されています。']);
        }

        $token = Str::random(64);
        PunchTerminal::create([
            'name' => $request->string('name')->toString(),
            'token_hash' => PunchTerminal::hashToken($token),
            'registered_by' => $request->user()->id,
        ]);

        // 店に置く端末に、オーナーのログインを残さない
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('punch.show')->withCookie(PunchTerminal::cookie($token));
    }

    public function revoke(PunchTerminal $punchTerminal): RedirectResponse
    {
        Gate::authorize('revoke', $punchTerminal);
        $punchTerminal->update(['revoked_at' => now()]);

        return to_route('punch-terminals.index')->with('message', $punchTerminal->name.'の利用を停止しました。');
    }

    private function current(Request $request): ?PunchTerminal
    {
        $token = $request->cookie(PunchTerminal::COOKIE);

        return is_string($token) ? PunchTerminal::findByToken($token) : null;
    }
}
