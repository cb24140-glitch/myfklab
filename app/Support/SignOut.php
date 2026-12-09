<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Ends a signed-in session completely: the account is signed out, the session ID and its data
 * are discarded, and a new CSRF token is issued. Every sign-out path uses this, so none can
 * leave a stale session behind.
 */
final class SignOut
{
    public static function end(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Whether the request came from one of this application's own pages. Used where a CSRF token
     * could not be checked, so another site cannot sign someone out by posting to the logout URL.
     * Browsers send Sec-Fetch-Site on form posts; Origin or Referer is the fallback for those that do not.
     */
    public static function isSameOriginRequest(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');

        if ($site !== null) {
            return $site === 'same-origin';
        }

        $source = $request->headers->get('Origin') ?? $request->headers->get('Referer');

        if (! $source) {
            return false;
        }

        $parts = parse_url($source);

        if (! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);

        return $scheme === strtolower($request->getScheme())
            && strtolower($parts['host']) === strtolower($request->getHost())
            && (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)) === (int) $request->getPort();
    }
}
