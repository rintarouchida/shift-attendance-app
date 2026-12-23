<?php

namespace App\Http\Middleware;

use App\Models\PunchTerminal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** 登録済みの打刻端末だけを通す。 */
class EnsurePunchTerminal
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(PunchTerminal::COOKIE);
        $terminal = is_string($token) ? PunchTerminal::findByToken($token) : null;

        if ($terminal === null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'この端末は登録されていません。'], 403)
                : Inertia::render('punch/unregistered')->toResponse($request)->setStatusCode(403);
        }

        $request->attributes->set('punchTerminal', $terminal);

        // ブラウザが Cookie を保存できる期間には上限があるため、使うたびに延ばす
        Cookie::queue(PunchTerminal::cookie($token));

        return $next($request);
    }
}
