<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Livewire\Admin\Admission\AdmissionList;
use App\Livewire\Admission\AdmissionForm;
use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\AdmissionPaymentCode;
use App\Models\Qualification;
use App\Models\School;
use App\Models\SchoolDetail;
use App\Models\Standard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class AdmissionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.razorpay.key' => 'rzp_test_key', 'services.razorpay.secret' => self::SECRET]);
        RateLimiter::clear('admission-submit:127.0.0.1');
    }

    private function setMeta(School $school, string $key, $value): void
    {
        SchoolDetail::updateOrCreate(['school_id' => $school->id, 'meta_key' => $key], ['meta_value' => $value]);
    }

    /** @return array{0: School, 1: Standard} */
    private function openSchool(string $fee = '500'): array
    {
        $school = School::factory()->create()->fresh();
        User::factory()->schoolAdmin()->for($school)->create();

        $this->setMeta($school, 'admission_open', '1');
        $this->setMeta($school, 'admission_close_on', '-');
        $this->setMeta($school, 'admission_fee_amount', $fee);

        $standard = Standard::create([
            'school_id' => $school->id,
            'name' => '1',
            'slug' => 'std-'.uniqid(),
            'status' => 1,
        ]);

        return [$school, $standard];
    }

    private function fillForm($component, Standard $standard)
    {
        $qualification = Qualification::create(['display_name' => 'B.Sc', 'type' => 'ug', 'status' => 1]);

        return $component
            ->set('standard_id', (string) $standard->id)
            ->set('name', 'Arun')
            ->set('date_of_birth', '2018-01-01')
            ->set('gender', 'male')
            ->set('height', '120')
            ->set('weight', '30')
            ->set('birth_place', 'Chennai')
            ->set('nationality', 'Indian')
            ->set('mother_tongue', 'Tamil')
            ->set('identification_marks', 'Mole on hand')
            ->set('blood_group', 'O+')
            ->set('permanent_address', 'Addr')
            ->set('address_for_communication', 'Addr')
            ->set('siblings', 'no')
            ->set('father_name', 'Kumar')
            ->set('father_qualification_id', (string) $qualification->id)
            ->set('father_occupation', 'home_maker')
            ->set('father_mobile_no', '9876543210')
            ->set('mother_name', 'Lakshmi')
            ->set('mother_qualification_id', (string) $qualification->id)
            ->set('mother_occupation', 'home_maker')
            ->set('emergency_contact_1', '9876543211')
            ->set('relation_with_student_1', 'Uncle')
            ->set('emergency_contact_2', '9876543212')
            ->set('relation_with_student_2', 'Aunt')
            ->set('medical_history', 'no')
            ->set('extra_curricular_activities', 'no')
            ->set('mode_of_transport', 'school_bus');
    }

    private function fakeRazorpay(string $orderId, array $payment): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => $orderId], 200),
            'api.razorpay.com/v1/payments/*' => Http::response($payment, 200),
        ]);
    }

    private function signature(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', $orderId.'|'.$paymentId, self::SECRET);
    }

    private function makeAdmission(School $school, array $overrides = []): Admission
    {
        $standard = Standard::create(['school_id' => $school->id, 'name' => '2', 'slug' => 'std-'.uniqid(), 'status' => 1]);
        $year = AcademicYear::where('school_id', $school->id)->where('status', 1)->firstOrFail();

        $admission = new Admission;
        $admission->forceFill(array_merge([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'standard_id' => $standard->id,
            'name' => 'Applicant',
            'date_of_birth' => '2018-01-01',
            'gender' => 'male',
            'height' => '120',
            'weight' => '30',
            'reason_for_leaving' => '',
            'permanent_address' => 'a',
            'address_for_communication' => 'a',
            'half_yearly_mark_details' => '{}',
            'father_name' => 'F',
            'father_occupation' => 'x',
            'father_mobile_no' => '9876543210',
            'mother_name' => 'M',
            'emergency_contact_1' => '1',
            'relation_with_student_1' => 'a',
            'emergency_contact_2' => '2',
            'relation_with_student_2' => 'b',
            'application_no' => 'APP-'.uniqid(),
            'application_status' => 'Draft',
            'payment_status' => '',
            'application_payment_status' => 'pending',
            'remarks' => '',
        ], $overrides))->save();

        return $admission;
    }

    // ---- Locked properties ---------------------------------------------------

    public function test_server_controlled_properties_cannot_be_tampered_with(): void
    {
        [$school] = $this->openSchool();
        $other = School::factory()->create();

        $tampering = [
            'schoolId' => $other->id,
            'onlinePaymentSuccessful' => true,
            'applicationFeeAmount' => '1',
            'currentStep' => 7,
            'razorpayOrderId' => 'order_x',
            'razorpayPaymentId' => 'pay_x',
            'slug' => 'other-school',
        ];

        foreach ($tampering as $property => $value) {
            try {
                Livewire::test(AdmissionForm::class, ['slug' => $school->slug])->set($property, $value);
                $this->fail("Expected {$property} to be locked.");
            } catch (CannotUpdateLockedPropertyException $e) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_razorpay_order_amount_comes_from_school_settings(): void
    {
        [$school] = $this->openSchool('750');
        $this->fakeRazorpay('order_1', []);

        Livewire::test(AdmissionForm::class, ['slug' => $school->slug])
            ->set('paymentMode', 'online')
            ->call('createRazorpayOrder')
            ->assertSet('razorpayOrderId', 'order_1')
            ->assertSet('razorpayOrderAmount', 75000);

        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/v1/orders') && $r['amount'] === 75000);
    }

    // ---- Admission open / close ---------------------------------------------

    public function test_submit_fails_when_admission_closed_after_mount(): void
    {
        [$school, $standard] = $this->openSchool();

        $component = $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
            ->set('paymentMode', 'offline');

        $this->setMeta($school, 'admission_open', '0');

        $component->call('submit')->assertSet('submitted', false);
        $this->assertSame(0, Admission::count());
    }

    public function test_submit_fails_when_close_date_has_passed(): void
    {
        [$school, $standard] = $this->openSchool();

        $component = $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
            ->set('paymentMode', 'offline');

        $this->setMeta($school, 'admission_close_on', now()->subDay()->format('Y-m-d H:i:s'));

        $component->call('submit')->assertSet('submitted', false);
        $this->assertSame(0, Admission::count());
    }

    public function test_public_page_404s_for_unknown_slug(): void
    {
        $this->get('/no-such-school-slug/admission-form')->assertNotFound();
    }

    // ---- Validation of all steps --------------------------------------------

    public function test_submit_validates_all_steps_and_scopes_standard_to_school(): void
    {
        [$school] = $this->openSchool();
        [, $foreignStandard] = $this->openSchool();

        $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $foreignStandard)
            ->set('paymentMode', 'offline')
            ->call('submit')
            ->assertHasErrors(['standard_id' => 'exists'])
            ->assertSet('currentStep', 1);

        $this->assertSame(0, Admission::count());
    }

    public function test_offline_submit_without_code_succeeds_as_pending(): void
    {
        [$school, $standard] = $this->openSchool();

        $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
            ->set('paymentMode', 'offline')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true);

        $this->assertSame('pending', Admission::firstOrFail()->application_payment_status);
    }

    // ---- Razorpay verification ----------------------------------------------

    public function test_verify_rejects_mismatched_order_id(): void
    {
        [$school] = $this->openSchool();
        $this->fakeRazorpay('order_real', [
            'id' => 'pay_1', 'order_id' => 'order_other', 'amount' => 50000, 'currency' => 'INR', 'status' => 'captured',
        ]);

        Livewire::test(AdmissionForm::class, ['slug' => $school->slug])
            ->set('paymentMode', 'online')
            ->call('createRazorpayOrder')
            ->call('verifyOnlinePayment', 'pay_1', 'order_other', $this->signature('order_other', 'pay_1'))
            ->assertSet('onlinePaymentSuccessful', false);
    }

    public function test_verify_rejects_amount_mismatch_reported_by_razorpay(): void
    {
        [$school] = $this->openSchool();
        $this->fakeRazorpay('order_real', [
            'id' => 'pay_1', 'order_id' => 'order_real', 'amount' => 100, 'currency' => 'INR', 'status' => 'captured',
        ]);

        Livewire::test(AdmissionForm::class, ['slug' => $school->slug])
            ->set('paymentMode', 'online')
            ->call('createRazorpayOrder')
            ->call('verifyOnlinePayment', 'pay_1', 'order_real', $this->signature('order_real', 'pay_1'))
            ->assertSet('onlinePaymentSuccessful', false);
    }

    public function test_verified_payment_is_recorded_and_cannot_be_replayed(): void
    {
        [$school, $standard] = $this->openSchool();
        $this->fakeRazorpay('order_real', [
            'id' => 'pay_1', 'order_id' => 'order_real', 'amount' => 50000, 'currency' => 'INR', 'status' => 'captured',
        ]);

        $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
            ->set('paymentMode', 'online')
            ->call('createRazorpayOrder')
            ->call('verifyOnlinePayment', 'pay_1', 'order_real', $this->signature('order_real', 'pay_1'))
            ->assertSet('onlinePaymentSuccessful', true)
            ->call('submit')
            ->assertSet('submitted', true);

        $admission = Admission::firstOrFail();
        $this->assertSame('paid', $admission->application_payment_status);
        $this->assertEquals(500, (float) $admission->amount_paid);
        $this->assertSame('pay_1', $admission->razorpay_transaction_id);

        // Same payment id + valid signature on a fresh form is refused.
        Livewire::test(AdmissionForm::class, ['slug' => $school->slug])
            ->set('paymentMode', 'online')
            ->call('createRazorpayOrder')
            ->call('verifyOnlinePayment', 'pay_1', 'order_real', $this->signature('order_real', 'pay_1'))
            ->assertSet('onlinePaymentSuccessful', false);
    }

    // ---- Payment codes ------------------------------------------------------

    private function makeCode(School $school, string $code = 'CODE1'): AdmissionPaymentCode
    {
        return AdmissionPaymentCode::create(['school_id' => $school->id, 'code' => $code, 'amount' => 300, 'status' => 'unused']);
    }

    public function test_payment_code_cannot_be_redeemed_twice(): void
    {
        [$school, $standard] = $this->openSchool();
        $this->makeCode($school);

        foreach ([true, false] as $shouldSucceed) {
            $component = $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
                ->set('paymentMode', 'offline')
                ->set('paymentCode', 'code1')
                ->call('submit');

            $shouldSucceed ? $component->assertSet('submitted', true) : $component->assertHasErrors('paymentCode');
        }

        $this->assertSame(1, Admission::count());
    }

    public function test_concurrent_redemption_is_rejected_and_rolled_back(): void
    {
        [$school, $standard] = $this->openSchool();
        $code = $this->makeCode($school);

        // Simulate a parallel request redeeming the code between our read
        // and our write.
        Event::listen('eloquent.creating: '.Admission::class, function () use ($code) {
            DB::table('admission_payment_codes')->where('id', $code->id)->update(['status' => 'used']);
        });

        $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
            ->set('paymentMode', 'offline')
            ->set('paymentCode', 'CODE1')
            ->call('submit')
            ->assertHasErrors('paymentCode')
            ->assertSet('submitted', false);

        $this->assertSame(0, Admission::count());
    }

    public function test_admin_apply_code_refuses_already_paid_admission(): void
    {
        [$school] = $this->openSchool();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $admission = $this->makeAdmission($school, ['application_payment_status' => 'paid']);
        $code = $this->makeCode($school);

        Livewire::actingAs($admin)->test(AdmissionList::class)
            ->call('openApplyCodeModal', $admission->id)
            ->set('applyCode', 'CODE1')
            ->call('applyPaymentCode')
            ->assertSet('applyCodeError', 'This application is already marked as paid.');

        $this->assertSame('unused', $code->fresh()->status);
    }

    public function test_rate_limit_blocks_excess_submissions(): void
    {
        [$school, $standard] = $this->openSchool();

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit('admission-submit:127.0.0.1', 600);
        }

        $this->fillForm(Livewire::test(AdmissionForm::class, ['slug' => $school->slug]), $standard)
            ->set('paymentMode', 'offline')
            ->call('submit')
            ->assertHasErrors('submit');

        $this->assertSame(0, Admission::count());
    }

    // ---- Admin cross-tenant -------------------------------------------------

    public function test_admin_cannot_edit_update_or_destroy_another_schools_admission(): void
    {
        [$schoolA] = $this->openSchool();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        [$schoolB] = $this->openSchool();
        $admissionB = $this->makeAdmission($schoolB);

        $this->actingAs($adminA)->get('/admin/admission/edit/'.$admissionB->id)->assertNotFound();
        $this->actingAs($adminA)->get('/admin/admission/show/'.$admissionB->id)->assertNotFound();
        $this->actingAs($adminA)->post('/admin/admission/update/'.$admissionB->id, [
            'application_status' => 'Rejected',
            'section_id' => 1,
            'payment_status' => 'paid',
            'fee_group_id' => 1,
        ])->assertNotFound();
        $this->actingAs($adminA)->delete('/admin/admission/delete/'.$admissionB->id)->assertNotFound();

        $fresh = $admissionB->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('Draft', $fresh->application_status);
    }

    public function test_admissionlist_does_not_leak_other_schools_pending_rows(): void
    {
        [$schoolA] = $this->openSchool();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        [$schoolB] = $this->openSchool();
        $own = $this->makeAdmission($schoolA);
        $this->makeAdmission($schoolB, ['application_status' => 'Pending']);

        $ids = collect($this->actingAs($adminA)->getJson('/admin/admissionlist')->assertOk()->json('data'))->pluck('id');

        $this->assertEquals([$own->id], $ids->all());
    }
}
