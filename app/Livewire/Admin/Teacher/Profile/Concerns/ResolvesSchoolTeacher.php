<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile\Concerns;

use App\Models\Users\TeacherUser;
use Illuminate\Support\Facades\Auth;

/**
 * Teacher/staff profile tabs receive the member's `name` from the page and
 * must resolve it within the signed-in admin's school only -- a `name`
 * from another school 404s rather than leaking/modifying data.
 */
trait ResolvesSchoolTeacher
{
    protected function resolveSchoolTeacherByName(string $name, array $with = []): TeacherUser
    {
        return TeacherUser::with($with)
            ->where('name', $name)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    protected function resolveSchoolTeacherById($id, array $with = []): TeacherUser
    {
        return TeacherUser::with($with)
            ->where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }
}
