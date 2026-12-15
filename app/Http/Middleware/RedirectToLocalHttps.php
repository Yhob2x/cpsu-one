<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On a developer PC, sends http://localhost:8000 to the local HTTPS address (CPSU_LOCAL_URL,
 * e.g. https://local.cpsu.edu.ph), where in-app systems keep their login (docs/07).
 * Does nothing unless CPSU_LOCAL_URL is set, and never outside the local environment.
 */
class RedirectToLocalHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        $target = config('cpsu.local_url');

        if ($target && app()->environment('local') && $request->isMethod('GET')
            && in_array($request->getHost(), ['localhost', '127.0.0.1'], true)) {
            return redirect()->away(rtrim($target, '/').$request->getRequestUri());
        }

        return $next($request);
    }
}
