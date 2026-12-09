<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a route to one or more roles: ->middleware('role:'.User::ROLE_STUDENT).
 * The role is read from the stored account, never from the request.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && in_array($user->role, $roles, true), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
