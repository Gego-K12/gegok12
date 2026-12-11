<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Livewire\Teacher\Homework\HomeworkList;
use App\Livewire\Teacher\Leave\LeaveApprovalForm;
use App\Livewire\Teacher\Lessonplan\LessonPlanApprovalForm;
use App\Livewire\Teacher\Lessonplan\LessonPlanForm;
use App\Models\Homework;
use App\Models\HomeworkApproval;
use App\Models\LessonPlan;
use App\Models\Role;
use App\Models\School;
use App\Models\TeacherLeaveApplication;
use App\Models\Teacherlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNoticeBoardFixtures;
use Tests\TestCase;

/**
 * Security regression tests for the teacher-portal Livewire components:
 * role flags and record ids must not be client-tamperable, and every action
 * must re-scope records to the current school / owner.
 */
class TeacherLivewireSecurityTest extends TestCase
{
    use BuildsNoticeBoardFixtures;
    use RefreshDatabase;

    private function giveRole(User $user, string $name): void
    {
        $role = Role::firstOrCreate(['name' => $name], ['display_name' => ucfirst($name)]);
        $user->addRole($role);
    }

    /**
     * @return array{0: School, 1: User, 2: Teacherlink}
     */
    private function teacherWithClass(?School $school = null): array
    {
        $school ??= School::factory()->create();
        $year = $this->createActiveAcademicYear($school);
        $teacher = User::factory()->teacher()->for($school)->create();
        $link = $this->createStandardLink($school, $year, $teacher);
        $teacherLink = $this->linkTeacherToSubject($teacher, $link, $school, $year);

        return [$school, $teacher, $teacherLink];
    }

    private function makeHomework(Teacherlink $tl, User $teacher, string $status = 'publish'): Homework
    {
        return Homework::forceCreate([
            'school_id' => $tl->school_id,
            'academic_year_id' => $tl->academic_year_id,
            'standardLink_id' => $tl->standardLink_id,
            'subject_id' => $tl->subject_id,
            'teacher_id' => $teacher->id,
            'description' => 'Read chapter 1',
            'date' => now(),
            'submission_date' => now()->addDays(2),
            'status' => $status,
        ]);
    }

    private function makeLessonPlan(Teacherlink $tl, string $title = 'Original'): LessonPlan
    {
        return LessonPlan::forceCreate([
            'teacher_link_id' => $tl->id,
            'unit_no' => '1',
            'unit_name' => 'Unit',
            'title' => $title,
            'duration' => '00:45:00',
            'description' => 'Desc',
            'status' => 'draft',
        ]);
    }

    public function test_non_principal_cannot_flip_is_principal_flag(): void
    {
        [, $teacher] = $this->teacherWithClass();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($teacher)
            ->test(HomeworkList::class)
            ->set('isPrincipal', true);
    }

    public function test_non_principal_submit_approval_is_forbidden_and_homework_unchanged(): void
    {
        [, $teacher, $tl] = $this->teacherWithClass();
        $homework = $this->makeHomework($tl, $teacher);
        $approval = HomeworkApproval::forceCreate(['homework_id' => $homework->id, 'status' => 'pending']);

        Livewire::actingAs($teacher)
            ->test(HomeworkList::class)
            ->call('openApprovalModal', $homework->id, 'approve')
            ->assertForbidden();

        Livewire::actingAs($teacher)
            ->test(HomeworkList::class)
            ->call('submitApproval')
            ->assertForbidden();

        $this->assertSame('pending', $approval->fresh()->status);
        $this->assertNull($approval->fresh()->approved_by);
    }

    public function test_approval_target_cannot_be_tampered(): void
    {
        [, $teacher] = $this->teacherWithClass();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($teacher)
            ->test(HomeworkList::class)
            ->set('approvalTargetId', 1);
    }

    public function test_teacher_cannot_delete_another_teachers_homework(): void
    {
        [$school, $owner, $tl] = $this->teacherWithClass();
        $other = User::factory()->teacher()->for($school)->create();
        $homework = $this->makeHomework($tl, $owner, 'draft');

        Livewire::actingAs($other)
            ->test(HomeworkList::class)
            ->call('delete', $homework->id)
            ->assertForbidden();

        $this->assertNotNull(Homework::find($homework->id));
    }

