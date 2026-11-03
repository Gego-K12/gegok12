<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Middleware;

use App\Traits\ScopesToParentChildren;
use Closure;
use Illuminate\Http\Request;

/**
 * Rejects parent-API requests whose {student_id} route parameter is not
 * one of the caller's own children (BOLA / IDOR guard).
 *
 * Applied to the whole /api/v2 group: routes without a student parameter
 * pass straight through, so new {student_id} routes are covered
 * automatically.
 *
 * {studentid} (notifications) additionally accepts the caller's own id,
 * since notifications can be addressed to the parent themselves.
 */
class VerifyParentChild
{
    use ScopesToParentChildren;

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();

        if (! $route) {
            return $next($request);
        }

        $user = $request->user();

        if ($route->hasParameter('student_id')
            && ! $this->isOwnChild($route->parameter('student_id'), $user)) {
            return $this->deny();
        }

        if ($route->hasParameter('studentid')) {
            $id = $route->parameter('studentid');
            $isSelf = is_numeric($id) && $user && (int) $id === (int) $user->id;

            if (! $isSelf && ! $this->isOwnChild($id, $user)) {
                return $this->deny();
            }
        }

        return $next($request);
    }

    private function deny()
    {
        return response()->json([
            'success' => false,
            'message' => 'This action is unauthorized.',
        ], 403);
    }
}
