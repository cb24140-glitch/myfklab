<?php

use App\Http\Middleware\EnsureAccountIsApproved;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\PreventSensitivePageCaching;
use App\Support\HomeRoute;
use App\Support\SignOut;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('web', [
            // Ends every other session of an account whose password changed (self-service or by an administrator).
            AuthenticateSession::class,
            EnsureAccountIsApproved::class,
            PreventSensitivePageCaching::class,
        ]);

        $middleware->alias(['role' => EnsureUserHasRole::class]);

        $middleware->redirectUsersTo(fn (Request $request) => HomeRoute::for($request->user()));

        // Someone sent to sign-in from a signed-in page (a bookmark, or a session that ended) is told why.
        $middleware->redirectGuestsTo(function (Request $request) {
            $request->session()->flash('info', 'Sign in to continue.');

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // An expired CSRF token (419) on the sign-in forms returns the visitor to the form
        // with a message instead of Laravel's bare "Page Expired" screen.
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            // Sign out must never leave a session open on a shared lab computer, even when the page
            // that sent it was open long enough for its token to expire. The session is ended only
            // for requests from this application's own pages, so another site still cannot sign
            // people out; anything else returns to a fresh page whose Sign out button works.
            if ($request->routeIs('logout')) {
                if (! SignOut::isSameOriginRequest($request)) {
                    return redirect()->route('home');
                }

                SignOut::end($request);

                return redirect()->route('login')->with('status', 'You have signed out.');
            }

            if ($request->routeIs('login.attempt', 'register.store')) {
                return back()
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->withErrors(['form' => 'Your session expired. Please try again.']);
            }

            // Any other form sent from this application's own pages: an ended session goes to
            // sign-in with an explanation, and a page left open too long returns to itself with
            // what was typed (never passwords or files). Anything else gets the 419 page.
            if (! SignOut::isSameOriginRequest($request)) {
                return null;
            }

            if ($request->user() === null) {
                return redirect()->route('login')->with('info', 'Your session ended, so nothing was saved. Sign in again to continue.');
            }

            $previous = url()->previous();
            $root = strtolower(rtrim(url('/'), '/'));
            $samePlace = strtolower($previous) === $root || str_starts_with(strtolower($previous), $root.'/');

            return redirect()->to($samePlace ? $previous : HomeRoute::for($request->user()))
                ->withInput($request->except(['password', 'password_confirmation', 'current_password', '_token', '_method']))
                ->with('warning', 'This page was open too long, so your changes were not saved. Check them and try again.');
        });
    })->create();
