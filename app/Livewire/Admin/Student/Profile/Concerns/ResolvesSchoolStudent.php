<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Every student-profile tab receives the student's `name` from the page
 * and must resolve it within the signed-in admin's school only -- a
 * `name` from another school 404s rather than leaking/modifying data.
 */
trait ResolvesSchoolStudent
{
    protected function resolveSchoolStudentByName(string $name, array $with = []): User
    {
        return User::with($with)
            ->where('name', $name)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    /**
     * Re-resolve the student by id inside an action, scoped to the school.
     */
    protected function resolveSchoolStudentById($id, array $with = []): User
    {
        return User::with($with)
            ->where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }
}
