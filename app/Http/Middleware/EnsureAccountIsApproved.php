<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccountAccess;
use App\Support\SignOut;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out an account that can no longer use the system: its status changed away from Approved
 * after it signed in, or its stored role is not one of the three approved roles. A rejection then
 * takes effect on the next request instead of when the session expires, and an unexpected role
 * can never reach a page or loop between redirects.
 */
class EnsureAccountIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Sign-out is let through: it ends the session anyway, and the person should see "You have signed out".
        if ($user instanceof User && ! AccountAccess::allows($user) && ! $request->routeIs('logout')) {
            SignOut::end($request);

            return redirect()->route('login')->withErrors([
                'form' => 'Your account can no longer be used. Contact a System Administrator for help.',
            ]);
        }

        return $next($request);
    }
}
