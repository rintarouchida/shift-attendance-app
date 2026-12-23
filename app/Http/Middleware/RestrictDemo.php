<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** デモ環境で、ほかの人がログインや打刻をできなくなる変更を止める。 */
class RestrictDemo
{
    private const MESSAGE = 'デモ環境では、この操作はできません。';

    private const BLOCKED_ROUTES = [
        'profile.update',
        'user-password.update',
        'pin.update',
        'password.email',
        'password.update',
        'two-factor.enable',
        'two-factor.confirm',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.demo') || ! $request->routeIs(...self::BLOCKED_ROUTES)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => self::MESSAGE], 403)
            : back()->withErrors(['demo' => self::MESSAGE, 'email' => self::MESSAGE]);
    }
}
