<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Changing a password must sign the account out of every other browser and
 * device, while the browser that made the change stays signed in.
 */
class PasswordChangeEndsOtherSessionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->get('/_test/protected', fn () => 'ok');
    }

    private function makeTeacher(): User
    {
        $school = School::factory()->create();
        $teacher = User::factory()->teacher()->for($school)->create(['password' => Hash::make('old-password')]);

        Userprofile::create([
            'user_id' => $teacher->id,
            'school_id' => $school->id,
            'usergroup_id' => $teacher->usergroup_id,
            'firstname' => 'Test',
            'lastname' => 'Teacher',
        ]);

        return $teacher;
    }

    private function sessionHashFor(User $user): string
    {
        return Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword());
    }

    public function test_other_browser_is_signed_out_after_password_change(): void
    {
        $teacher = $this->makeTeacher();
        $browserBHash = $this->sessionHashFor($teacher);

        $teacher->update(['password' => Hash::make('new-password')]);

        // Browser B: its session still holds the hash from before the change.
        $this->actingAs($teacher->fresh())
            ->withSession(['password_hash_web' => $browserBHash])
            ->get('/_test/protected')
            ->assertRedirect();

        $this->assertGuest('web');
    }

    public function test_browser_is_not_signed_out_while_password_is_unchanged(): void
    {
        $teacher = $this->makeTeacher();

        $this->actingAs($teacher)
            ->withSession(['password_hash_web' => $this->sessionHashFor($teacher)])
            ->get('/_test/protected')
            ->assertOk();
    }

    public function test_browser_that_changed_the_password_stays_signed_in(): void
    {
        $teacher = $this->makeTeacher();

        $this->actingAs($teacher)
            ->withSession(['password_hash_web' => $this->sessionHashFor($teacher)])
            ->post('/teacher/changepassword', [
                'oldpassword' => 'old-password',
                'newpassword' => 'new-password',
                'confirmpassword' => 'new-password',
            ])
            ->assertOk();

        $fresh = $teacher->fresh();
        $this->assertTrue(Hash::check('new-password', $fresh->password));

        // The hash saved for this session must match the new password, or the
        // next request from this browser would sign it out.
        $this->assertSame($this->sessionHashFor($fresh), session('password_hash_web'));

        $this->get('/_test/protected')->assertOk();
        $this->assertAuthenticatedAs($fresh, 'web');
    }

    public function test_remember_me_token_is_rotated(): void
    {
        $teacher = $this->makeTeacher();
        $teacher->forceFill(['remember_token' => 'old-remember-token'])->save();

        $teacher->update(['password' => Hash::make('new-password')]);

        $this->assertNotSame('old-remember-token', $teacher->fresh()->remember_token);
    }

    public function test_remember_token_is_kept_when_password_is_unchanged(): void
    {
        $teacher = $this->makeTeacher();
        $teacher->forceFill(['remember_token' => 'old-remember-token'])->save();

        $teacher->update(['name' => 'renamed-teacher']);

        $this->assertSame('old-remember-token', $teacher->fresh()->remember_token);
    }

    public function test_app_password_change_revokes_other_devices_but_keeps_this_one(): void
    {
        $teacher = $this->makeTeacher();
        $thisDevice = $teacher->createToken('phone')->plainTextToken;
        $teacher->createToken('tablet');

        $this->withToken($thisDevice)
            ->postJson('/api/v2/password/change', [
                'oldpassword' => 'old-password',
                'newpassword' => 'new-password',
                'confirmpassword' => 'new-password',
            ])
            ->assertOk();

        $remaining = $teacher->tokens()->pluck('name')->all();
        $this->assertSame(['phone'], $remaining);
    }

    public function test_password_changed_by_someone_else_revokes_all_app_tokens(): void
    {
        $teacher = $this->makeTeacher();
        $teacher->createToken('phone');
        $teacher->createToken('tablet');

        $teacher->update(['password' => Hash::make('reset-by-admin')]);

        $this->assertSame(0, $teacher->tokens()->count());
    }

    public function test_impersonated_requests_are_not_signed_out(): void
    {
        $teacher = $this->makeTeacher();
        $admin = User::factory()->for($teacher->school)->create(['password' => Hash::make('admin-password')]);

        // While impersonating, the request's user is the teacher but the session
        // hash is still the admin's.
        $this->actingAs($admin)
            ->withSession([
                'impersonate' => $teacher->id,
                'password_hash_web' => $this->sessionHashFor($admin),
            ])
            ->get('/_test/protected')
            ->assertOk();

        $this->assertSame($this->sessionHashFor($admin), session('password_hash_web'));
    }
}
