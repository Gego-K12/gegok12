<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Discipline;
use App\Models\School;
use App\Models\SchoolDetail;
use App\Models\Standard;
use App\Models\TeacherLeaveApplication;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsNoticeBoardFixtures;
use Tests\TestCase;

/**
 * Cross-tenant and upload hardening for classic (non-Livewire) controllers
 * and routes: timetable, school details, discipline, teacher leave, and
 * the removed unauthenticated /checksms and /cache-clear routes.
 */
class ControllerSecurityTest extends TestCase
{
    use BuildsNoticeBoardFixtures;
    use RefreshDatabase;

    private function year(School $school): AcademicYear
    {
        return $this->createActiveAcademicYear($school);
    }

    private function satisfyAdminOnboarding(School $school): void
    {
        Standard::create([
            'school_id' => $school->id,
            'name' => 'Grade 1',
            'slug' => 'grade-1-'.uniqid(),
            'status' => 1,
        ]);
    }

    private function adminFor(School $school): User
    {
        $this->satisfyAdminOnboarding($school);

        return User::factory()->schoolAdmin()->for($school)->create();
    }

    public function test_admin_cannot_read_or_overwrite_another_schools_timetable(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = $this->adminFor($schoolA);

        $teacherB = User::factory()->teacher()->for($schoolB)->create();
        $linkB = $this->createStandardLink($schoolB, $this->year($schoolB), $teacherB);

        $rowB = Timetable::create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $this->year($schoolB)->id,
            'standardLink_id' => $linkB->id,
            'day' => 'monday',
            'schedule' => [],
            'status' => 1,
        ]);

        $this->actingAs($adminA)->get('/admin/timetable/edit/list/'.$linkB->id)->assertNotFound();
        $this->actingAs($adminA)->get('/admin/timetable/edit/'.$linkB->id)->assertNotFound();
        $this->actingAs($adminA)->post('/admin/timetable/edit/'.$linkB->id, [
            'standardLink_id' => $linkB->id,
            'count' => 0,
            'periodCount' => 1,
        ])->assertNotFound();

        $this->assertNotNull($rowB->fresh());
        $this->assertSame(1, (int) $rowB->fresh()->status);
    }

    public function test_admin_can_still_read_own_timetable(): void
    {
        $school = School::factory()->create();
        $admin = $this->adminFor($school);
        $teacher = User::factory()->teacher()->for($school)->create();
        $link = $this->createStandardLink($school, $this->year($school), $teacher);

        $this->actingAs($admin)->get('/admin/timetable/edit/list/'.$link->id)->assertOk();
    }

    public function test_school_logo_upload_rejects_html_and_svg(): void
    {
        Storage::fake();
        $school = School::factory()->create();
        $admin = $this->adminFor($school);

        SchoolDetail::updateOrCreate(['school_id' => $school->id, 'meta_key' => 'school_logo'], ['meta_value' => 'old.png']);

        foreach ([
            ['school_logo', UploadedFile::fake()->createWithContent('logo.html', '<script>alert(1)</script>')],
            ['school_logo', UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>')],
            ['principal_signature', UploadedFile::fake()->createWithContent('sig.html', '<script>alert(1)</script>')],
        ] as [$field, $file]) {
            $this->actingAs($admin)
                ->post('/admin/schooldetails/update/'.$school->id, [$field => $file], ['Accept' => 'application/json'])
                ->assertStatus(422)
                ->assertJsonValidationErrors($field);
        }

        $this->assertSame('old.png', SchoolDetail::where('school_id', $school->id)->where('meta_key', 'school_logo')->value('meta_value'));
        $this->assertEmpty(Storage::allFiles());
    }

    public function test_school_details_update_rejects_foreign_school_id(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = $this->adminFor($schoolA);

        $this->actingAs($adminA)->post('/admin/schooldetails/update/'.$schoolB->id, [])->assertNotFound();
        $this->actingAs($adminA)->get('/admin/schooldetails/edit/'.$schoolB->id)->assertNotFound();
    }

    public function test_debug_routes_are_removed(): void
    {
        $this->get('/checksms')->assertNotFound();
        $this->get('/cache-clear')->assertNotFound();
    }

    public function test_admin_cannot_delete_another_schools_discipline_record(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = $this->adminFor($schoolA);
        $studentB = User::factory()->student()->for($schoolB)->create();
        $teacherB = User::factory()->teacher()->for($schoolB)->create();

        $discipline = Discipline::create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $this->year($schoolB)->id,
            'user_id' => $studentB->id,
            'incident_date' => now(),
            'reported_by' => $teacherB->id,
            'incident_detail' => 'secret incident',
            'notify_parents' => 0,
        ]);

        $this->actingAs($adminA)->delete('/admin/discipline/delete/'.$discipline->id)->assertNotFound();
        $this->actingAs($adminA)->get('/admin/discipline/show/'.$discipline->id)->assertNotFound();
        $this->actingAs($adminA)->post('/admin/discipline/updateStatus/'.$discipline->id, ['status' => 1])->assertNotFound();

        $this->assertNotNull($discipline->fresh());
        $this->assertSame(0, (int) $discipline->fresh()->notify_parents);
    }

    public function test_teacher_cannot_cancel_another_teachers_leave(): void
    {
        $school = School::factory()->create();
        $teacherA = User::factory()->teacher()->for($school)->create();
        $teacherB = User::factory()->teacher()->for($school)->create();

        $leave = TeacherLeaveApplication::create([
            'school_id' => $school->id,
            'academic_year_id' => $this->year($school)->id,
            'user_id' => $teacherB->id,
            'from_date' => now(),
            'to_date' => now()->addDay(),
            'remarks' => 'original',
            'status' => 'pending',
        ]);

        $status = $this->actingAs($teacherA)->get('/teacher/leave/delete/'.$leave->id)->status();
        $this->assertContains($status, [403, 404]);

        $this->assertNotNull($leave->fresh());
        $this->assertSame('pending', $leave->fresh()->status);

        // The applicant can still cancel their own leave.
        $this->actingAs($teacherB)->get('/teacher/leave/delete/'.$leave->id)->assertOk();
        $this->assertSoftDeleted('teacher_leave_applications', ['id' => $leave->id]);
    }
}
