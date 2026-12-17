<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends www.topcare.lv and paths with a trailing slash to https://topcare.lv/<path>
 * with a single 301. Other hosts (local development) and non-GET requests
 * are left alone. The target never has www or a trailing slash, so it cannot loop.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $canonicalHost = config('seo.host');
        $host = strtolower($request->getHost());

        if ($host !== $canonicalHost && $host !== 'www.'.$canonicalHost) {
            return $next($request);
        }

        $path = $request->getPathInfo();
        $trimmedPath = $path === '/' ? '/' : (rtrim($path, '/') ?: '/');

        if ($host === $canonicalHost && $trimmedPath === $path) {
            return $next($request);
        }

        $query = $request->getQueryString();
        $target = config('seo.base_url').$trimmedPath.($query !== null ? '?'.$query : '');

        return redirect()->to($target, 301);
    }
}
