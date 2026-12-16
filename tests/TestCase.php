<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Treat actingAs() as a fresh sign-in.
     *
     * The web middleware stores the signed-in user's password hash in the session
     * and signs the session out when it stops matching. Tests that switch users
     * within one session would otherwise be signed out by the previous user's hash.
     */
    public function be(UserContract $user, $guard = null)
    {
        $this->app['session']->forget('password_hash_'.($guard ?? $this->app['auth']->getDefaultDriver()));

        return parent::be($user, $guard);
    }
}
