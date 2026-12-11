<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\School;
use App\Models\Standard;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Admin\PaymentController@response used to activate a subscription
 * whenever the posted body said status=success, with the plan taken
 * from the posted udf1 - so a school admin could self-grant any plan.
 * It now requires a valid PayU reverse hash (server-side salt) and a
 * txnid/plan/amount matching the checkout started in index().
 *
 * Assertions are on the verification decision (the "rejected" warning)
 * rather than only the subscription row: on the stock schema
 * PaymentProcess() itself fails (userprofiles.membership_type does not
 * exist), so the row stays 'pending' either way.
 */
class PaymentResponseVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'testkey';

    private const SALT = 'testsalt';

    private User $admin;

    private Subscription $subscription;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.payu.key' => self::KEY, 'services.payu.salt' => self::SALT]);

        $school = School::factory()->create();
        Standard::create(['school_id' => $school->id, 'name' => 'Grade 1', 'slug' => 'grade-1-'.uniqid(), 'status' => 1]);

        $this->admin = User::factory()->schoolAdmin()->for($school)->create();
        if (! Userprofile::where('user_id', $this->admin->id)->exists()) {
            Userprofile::factory()->create(['user_id' => $this->admin->id, 'school_id' => $school->id, 'usergroup_id' => $this->admin->usergroup_id]);
        }

        $this->plan = new Plan;
        $this->plan->forceFill(['cycle' => 30, 'name' => 'Gold', 'display_name' => 'Gold', 'amount' => 1000])->save();

        $this->subscription = Subscription::create([
            'school_id' => $school->id,
            'user_id' => $this->admin->id,
            'status' => 'pending',
        ]);
    }

    private function pending(): array
    {
        return ['payu_pending' => [
            'txnid' => 'S1TEST',
            'plan_id' => $this->plan->id,
            'amount' => '1000',
            'subscription_id' => $this->subscription->id,
        ]];
    }

    private function payload(array $override = []): array
    {
        $data = array_merge([
            'key' => self::KEY,
            'txnid' => 'S1TEST',
            'amount' => '1000.00',
            'productinfo' => 'Subscription_Amount',
            'firstname' => 'Admin',
            'email' => 'admin@example.com',
            'udf1' => (string) $this->plan->id,
            'udf5' => 'BOLT_KIT_PHP7',
            'status' => 'success',
            'addedon' => now()->toDateTimeString(),
        ], $override);

        $fields = [
            self::SALT, $data['status'], '', '', '', '', '',
            $data['udf5'], '', '', '', $data['udf1'],
            $data['email'], $data['firstname'], $data['productinfo'],
            $data['amount'], $data['txnid'], $data['key'],
        ];

        // PayU puts additionalCharges (convenience fee) in front of the reverse hash.
        if (isset($data['additionalCharges'])) {
            array_unshift($fields, $data['additionalCharges']);
        }

        $data['hash'] = strtolower(hash('sha512', implode('|', $fields)));

        return $data;
    }

    public function test_unsigned_success_callback_does_not_activate_subscription(): void
    {
        Log::spy();
        $forged = $this->payload();
        $forged['hash'] = str_repeat('0', 128);

        $this->actingAs($this->admin)->withSession($this->pending())
            ->post('/admin/payment/response', $forged);

        $this->assertSame('pending', $this->subscription->fresh()->status);
        $this->assertRejected();
    }

    public function test_callback_for_a_different_amount_or_txn_is_rejected_even_if_signed(): void
    {
        // Signed with the right salt but for an amount / txn this admin never checked out.
        foreach ([['amount' => '1.00'], ['txnid' => 'S1OTHER']] as $override) {
            Log::spy();
            $this->actingAs($this->admin)->withSession($this->pending())
                ->post('/admin/payment/response', $this->payload($override));

            $this->assertSame('pending', $this->subscription->fresh()->status);
            $this->assertRejected();
        }
    }

    public function test_callback_without_a_started_checkout_is_rejected(): void
    {
        Log::spy();
        $this->actingAs($this->admin)->post('/admin/payment/response', $this->payload());

        $this->assertSame('pending', $this->subscription->fresh()->status);
        $this->assertRejected();
    }

    public function test_valid_signed_callback_passes_verification(): void
    {
        Log::spy();

        $this->actingAs($this->admin)->withSession($this->pending())
            ->post('/admin/payment/response', $this->payload())
            ->assertOk()
            ->assertSee('Transaction Successful and Hash Verified');

        Log::shouldNotHaveReceived('warning', ['PayU response rejected', \Mockery::any()]);
    }

    public function test_valid_callback_with_additional_charges_passes_verification(): void
    {
        Log::spy();

        $this->actingAs($this->admin)->withSession($this->pending())
            ->post('/admin/payment/response', $this->payload(['additionalCharges' => '23.60']))
            ->assertOk()
            ->assertSee('Transaction Successful and Hash Verified');

        Log::shouldNotHaveReceived('warning', ['PayU response rejected', \Mockery::any()]);
    }

    public function test_checkout_page_forwards_additional_charges_to_the_callback(): void
    {
        // The BOLT response handler builds the callback form in the browser. If it drops
        // additionalCharges, the reverse hash can't be verified and a paid order stays pending.
        $view = file_get_contents(resource_path('views/admin/payment/index.blade.php'));

        $this->assertStringContainsString('name=\\"additionalCharges\\"', $view);
        $this->assertStringContainsString('BOLT.response.additionalCharges', $view);
    }

    private function assertRejected(): void
    {
        Log::shouldHaveReceived('warning')->with('PayU response rejected', \Mockery::any());
    }
}
