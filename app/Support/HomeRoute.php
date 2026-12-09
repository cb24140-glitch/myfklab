<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The page each role lands on after signing in. To send a role somewhere else, change its
 * route name here; the login flow itself does not change.
 */
final class HomeRoute
{
    private const ROUTE_NAMES = [
        User::ROLE_STUDENT => 'student.dashboard',
        User::ROLE_LAB_TECHNICAL_STAFF => 'staff.dashboard',
        User::ROLE_SYSTEM_ADMINISTRATOR => 'admin.dashboard',
    ];

    public static function for(User $user): string
    {
        $route = self::ROUTE_NAMES[$user->role] ?? null;

        // An unknown role has no workspace. Sign-in and EnsureAccountIsApproved refuse such accounts
        // first; failing here keeps any other caller from redirecting to a guest-only page in a loop.
        abort_if($route === null, Response::HTTP_FORBIDDEN);

        return route($route);
    }

    /**
     * Where to go right after signing in: the page the person originally asked for when their role
     * may open it, otherwise their own dashboard. A bookmarked page of another role therefore never
     * ends a successful sign-in on an "access denied" page.
     */
    public static function afterSignIn(Request $request, User $user): string
    {
        $intended = $request->session()->pull('url.intended');

        return is_string($intended) && self::roleMayOpen($request, $user, $intended)
            ? $intended
            : self::for($user);
    }

    private static function roleMayOpen(Request $request, User $user, string $url): bool
    {
        $target = Request::create($url);

        if ($target->getHttpHost() !== $request->getHttpHost()) {
            return false;
        }

        try {
            $route = app('router')->getRoutes()->match($target);
        } catch (Throwable) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'role:')
                && ! in_array($user->role, explode(',', substr($middleware, strlen('role:'))), true)) {
                return false;
            }
        }

        return true;
    }
}
