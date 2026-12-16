<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A school admin may only sign in as non-admin users of their own school.
 */
class ImpersonationScopeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $this->admin = User::factory()->schoolAdmin()->for($this->school)->create();
    }

    public static function ownSchoolTargets(): array
    {
        return [
            'teacher' => ['teacher', '/teacher/%d/impersonate', '/teacher/dashboard'],
            'librarian' => ['librarian', '/library/%d/impersonate', '/library/dashboard'],
            'student' => ['student', '/student/%d/impersonate', '/student/dashboard'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('ownSchoolTargets')]
    public function test_admin_can_sign_in_as_a_user_of_their_own_school(string $state, string $uri, string $dashboard): void
    {
        $target = User::factory()->{$state}()->for($this->school)->create();

        $this->actingAs($this->admin)
            ->get(sprintf($uri, $target->id))
            ->assertRedirect($dashboard);

        $this->assertSame($target->id, session('impersonate'));
    }

    public function test_user_of_another_school_cannot_be_impersonated(): void
    {
        $otherTeacher = User::factory()->teacher()->for(School::factory())->create();

        foreach (['/teacher/%d/impersonate', '/library/%d/impersonate', '/student/%d/impersonate'] as $uri) {
            $this->actingAs($this->admin)
                ->get(sprintf($uri, $otherTeacher->id))
                ->assertNotFound();
        }

        $this->assertFalse(session()->has('impersonate'));
    }

    public static function privilegedTargets(): array
    {
        return [
            'site admin' => [User::SITEADMIN_USERGROUP_ID],
            'site sub-admin' => [User::SITESUBADMIN_USERGROUP_ID],
            'school admin' => [User::SCHOOLADMIN_USERGROUP_ID],
            'school sub-admin' => [User::SCHOOLSUBADMIN_USERGROUP_ID],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('privilegedTargets')]
    public function test_admins_cannot_be_impersonated_even_in_the_same_school(int $usergroupId): void
    {
        $privileged = User::factory()->for($this->school)->create(['usergroup_id' => $usergroupId]);

        $this->actingAs($this->admin)
            ->get(sprintf('/student/%d/impersonate', $privileged->id))
            ->assertNotFound();

        $this->assertFalse(session()->has('impersonate'));
    }

    public function test_unknown_id_is_not_found(): void
    {
        $this->actingAs($this->admin)
            ->get('/teacher/999999/impersonate')
            ->assertNotFound();
    }
}
