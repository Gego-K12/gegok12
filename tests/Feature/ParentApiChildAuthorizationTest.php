<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Discipline;
use App\Models\School;
use App\Models\StudentParentLink;
use App\Models\TeacherLeaveApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Parent mobile API (/api/v2) object-level authorization.
 *
 * Before: every {student_id} route was scoped only by the caller's
 * school, and several {id} routes (leave show/edit/delete, discipline
 * show) by nothing at all, so any parent could read or alter any
 * student's records by incrementing ids. Now {student_id} must be one
 * of the caller's own children (verify.child middleware) and {id}
 * records must belong to one of them.
 */
class ParentApiChildAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function year(School $school): AcademicYear
    {
        return AcademicYear::where('school_id', $school->id)->where('status', 1)->firstOrFail();
    }

    /** @return array{0: User, 1: User} parent and their linked child */
    private function parentWithChild(School $school): array
    {
        $parent = User::factory()->parent()->for($school)->create();
        $child = User::factory()->student()->for($school)->create();

        StudentParentLink::factory()->create([
            'school_id' => $school->id,
            'parent_id' => $parent->id,
            'student_id' => $child->id,
        ]);

        return [$parent, $child];
    }

    private function leaveFor(User $student): TeacherLeaveApplication
    {
        return TeacherLeaveApplication::create([
            'school_id' => $student->school_id,
            'academic_year_id' => $this->year($student->school)->id,
            'user_id' => $student->id,
            'from_date' => now(),
            'to_date' => now()->addDay(),
            'remarks' => 'original',
            'status' => 'pending',
        ]);
    }

    private function disciplineFor(User $student, User $reporter): Discipline
    {
        return Discipline::create([
            'school_id' => $student->school_id,
            'academic_year_id' => $this->year($student->school)->id,
            'user_id' => $student->id,
            'incident_date' => now(),
            'reported_by' => $reporter->id,
            'incident_detail' => 'secret incident',
            'notify_parents' => 1,
        ]);
    }

    public function test_student_id_routes_reject_a_student_who_is_not_the_callers_child(): void
    {
        $school = School::factory()->create();
        [$parent, $child] = $this->parentWithChild($school);
        $stranger = User::factory()->student()->for($school)->create();

        Sanctum::actingAs($parent);

        foreach (['/api/v2/attendance/', '/api/v2/disciplines/', '/api/v2/performance/'] as $prefix) {
            $this->getJson($prefix.$stranger->id)->assertForbidden();
            $this->getJson($prefix.$child->id)->assertOk();
        }

        $this->postJson('/api/v2/leave/add/'.$stranger->id, [])->assertForbidden();
    }

    public function test_notifications_accept_self_and_own_child_only(): void
    {
        $school = School::factory()->create();
        [$parent, $child] = $this->parentWithChild($school);
        $stranger = User::factory()->student()->for($school)->create();

        Sanctum::actingAs($parent);

        $this->getJson('/api/v2/notifications/'.$parent->id)->assertOk();
        $this->getJson('/api/v2/notifications/'.$child->id)->assertOk();
        $this->getJson('/api/v2/notifications/'.$stranger->id)->assertForbidden();
    }

    public function test_parent_cannot_view_edit_or_delete_another_childs_leave_in_same_or_other_school(): void
    {
        $school = School::factory()->create();
        [$parent] = $this->parentWithChild($school);

        $sameSchoolLeave = $this->leaveFor(User::factory()->student()->for($school)->create());
        $otherSchoolLeave = $this->leaveFor(User::factory()->student()->for(School::factory()->create())->create());

        Sanctum::actingAs($parent);

        foreach ([$sameSchoolLeave, $otherSchoolLeave] as $leave) {
            $this->getJson('/api/v2/leave/show/'.$leave->id)->assertNotFound();
            $this->getJson('/api/v2/leave/delete/'.$leave->id)->assertNotFound();
            $this->deleteJson('/api/v2/leave/delete/'.$leave->id)->assertNotFound();

            $this->assertNotNull($leave->fresh(), 'leave must not be deleted');
            $this->assertSame('pending', $leave->fresh()->status);
        }
    }

    public function test_parent_can_view_and_cancel_their_own_childs_leave(): void
    {
        $school = School::factory()->create();
        [$parent, $child] = $this->parentWithChild($school);
        $leave = $this->leaveFor($child);

        Sanctum::actingAs($parent);

        $this->getJson('/api/v2/leave/show/'.$leave->id)
            ->assertOk()
            ->assertJsonPath('data.remarks', 'original');

        // The GET form is what installed app builds call.
        $this->getJson('/api/v2/leave/delete/'.$leave->id)->assertOk();
        $this->assertSoftDeleted($leave);
    }

    public function test_discipline_show_only_returns_records_for_callers_children(): void
    {
        $school = School::factory()->create();
        [$parent, $child] = $this->parentWithChild($school);
        $teacher = User::factory()->teacher()->for($school)->create();

        $own = $this->disciplineFor($child, $teacher);
        $strangerRecord = $this->disciplineFor(User::factory()->student()->for($school)->create(), $teacher);

        Sanctum::actingAs($parent);

        $this->getJson('/api/v2/discipline/show/'.$own->id)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v2/discipline/show/'.$strangerRecord->id)->assertOk()->assertJsonCount(0, 'data');
    }
}
