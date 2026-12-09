<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps signed-in pages and the guest forms out of the browser cache and the back/forward
 * cache. After sign-out, Back then reloads from the server, which redirects to the login
 * page instead of showing a stored copy, and an old form never resubmits a stale CSRF token.
 */
class PreventSensitivePageCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;

        $response = $next($request);

        if ($signedIn || $request->user() !== null || $this->isGuestOnlyPage($request)) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function isGuestOnlyPage(Request $request): bool
    {
        return in_array('guest', $request->route()?->gatherMiddleware() ?? [], true);
    }
}
