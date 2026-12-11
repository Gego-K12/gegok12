<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Concerns;

use App\Helpers\SiteHelper;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\Teacherlink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Server-side authorization helpers shared by the teacher-portal Livewire
 * components. Roles are always re-derived from the authenticated user and
 * class/subject choices are re-checked against the teacher's assignments --
 * never trust public component state for either.
 */
trait TeacherScope
{
    protected function userIsPrincipal(): bool
    {
        return (bool) Auth::user()->hasRole('principal');
    }

    /**
     * True when the current user may manage a record owned by $ownerId:
     * the owner themselves, or a principal of the same school (callers must
     * already have scoped the record to the school).
     */
    protected function canManageOwnedBy($ownerId): bool
    {
        return $this->userIsPrincipal() || (int) $ownerId === (int) Auth::id();
    }

    /**
     * standards_link ids the logged-in teacher is class teacher or subject
     * teacher of, in the current academic year.
     */
    protected function assignedStandardLinkIds(): Collection
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $teacherId = Auth::id();

        $classTeacherIds = StandardLink::where([
            ['school_id', $schoolId],
            ['academic_year_id', optional($academicYear)->id],
            ['class_teacher_id', $teacherId],
        ])->pluck('id');

        $subjectTeacherIds = Teacherlink::where([
            ['school_id', $schoolId],
            ['academic_year_id', optional($academicYear)->id],
            ['teacher_id', $teacherId],
        ])->pluck('standardLink_id');

        return $classTeacherIds->merge($subjectTeacherIds)->unique()->values();
    }

    /**
     * Reject a class/subject pair the current user is not allowed to post
     * to. Teachers: a class they teach and a subject they teach in it.
     * Principals: any class and subject of their own school.
     */
    protected function assertAllowedClassSubject($standardLinkId, $subjectId, string $classField = 'standardLinkId', string $subjectField = 'subjectId'): void
    {
        $schoolId = Auth::user()->school_id;

        $classOk = StandardLink::where('id', $standardLinkId)->where('school_id', $schoolId)->exists();
        if ($classOk && ! $this->userIsPrincipal()) {
            $classOk = $this->assignedStandardLinkIds()->contains((int) $standardLinkId);
        }

        if (! $classOk) {
            throw ValidationException::withMessages([$classField => 'Choose a valid class']);
        }

        $subjectOk = Subject::where('id', $subjectId)->where('school_id', $schoolId)->exists();
        if ($subjectOk && ! $this->userIsPrincipal()) {
            $subjectOk = Teacherlink::where([
                ['school_id', $schoolId],
                ['teacher_id', Auth::id()],
                ['standardLink_id', $standardLinkId],
                ['subject_id', $subjectId],
            ])->exists();
        }

        if (! $subjectOk) {
            throw ValidationException::withMessages([$subjectField => 'Choose a valid subject']);
        }
    }
}
