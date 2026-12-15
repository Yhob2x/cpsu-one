<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Any page opened from CPSU ONE with a sign-in link (e.g. /login?email=…&cpsu_sig=…) goes to the cpsu-one-sso route first. */
class ForwardCpsuOneLogin
{
    private const PARAMS = ['email', 'timestamp', 'aud', 'cpsu_sig'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')
            && $request->filled(self::PARAMS)
            && ! $request->routeIs('cpsu-one-sso')) {
            return redirect()->route('cpsu-one-sso', $request->only(self::PARAMS));
        }

        return $next($request);
    }
}
