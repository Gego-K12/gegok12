<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Livewire\Admin\ChangeCredential;
use App\Livewire\Admin\Student\Profile\Documents;
use App\Livewire\Admin\Student\Profile\Fees;
use App\Livewire\Admin\Student\Profile\ProfileTabs;
use App\Livewire\Admin\Student\StudentForm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use App\Models\Userprofile;
use App\Traits\RegisterUser;
use Gegok12\Fee\Models\FeePayment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cross-school tampering against the admin user forms and the student
 * profile tabs (locked props + school-scoped re-resolution in actions).
 */
class AdminUserFormsSecurityTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $adminA;

    private User $studentA;

    private User $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::factory()->create();
        $this->schoolB = School::factory()->create();
        $this->adminA = User::factory()->schoolAdmin()->for($this->schoolA)->create();
        $this->studentA = $this->makeStudent($this->schoolA, 'Amelia');
        $this->studentB = $this->makeStudent($this->schoolB, 'Brody');
    }

    private function makeStudent(School $school, string $firstname): User
    {
        $student = User::factory()->student()->for($school)->create();

        Userprofile::create([
            'user_id' => $student->id,
            'school_id' => $school->id,
            'usergroup_id' => $student->usergroup_id,
            'firstname' => $firstname,
            'lastname' => 'Test',
            'gender' => 'male',
            'status' => 'active',
        ]);

        return $student;
    }

    // ------------------------------------------------------------------
    // StudentForm / RegisterUser::UpdateUser
    // ------------------------------------------------------------------

    public function test_student_form_user_id_is_locked()
    {
        $this->actingAs($this->adminA);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(StudentForm::class)->set('userId', $this->studentB->id);
    }

    public function test_student_form_avatar_path_is_locked()
    {
        $this->actingAs($this->adminA);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(StudentForm::class)->set('avatarPath', 'other-school/secret.png');
    }

    public function test_student_form_cannot_mount_another_schools_student()
    {
        $this->actingAs($this->adminA);

        $this->expectException(ModelNotFoundException::class);

        Livewire::test(StudentForm::class, ['name' => $this->studentB->name]);
    }

    public function test_update_user_trait_refuses_foreign_school_user()
    {
        $originalRegistration = $this->studentB->registration_number;

        $updater = new class
        {
            use RegisterUser;
        };

        $data = (object) [
            'registration_number' => '999999',
            'firstname' => 'Hacked',
            'lastname' => null,
        ];

        try {
            $updater->UpdateUser($data, $this->schoolA->id, 1, $this->studentB->id, '');
            $this->fail('UpdateUser accepted a user from another school.');
        } catch (ModelNotFoundException) {
            // expected
        }

        $this->assertSame($originalRegistration, $this->studentB->fresh()->registration_number);
        $this->assertSame('BRODY', strtoupper(Userprofile::where('user_id', $this->studentB->id)->value('firstname')));
    }

    public function test_update_teacher_trait_refuses_foreign_school_user()
    {
        $teacherB = User::factory()->teacher()->for($this->schoolB)->create();

        $updater = new class
        {
            use RegisterUser;
        };

        $this->expectException(ModelNotFoundException::class);

        $updater->UpdateTeacher((object) [], $this->schoolA->id, null, $teacherB->id, '');
    }

    // ------------------------------------------------------------------
    // Student profile tabs
    // ------------------------------------------------------------------

    public function test_profile_tabs_reject_foreign_student_name_on_mount()
    {
        $this->actingAs($this->adminA);

        $this->expectException(ModelNotFoundException::class);

        Livewire::test(ProfileTabs::class, ['name' => $this->studentB->name]);
    }

    public function test_profile_tabs_name_tampering_is_rejected()
    {
        $this->actingAs($this->adminA);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(Documents::class, ['name' => $this->studentA->name])
            ->set('name', $this->studentB->name);
    }

    public function test_profile_tab_student_id_tampering_is_rejected()
    {
        $this->actingAs($this->adminA);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(Documents::class, ['name' => $this->studentA->name])
            ->set('studentId', $this->studentB->id);
    }

    public function test_profile_tabs_shell_name_is_locked()
    {
        $this->actingAs($this->adminA);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        // Stub the default tab's child to keep fixtures light.
        Livewire::component('admin.student.profile.overview', StubProfileTab::class);

        Livewire::test(ProfileTabs::class, ['name' => $this->studentA->name])
            ->set('name', $this->studentB->name);
    }

    // ------------------------------------------------------------------
    // Documents
    // ------------------------------------------------------------------

    public function test_documents_upload_rejects_svg()
    {
        Storage::fake();
        $this->actingAs($this->adminA);

        Livewire::test(Documents::class, ['name' => $this->studentA->name])
            ->set('attachment', UploadedFile::fake()->create('evil.svg', 4, 'image/svg+xml'))
            ->assertHasErrors('attachment')
            ->assertSet('attachmentPath', null);
    }

    public function test_documents_upload_rejects_html()
    {
        Storage::fake();
        $this->actingAs($this->adminA);

        Livewire::test(Documents::class, ['name' => $this->studentA->name])
            ->set('attachment', UploadedFile::fake()->create('evil.html', 4, 'text/html'))
            ->assertHasErrors('attachment')
            ->assertSet('attachmentPath', null);
    }

    public function test_documents_upload_accepts_pdf()
    {
        Storage::fake();
        $this->actingAs($this->adminA);

        $component = Livewire::test(Documents::class, ['name' => $this->studentA->name])
            ->set('attachment', UploadedFile::fake()->create('report.pdf', 4, 'application/pdf'))
            ->assertHasNoErrors('attachment');

        $this->assertNotEmpty($component->get('attachmentPath'));
    }

    public function test_documents_preview_of_another_schools_document_404s()
    {
        $this->actingAs($this->adminA);

        $foreignDocId = DB::table('documents')->insertGetId([
            'school_id' => $this->schoolB->id,
            'user_id' => $this->studentB->id,
            'type' => 'others',
            'name' => 'secret',
            'file_path' => 'b/secret.pdf',
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            Livewire::test(Documents::class, ['name' => $this->studentA->name])
                ->call('openPreview', $foreignDocId);
            $this->fail('Foreign document preview was allowed.');
        } catch (ModelNotFoundException) {
            // expected
        }

        $this->assertDatabaseHas('documents', ['id' => $foreignDocId, 'deleted_at' => null]);
    }

    // ------------------------------------------------------------------
    // Fees (optional gegok12/fee package)
    // ------------------------------------------------------------------

    private function bootFeePackage(): void
    {
        spl_autoload_register(function ($class) {
            $prefix = 'Gegok12\\Fee\\';
            if (str_starts_with($class, $prefix)) {
                $file = base_path('custompackages/gegok12/fee/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php');
                if (is_file($file)) {
                    require_once $file;
                }
            }
        });

        if (! class_exists(FeePayment::class)) {
            $this->markTestSkipped('gegok12/fee package sources not available.');
        }

        if (! Schema::hasTable('fee_group')) {
            Schema::create('fee_group', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id');
                $table->string('name');
                $table->string('description')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('fees')) {
            Schema::create('fees', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->unsignedInteger('standardLink_id')->nullable();
                $table->unsignedInteger('fee_group_id')->nullable();
                $table->string('name');
                $table->string('term')->nullable();
                $table->string('amount')->nullable();
                $table->string('fee_type');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('status')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('fee_payments')) {
            Schema::create('fee_payments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('fee_id');
                $table->unsignedInteger('user_id');
                $table->string('paid_amount')->nullable();
                $table->boolean('concession_applied')->nullable();
                $table->date('paid_on')->nullable();
                $table->string('comments')->nullable();
                $table->boolean('notify_parent')->nullable();
                $table->string('payment_type')->nullable();
                $table->boolean('status');
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    private function makeFeePayment(School $school, User $student, string $amount = '1000'): array
    {
        $groupId = DB::table('fee_group')->insertGetId([
            'school_id' => $school->id, 'name' => 'Tuition', 'description' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $yearId = AcademicYear::where('school_id', $school->id)->where('status', 1)->value('id') ?? 1;

        $feeId = DB::table('fees')->insertGetId([
            'school_id' => $school->id, 'academic_year_id' => $yearId, 'standardLink_id' => null,
            'fee_group_id' => $groupId, 'name' => 'Term 1', 'amount' => $amount, 'fee_type' => 'structural',
            'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $paymentId = DB::table('fee_payments')->insertGetId([
            'fee_id' => $feeId, 'user_id' => $student->id, 'status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return [$feeId, $paymentId];
    }

    public function test_fees_reset_of_another_schools_payment_404s_and_keeps_row()
    {
        $this->bootFeePackage();
        $this->actingAs($this->adminA);

        [, $foreignPaymentId] = $this->makeFeePayment($this->schoolB, $this->studentB);

        try {
            Livewire::test(Fees::class, ['name' => $this->studentA->name])
                ->call('resetFee', $foreignPaymentId);
            $this->fail('resetFee deleted another school\'s fee payment.');
        } catch (ModelNotFoundException $e) {
            // 404
        }

        $this->assertDatabaseHas('fee_payments', ['id' => $foreignPaymentId, 'deleted_at' => null]);
    }

    public function test_fees_editing_ids_are_locked()
    {
        $this->bootFeePackage();
        $this->actingAs($this->adminA);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(Fees::class, ['name' => $this->studentA->name])
            ->set('editingFeePaymentId', 123);
    }

    public function test_update_fee_rejects_non_numeric_and_negative_amount()
    {
        $this->bootFeePackage();
        $this->actingAs($this->adminA);

        [$feeId, $paymentId] = $this->makeFeePayment($this->schoolA, $this->studentA);

        $component = Livewire::test(Fees::class, ['name' => $this->studentA->name])
            ->call('openEditAmount', $feeId)
            ->assertSet('editingFeePaymentId', $paymentId);

        $component->set('amount', 'abc')->call('updateFee')->assertHasErrors(['amount' => 'numeric']);
        $component->set('amount', '-5')->call('updateFee')->assertHasErrors(['amount' => 'min']);
        $component->set('amount', '5000')->call('updateFee')->assertHasErrors(['amount' => 'max']);

        $this->assertDatabaseHas('fee_payments', ['id' => $paymentId, 'status' => 0, 'paid_amount' => null]);

        $component->set('amount', '800')->call('updateFee')->assertHasNoErrors();

        $this->assertDatabaseHas('fee_payments', ['id' => $paymentId, 'status' => 1, 'paid_amount' => '800']);
    }

    public function test_assign_fee_from_another_school_404s()
    {
        $this->bootFeePackage();
        $this->actingAs($this->adminA);

        [$foreignFeeId] = $this->makeFeePayment($this->schoolB, $this->studentB);

        try {
            Livewire::test(Fees::class, ['name' => $this->studentA->name])
                ->call('assignFee', $foreignFeeId);
            $this->fail('assignFee accepted another school\'s fee.');
        } catch (ModelNotFoundException) {
            // 404
        }

        $this->assertDatabaseMissing('fee_payments', ['fee_id' => $foreignFeeId, 'user_id' => $this->studentA->id]);
    }

    // ------------------------------------------------------------------
    // ChangeCredential
    // ------------------------------------------------------------------

    public function test_change_credential_refuses_school_admin_targets()
    {
        $otherAdmin = User::factory()->schoolAdmin()->for($this->schoolA)->create();
        $this->actingAs($this->adminA);

        $this->expectException(ModelNotFoundException::class);

        Livewire::test(ChangeCredential::class, ['name' => $otherAdmin->name]);
    }

    public function test_change_credential_name_is_locked()
    {
        $otherAdmin = User::factory()->schoolAdmin()->for($this->schoolA)->create();
        $this->actingAs($this->adminA);

        try {
            Livewire::test(ChangeCredential::class, ['name' => $this->studentA->name])
                ->set('name', $otherAdmin->name);
            $this->fail('ChangeCredential name was writable.');
        } catch (CannotUpdateLockedPropertyException) {
            // expected
        }

        $this->assertSame($otherAdmin->email, $otherAdmin->fresh()->email);
    }
}

/**
 * Minimal stand-in for a profile tab child in the ProfileTabs shell test.
 */
class StubProfileTab extends Component
{
    public string $name = '';

    public function render()
    {
        return '<div></div>';
    }
}
