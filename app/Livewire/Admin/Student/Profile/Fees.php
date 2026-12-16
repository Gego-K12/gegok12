<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use App\Traits\Common;
use App\Traits\LogActivity;
use Gegok12\Fee\Models\Fee;
use Gegok12\Fee\Models\FeePayment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fees Record tab on the Student Profile page.
 *
 * Ported from the `gegok12/fee` addon's Vue widget + StudentFeesController.
 * The addon's own controller's payment `store()` also attempted an
 * IncomeExpense ledger integration (recording a transaction on payment) --
 * that block referenced an undefined `$partyId` variable (a pre-existing bug
 * in the addon) and is a separate financial-ledger concern in another addon
 * package, so it is intentionally not reproduced here; this component only
 * owns the fee/payment records themselves, matching what this tab displays.
 */
class Fees extends Component
{
    use Common, LogActivity, ResolvesSchoolStudent, WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Locked]
    public string $name;

    #[Locked]
    public $studentId;

    #[Locked]
    public $schoolId;

    public bool $showModal = false;

    #[Locked]
    public ?string $modalType = null;

    #[Locked]
    public $editingFeeId = null;

    #[Locked]
    public $editingFeePaymentId = null;

    public $displayFeeGroup = '';

    public $displayTitle = '';

    public $displayTerm = '';

    public $displayStartDate = '';

    public $displayEndDate = '';

    public $displayPaidAmount = '';

    public string $amount = '';

    public string $comments = '';

    public string $paid_on = '';

    public string $payment_type = '';

    public bool $notify_parent = false;

    public function mount(string $name)
    {
        $this->name = $name;

        $student = $this->resolveSchoolStudentByName($name);
        $this->studentId = $student->id;
        $this->schoolId = $student->school_id;
    }

    protected function feePaymentFor($feeId)
    {
        return FeePayment::where([['fee_id', $feeId], ['user_id', $this->studentId]])
            ->whereHas('fee', fn ($q) => $q->where('school_id', Auth::user()->school_id))
            ->first();
    }

    /**
     * A fee of the signed-in admin's school, or 404.
     */
    protected function schoolFee($feeId): Fee
    {
        return Fee::where('id', $feeId)->where('school_id', Auth::user()->school_id)->firstOrFail();
    }

    /**
     * A fee payment that belongs to THIS student and to a fee of the
     * signed-in admin's school, or 404.
     */
    protected function studentFeePayment($feePaymentId): FeePayment
    {
        return FeePayment::where('id', $feePaymentId)
            ->where('user_id', $this->studentId)
            ->whereHas('fee', fn ($q) => $q->where('school_id', Auth::user()->school_id))
            ->firstOrFail();
    }

    public function openEditAmount(int $feeId): void
    {
        $fee = $this->schoolFee($feeId);
        $feepayment = $this->feePaymentFor($feeId);

        // Only an assigned (payment-row-backed) fee can have its amount edited.
        if ($feepayment === null) {
            return;
        }

        $this->displayFeeGroup = $fee->feeGroup->name;
        $this->displayTitle = $fee->name;
        $this->displayTerm = $fee->term ?? '--';
        $this->displayStartDate = $fee->start_date === null ? '--' : date('d-m-Y', strtotime($fee->start_date));
        $this->displayEndDate = $fee->end_date === null ? '--' : date('d-m-Y', strtotime($fee->end_date));
        $this->amount = (string) ($feepayment?->paid_amount ?? $fee->amount ?? '');
        $this->comments = (string) $feepayment?->comments;

        $this->editingFeeId = $feeId;
        $this->editingFeePaymentId = $feepayment->id;
        $this->modalType = 'edit_amount';
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function openPaymentDetail(int $feeId, int $feePaymentId): void
    {
        $feepayment = $this->studentFeePayment($feePaymentId);
        $fee = $feepayment->fee;

        abort_unless((int) $feepayment->fee_id === $feeId, 404);

        $this->displayFeeGroup = $fee->feeGroup->name;
        $this->displayTitle = $fee->name;
        $this->displayTerm = $fee->term ?? '--';
        $this->displayStartDate = $fee->start_date === null ? '--' : date('d-m-Y', strtotime($fee->start_date));
        $this->displayEndDate = $fee->end_date === null ? '--' : date('d-m-Y', strtotime($fee->end_date));
        $this->displayPaidAmount = $feepayment->paid_amount ?? $fee->amount ?? '';

        $this->paid_on = $feepayment->paid_on === null ? '' : date('Y-m-d', strtotime($feepayment->paid_on));
        $this->payment_type = $feepayment->payment_type ?? '';
        $this->notify_parent = (bool) $feepayment->notify_parent;

        $this->editingFeeId = $feeId;
        $this->editingFeePaymentId = $feePaymentId;
        $this->modalType = 'edit_payment';
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    protected function rules(): array
    {
        if ($this->modalType === 'edit_payment') {
            return [
                'paid_on' => ['required', 'date', 'before_or_equal:today'],
                'payment_type' => ['required'],
            ];
        }

        $amountRules = ['required', 'numeric', 'min:0'];

        // A structural fee has a fixed amount; editing it can only apply a
        // concession (lower it), never charge more than the fee itself.
        $fee = $this->editingFeeId !== null
            ? Fee::where('id', $this->editingFeeId)->where('school_id', Auth::user()->school_id)->first()
            : null;

        if ($fee && $fee->fee_type === 'structural' && $fee->amount !== null) {
            $amountRules[] = 'max:'.$fee->amount;
        }

        return [
            'amount' => $amountRules,
            'comments' => ['nullable', 'regex:/^[A-Za-z_~\-!@#\$%\^&*.,:(\)\s]+$/'],
        ];
    }

    protected function messages(): array
    {
        return [
            'payment_type.required' => 'Please select payment',
            'paid_on.required' => 'Paid On is required',
            'paid_on.before_or_equal' => 'Enter Valid Paid On',
            'comments.regex' => 'Enter Valid Comments',
            'amount.required' => 'Amount is required',
            'amount.numeric' => 'Amount should be numeric',
            'amount.min' => 'Amount cannot be negative',
            'amount.max' => 'Amount cannot exceed the fee amount',
        ];
    }

    public function updateFee(): void
    {
        abort_unless($this->modalType === 'edit_amount', 404);

        $fee = $this->schoolFee($this->editingFeeId);
        $feepayment = $this->studentFeePayment($this->editingFeePaymentId);

        abort_unless((int) $feepayment->fee_id === (int) $fee->id, 404);

        $this->validate();

        $feepayment->paid_amount = $this->amount;
        $feepayment->comments = $this->comments;
        $feepayment->paid_on = now();
        $feepayment->status = 1;

        if ($fee->fee_type === 'structural' && $fee->amount != $feepayment->paid_amount) {
            $feepayment->concession_applied = 1;
        }

        $feepayment->save();

        $isConcession = $fee->fee_type === 'structural' && $fee->amount != $feepayment->paid_amount;
        $message = $isConcession
            ? 'Fee Payment Detail Amount Updated Successfully'
            : 'Fee Payment Detail Amount Added Successfully';

        $this->doActivityLog(
            $feepayment,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            $isConcession ? LOGNAME_UPDATE_FEEPAYMENT_AMOUNT : LOGNAME_ADD_FEEPAYMENT_AMOUNT,
            $message
        );

        $this->closeModal();
    }

    public function assignFee(int $feeId): void
    {
        // Only a fee of this school that applies to the student's class
        // (or to every class) may be assigned.
        $fee = $this->schoolFee($feeId);
        $studentAcademic = $this->resolveSchoolStudentById($this->studentId)->studentAcademicLatest;

        abort_unless(
            $fee->standardLink_id === null || (int) $fee->standardLink_id === (int) $studentAcademic?->standardLink_id,
            404
        );

        $existing = $this->feePaymentFor($feeId);

        if ($existing) {
            return;
        }

        $feepayment = new FeePayment;
        $feepayment->fee_id = $feeId;
        $feepayment->user_id = $this->studentId;
        $feepayment->status = 0;
        $feepayment->created_by = Auth::id();
        $feepayment->updated_by = Auth::id();
        $feepayment->save();

        $this->doActivityLog(
            $feepayment,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ASSIGN_FEEPAYMENT,
            'Fee Payment Detail Assigned Successfully'
        );
    }

    public function resetFee(int $feePaymentId): void
    {
        $feepayment = $this->studentFeePayment($feePaymentId);
        $feepayment->delete();

        $this->doActivityLog(
            $feepayment,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_RESET_FEEPAYMENT,
            'Fee Payment Detail Reset Successfully'
        );
    }

    public function addPaymentDetail(): void
    {
        abort_unless($this->modalType === 'edit_payment', 404);

        $student = $this->resolveSchoolStudentById($this->studentId);
        $feepayment = $this->studentFeePayment($this->editingFeePaymentId);

        abort_unless((int) $feepayment->fee_id === (int) $this->editingFeeId, 404);

        $this->validate();

        $feepayment->paid_on = $this->paid_on;
        $feepayment->status = 1;
        $feepayment->created_by = Auth::id();
        $feepayment->updated_by = Auth::id();
        $feepayment->payment_type = $this->payment_type;
        $feepayment->notify_parent = $this->notify_parent ? 1 : 0;
        $feepayment->save();

        if ($this->notify_parent) {
            foreach ($student->parents as $parent) {
                event(new SinglePushEvent([
                    'school_id' => $this->schoolId,
                    'user_id' => $parent->userParent->id,
                    'message' => 'Fee Payment Detail Added',
                    'type' => 'fee details',
                ]));
            }

            event(new SingleNotificationEvent([
                'user' => $student,
                'details' => trans('notification.fee_add_success_msg'),
            ]));
        }

        $this->doActivityLog(
            $feepayment,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_FEEPAYMENTDETAIL,
            trans('messages.add_success_msg', ['module' => 'Fee Payment Detail'])
        );

        $this->closeModal();
    }

    public function render()
    {
        $studentAcademic = $this->resolveSchoolStudentById($this->studentId)->studentAcademicLatest;

        $fees = Fee::where('school_id', $this->schoolId)
            ->where('academic_year_id', optional(SiteHelper::getAcademicYear($this->schoolId))->id)
            ->where(function ($query) use ($studentAcademic) {
                $query->where('standardLink_id', $studentAcademic?->standardLink_id)
                    ->orWhereNull('standardLink_id');
            })
            ->orderByDesc('start_date')
            ->paginate(5)
            ->through(function ($fee) {
                $feepayment = $this->feePaymentFor($fee->id);

                return [
                    'id' => $fee->id,
                    'name' => $fee->name,
                    'term' => $fee->term ?? '--',
                    'amount' => $feepayment?->paid_amount ?? $fee->amount,
                    'fee_type' => $fee->feeGroup->name,
                    'paid_on' => $feepayment?->paid_on === null ? '--' : date('d M Y', strtotime($feepayment->paid_on)),
                    'payment_type' => $feepayment?->payment_type ?? '',
                    'notify_parent' => $feepayment?->notify_parent ? 'Yes' : '--',
                    'feePayment_id' => $feepayment?->id,
                    'status' => $feepayment?->status,
                    'concession_applied' => $feepayment?->concession_applied,
                    'bg_class' => match (true) {
                        $feepayment === null => 'bg-gray-300',
                        (int) $feepayment->status === 0 => 'bg-red-300',
                        default => 'bg-green-300',
                    },
                ];
            });

        return view('livewire.admin.student.profile.fees', ['fees' => $fees]);
    }
}
