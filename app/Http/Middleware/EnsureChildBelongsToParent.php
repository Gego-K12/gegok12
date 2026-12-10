<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2026 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Guards every parent-API route that takes a student id directly (the route
 * parameter named by $param, 'student_id' unless the route says otherwise),
 * mirroring the check ChildrenController::showChildren already did -- every
 * other such endpoint used the id straight from the URL with no proof it
 * belonged to the authenticated parent's own children.
 */
class EnsureChildBelongsToParent
{
    public function handle(Request $request, Closure $next, string $param = 'student_id')
    {
        $studentId = $request->route($param);

        $isOwnChild = $request->user()
            ->children()
            ->where('student_id', $studentId)
            ->exists();

        abort_unless($isOwnChild, 403);

        return $next($request);
    }
}
