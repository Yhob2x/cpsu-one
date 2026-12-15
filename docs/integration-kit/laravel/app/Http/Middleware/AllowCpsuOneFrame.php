<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Lets CPSU ONE show this system inside its in-app tabs, and no other site.
 * Allowed parents come from CPSU_ONE_FRAME_ANCESTORS (space-separated).
 */
class AllowCpsuOneFrame
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $ancestors = trim((string) config('services.cpsu_one.frame_ancestors'));

        if ($ancestors !== '') {
            $response->headers->remove('X-Frame-Options'); // the old header cannot list several sites; CSP replaces it
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self' {$ancestors}");
        }

        return $response;
    }
}
