<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Signs a user out everywhere else when their password changes.
 *
 * Runs for every path that changes a password (profile pages, mobile app,
 * password reset, admin credential changes), so none of them has to remember to.
 *
 * - Web sessions: App\Http\Middleware\AuthenticateSession logs out any session
 *   whose stored password hash no longer matches.
 * - "Remember me" cookies: the remember token is rotated.
 * - Mobile app (Sanctum) tokens: deleted, except the token making this request
 *   when users change their own password from the app.
 * - The browser making the change stays signed in.
 */
class UserPasswordObserver
{
    public function updating(User $user): void
    {
        if ($user->isDirty('password')) {
            $user->setRememberToken(Str::random(60));
        }
    }

    public function updated(User $user): void
    {
        if (! $user->wasChanged('password')) {
            return;
        }

        $current = Auth::user();
        $isSelf = $current instanceof User && $current->getKey() === $user->getKey();

        $keepTokenId = null;
        if ($isSelf && $current->currentAccessToken() instanceof PersonalAccessToken) {
            $keepTokenId = $current->currentAccessToken()->getKey();
        }

        $user->tokens()
            ->when($keepTokenId, fn ($query) => $query->whereKeyNot($keepTokenId))
            ->delete();

        // The session middleware saves the signed-in user's password hash after the
        // response. Give the guard the updated user so it saves the new hash rather
        // than the old one, which would sign this browser out on its next request.
        if ($isSelf && Auth::guard('web')->hasUser()) {
            Auth::guard('web')->setUser($user);
        }
    }
}
