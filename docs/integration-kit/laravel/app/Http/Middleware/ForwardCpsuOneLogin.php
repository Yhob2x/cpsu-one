<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Any page opened from CPSU ONE with a sign-in token (e.g. /login?email=…&sso_token=…) goes to the cpsu-one-sso route first. */
class ForwardCpsuOneLogin
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')
            && $request->filled(['sso_token', 'email', 'timestamp'])
            && ! $request->routeIs('cpsu-one-sso')) {
            return redirect()->route('cpsu-one-sso', $request->only(['email', 'timestamp', 'sso_token']));
        }

        return $next($request);
    }
}
