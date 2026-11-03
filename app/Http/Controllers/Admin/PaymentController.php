<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Subscription as SubscriptionResource;
use App\Models\Plan;
use App\Models\Subscription;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\PaymentProcess;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Class PaymentController
 *
 * Handles subscription payment flow including payment initiation,
 * payment response handling, subscription status updates,
 * and activity logging.
 */
class PaymentController extends Controller
{
    use Common;
    use LogActivity;
    use PaymentProcess;

    /**
     * Display the payment page or success page based on subscription status.
     *
     * Initiates the payment process for a selected plan if the
     * subscription is pending, otherwise shows the success page.
     *
     * @param  int  $id  Plan ID
     * @return View
     */
    public function index($id)
    {
        //
        if (Gate::allows('payment', $id)) {
            $subscription = Subscription::with('plan')
                ->where('user_id', Auth::user()->id)
                ->first();

            if ($subscription->status == 'pending') {
                $key = config('services.payu.key');
                $salt = config('services.payu.salt');

                if (empty($key) || empty($salt)) {
                    abort(503, 'Payment gateway is not configured.');
                }

                $plan = Plan::where('id', $id)->firstOrFail();
                $txnid = 'S'.$subscription->id.'T'.now()->format('ymdHis').Str::upper(Str::random(4));
                $amount = (string) $plan->amount;
                $pinfo = 'Subscription_Amount';
                $fname = $subscription->user->name;
                $email = $subscription->user->email;
                $mobile = $subscription->user->mobile_no;
                $udf5 = 'BOLT_KIT_PHP7';
                $udf1 = $plan->id;
                $surl = url('/admin/payment/response');
                $url = url('/admin/payment/index');

                $hash = hash(
                    'sha512',
                    $key.'|'.$txnid.'|'.$amount.'|'.$pinfo.'|'.$fname.'|'.$email.'|'.$udf1.'||||'.$udf5.'||||||'.$salt
                );

                // What the gateway response must match. Kept server-side so
                // the callback can't pick a different plan, amount or txn.
                session(['payu_pending' => [
                    'txnid' => $txnid,
                    'plan_id' => (int) $plan->id,
                    'amount' => $amount,
                    'subscription_id' => (int) $subscription->id,
                ]]);

                return view('/admin/payment/index', [
                    'key' => $key,
                    'txnid' => $txnid,
                    'amount' => $amount,
                    'pinfo' => $pinfo,
                    'fname' => $fname,
                    'email' => $email,
                    'udf5' => $udf5,
                    'surl' => $surl,
                    'url' => $url,
                    'mobile' => $mobile,
                    'hash' => $hash,
                    'subscription' => $subscription,
                    'udf1' => $udf1,
                ]);
            } else {
                return view('/admin/payment/success', ['subscription' => $subscription]);
            }
        } else {
            abort(403);
        }
    }

    /**
     * Handle payment gateway response.
     *
     * The subscription is only activated when the PayU response hash
     * verifies against the server-side salt AND the txnid, plan and amount
     * match the checkout this admin started (stored in session by index()).
     *
     * @return View
     */
    public function response(Request $request)
    {
        $user_id = Auth::id();
        $school_id = Auth::user()->school_id;

        $payment = Subscription::where([
            ['user_id', $user_id],
            ['school_id', $school_id],
        ])->firstOrFail();

        $pending = $request->session()->pull('payu_pending');
        $verified = $this->verifyPayuResponse($request, $pending, $payment);

        if ($verified) {
            $this->PaymentProcess($request, $user_id, $school_id, $payment);
            $message = 'Payment Done Successfully';
        } else {
            Log::warning('PayU response rejected', [
                'user_id' => $user_id,
                'school_id' => $school_id,
                'txnid' => $request->input('txnid'),
                'status' => $request->input('status'),
            ]);
            $message = 'Payment verification failed';
        }

        $ip = $this->getRequestIP();
        $this->doActivityLog(
            $payment,
            Auth::user(),
            ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
            LOGNAME_PAYMENT,
            $message
        );

        return view('/admin/payment/response', [
            'verified' => $verified,
            'msg' => $verified
                ? 'Transaction Successful and Hash Verified...'
                : 'Payment failed: the transaction could not be verified.',
            'txnid' => $request->input('txnid'),
            'amount' => $request->input('amount'),
            'productInfo' => $request->input('productinfo'),
            'udf1' => $request->input('udf1'),
            'firstname' => $request->input('firstname'),
            'email' => $request->input('email'),
            'status' => $request->input('status'),
        ]);
    }

    /**
     * PayU reverse-hash check plus reconciliation against the checkout
     * started in index().
     *
     * Reverse hash: sha512([additionalCharges|]salt|status||||||udf5|udf4|
     * udf3|udf2|udf1|email|firstname|productinfo|amount|txnid|key)
     */
    private function verifyPayuResponse(Request $request, ?array $pending, Subscription $payment): bool
    {
        $key = (string) config('services.payu.key');
        $salt = (string) config('services.payu.salt');

        if ($key === '' || $salt === '' || ! is_array($pending)) {
            return false;
        }

        if ($request->input('status') !== 'success'
            || ! hash_equals($key, (string) $request->input('key'))
            || ! hash_equals((string) $pending['txnid'], (string) $request->input('txnid'))
            || (int) $request->input('udf1') !== (int) $pending['plan_id']
            || (int) $pending['subscription_id'] !== (int) $payment->id) {
            return false;
        }

        $plan = Plan::find($pending['plan_id']);
        if (! $plan
            || ! is_numeric($request->input('amount'))
            || abs((float) $request->input('amount') - (float) $plan->amount) > 0.001
            || abs((float) $request->input('amount') - (float) $pending['amount']) > 0.001) {
            return false;
        }

        $fields = [
            $salt,
            $request->input('status'),
            '', '', '', '', '',
            $request->input('udf5', ''),
            $request->input('udf4', ''),
            $request->input('udf3', ''),
            $request->input('udf2', ''),
            $request->input('udf1', ''),
            $request->input('email', ''),
            $request->input('firstname', ''),
            $request->input('productinfo', ''),
            $request->input('amount', ''),
            $request->input('txnid', ''),
            $key,
        ];

        if ($request->filled('additionalCharges')) {
            array_unshift($fields, $request->input('additionalCharges'));
        }

        $expected = strtolower(hash('sha512', implode('|', $fields)));

        return hash_equals($expected, strtolower((string) $request->input('hash')));
    }

    /**
     * Get expired subscriptions.
     *
     * Returns a limited list of expired subscriptions
     * formatted using a resource collection.
     *
     * @return AnonymousResourceCollection
     */
    public function Subscription()
    {
        $subscription = Subscription::where('status', 'expired')->get();
        $subscription_list = $subscription->take(5);

        $subscriptions = SubscriptionResource::collection($subscription_list);

        return $subscriptions;
    }
}
