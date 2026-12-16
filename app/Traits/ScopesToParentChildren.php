<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Traits;

use App\Models\User;

/**
 * Object-level authorization helpers for the parent mobile API.
 *
 * "Is this record one of the caller's children's?" is answered from the
 * same student_parent_links relation that GET /api/v2/my-children uses,
 * so any student the app was shown is always accepted.
 */
trait ScopesToParentChildren
{
    /**
     * Student ids linked to the given (or authenticated) parent.
     *
     * @return array<int>
     */
    protected function childIds(?User $parent = null): array
    {
        $parent ??= auth()->user();

        if (! $parent) {
            return [];
        }

        return $parent->children
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function isOwnChild($studentId, ?User $parent = null): bool
    {
        return is_numeric($studentId)
            && in_array((int) $studentId, $this->childIds($parent), true);
    }
}
