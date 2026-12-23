<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Post;
use App\Models\School;
use App\Models\Standard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin, teacher and student feed views printed a Classwall post's
 * description with {!! htmlspecialchars_decode(nl2br(e(...))) !!}, which
 * undid the escaping, so a teacher could store script that ran for every
 * admin, teacher and student who opened their feed page. The views now
 * run the description through \Purify::clean(), as the Livewire Classwall
 * views already do.
 */
class FeedXssSanitizationTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = "Hello class\n<img src=x onerror=alert(1)><script>alert(2)</script>";

    private School $school;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        Standard::create([
            'school_id' => $this->school->id,
            'name' => 'Grade 1',
            'slug' => 'grade-1-'.uniqid(),
            'status' => 1,
        ]);

        $year = AcademicYear::where('school_id', $this->school->id)->where('status', 1)->firstOrFail();
        $this->teacher = User::factory()->teacher()->for($this->school)->create();

        Post::forceCreate([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'entity_id' => $this->teacher->id,
            'entity_name' => 'App\Models\User',
            'description' => self::PAYLOAD,
            'visibility' => 'all_class',
            'attachment_file' => [],
            'is_posted' => 1,
            'posted_at' => now(),
            'created_by' => $this->teacher->id,
        ]);
    }

    private function assertFeedIsSanitized(User $viewer, string $url): void
    {
        $response = $this->actingAs($viewer)->get($url);

        $response->assertOk();
        $response->assertSee('Hello class', false);
        $response->assertSee('<br', false);
        $response->assertDontSee('onerror', false);
        $response->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_admin_feed_does_not_render_script_from_a_post_description(): void
    {
        $admin = User::factory()->schoolAdmin()->for($this->school)->create();

        $this->assertFeedIsSanitized($admin, '/admin/feeds');
    }

    public function test_teacher_feed_does_not_render_script_from_a_post_description(): void
    {
        $this->assertFeedIsSanitized($this->teacher, '/teacher/feeds');
    }

    public function test_student_feed_does_not_render_script_from_a_post_description(): void
    {
        $student = User::factory()->student()->for($this->school)->create();

        $this->assertFeedIsSanitized($student, '/student/feeds');
    }
}