    public function test_teacher_can_delete_own_homework(): void
    {
        [, $owner, $tl] = $this->teacherWithClass();
        $homework = $this->makeHomework($tl, $owner, 'draft');

        Livewire::actingAs($owner)
            ->test(HomeworkList::class)
            ->call('delete', $homework->id)
            ->assertOk();

        $this->assertNull(Homework::find($homework->id));
    }

    public function test_lesson_plan_form_id_cannot_be_tampered(): void
    {
        [, $teacherA, $tlA] = $this->teacherWithClass();
        [, , $tlB] = $this->teacherWithClass();
        $own = $this->makeLessonPlan($tlA);
        $foreign = $this->makeLessonPlan($tlB, 'Foreign');

        try {
            Livewire::actingAs($teacherA)
                ->test(LessonPlanForm::class, ['id' => $own->id])
                ->set('lessonPlanId', $foreign->id);
            $this->fail('Expected locked-property exception');
        } catch (CannotUpdateLockedPropertyException) {
            // expected
        }

        $this->assertSame('Foreign', $foreign->fresh()->title);
        $this->assertSame('draft', $foreign->fresh()->status);
    }

    public function test_lesson_plan_form_cannot_mount_foreign_plan(): void
    {
        [$school, $teacherA] = $this->teacherWithClass();
        // Same school, different teacher's plan.
        [, , $tlB] = $this->teacherWithClass($school);
        $foreign = $this->makeLessonPlan($tlB, 'Foreign');

        Livewire::actingAs($teacherA)
            ->test(LessonPlanForm::class, ['id' => $foreign->id])
            ->assertNotFound();

        $this->assertSame('Foreign', $foreign->fresh()->title);
    }

    public function test_principal_cannot_approve_other_schools_lesson_plan(): void
    {
        [, $principal] = $this->teacherWithClass();
        $this->giveRole($principal, 'principal');
        [, , $tlB] = $this->teacherWithClass();
        $foreign = $this->makeLessonPlan($tlB, 'Foreign');
        $foreign->forceFill(['status' => 'pending'])->save();

        Livewire::actingAs($principal)
            ->test(LessonPlanApprovalForm::class, ['id' => $foreign->id, 'action' => 'approve'])
            ->assertNotFound();

        $this->assertSame('pending', $foreign->fresh()->status);
    }

    public function test_leave_approval_on_other_schools_leave_is_not_found(): void
    {
        [, $checker] = $this->teacherWithClass();
        $this->giveRole($checker, 'leave_checker');

        $schoolB = School::factory()->create();
        $yearB = $this->createActiveAcademicYear($schoolB);
        $applicantB = User::factory()->teacher()->for($schoolB)->create();
        $leave = TeacherLeaveApplication::forceCreate([
            'school_id' => $schoolB->id,
            'academic_year_id' => $yearB->id,
            'user_id' => $applicantB->id,
            'from_date' => now()->addDay(),
            'to_date' => now()->addDays(2),
            'status' => 'pending',
        ]);

        Livewire::actingAs($checker)
            ->test(LeaveApprovalForm::class, ['id' => $leave->id, 'action' => 'approve'])
            ->assertNotFound();

        $this->assertSame('pending', $leave->fresh()->status);
    }

    public function test_leave_checker_cannot_approve_own_leave(): void
    {
        [$school, $checker] = $this->teacherWithClass();
        $this->giveRole($checker, 'leave_checker');
        $leave = TeacherLeaveApplication::forceCreate([
            'school_id' => $school->id,
            'academic_year_id' => $this->createActiveAcademicYear($school)->id,
            'user_id' => $checker->id,
            'from_date' => now()->addDay(),
            'to_date' => now()->addDays(2),
            'status' => 'pending',
        ]);

        Livewire::actingAs($checker)
            ->test(LeaveApprovalForm::class, ['id' => $leave->id, 'action' => 'approve'])
            ->assertForbidden();

        $this->assertSame('pending', $leave->fresh()->status);
    }
}
