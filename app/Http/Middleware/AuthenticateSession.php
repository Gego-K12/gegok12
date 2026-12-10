<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Session\Middleware\AuthenticateSession as BaseAuthenticateSession;

/**
 * Ends a web session once the signed-in user's password has changed.
 *
 * Laravel's middleware stores a hash of the user's password in the session and
 * logs the session out when it no longer matches. Changing a password therefore
 * signs out every other browser, including "remember me" logins.
 *
 * While an admin is impersonating another user ("Login as Student"), the global
 * Impersonate middleware swaps the request's user, so the stored hash belongs to
 * someone else. Those requests are skipped, which leaves the admin's own hash in
 * place for when impersonation stops.
 */
class AuthenticateSession extends BaseAuthenticateSession
{
    public function handle($request, Closure $next)
    {
        if ($request->hasSession() && $request->session()->has('impersonate')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
