<?php

namespace App\Livewire\Teacher\Leave;

use App\Events\Notification\SingleNotificationEvent;
use App\Helpers\SiteHelper;
use App\Models\AbsentReason;
use App\Models\LeaveType;
use App\Models\TeacherLeaveApplication;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class LeaveForm
 *
 * Livewire port of the teacher portal's Leave Application Create
 * (`/teacher/leave/add`) and Edit (`/teacher/leave/edit/{id}`) Vue forms,
 * mirroring App\Http\Controllers\Teacher\LeaveController@store/update.
 *
 * Two bugs found while porting were fixed rather than reproduced:
 * - store()/update()/destroy() all notified the applicant's manager via
 *   `Auth::user()->getTeacherDetails()['reporting_to']`, but
 *   User::getTeacherDetails() isn't a real callable method (it throws
 *   BadMethodCallException) -- the leave record saved fine, but the
 *   activity log, the manager notification and the success response were
 *   all silently skipped every time. Fixed the same way as
 *   MyLeaveList::delete(): look the manager up via TeacherProfile directly.
 * - The `check_remarks`/`check_from_date`/`check_to_date` custom rules in
 *   LeaveAddRequest/LeaveEditRequest were all no-ops in practice
 *   (check_remarks validated the literal string "remarks", not the actual
 *   value; the date-range checks either referenced an undefined variable
 *   or used an OR instead of an AND, so neither could ever fail) -- left
 *   out here rather than faithfully reproducing dead checks; only the
 *   real `from_date` overlap check is kept.
 */
class LeaveForm extends Component
{
    use Common, LogActivity;

    #[Locked]
    public ?int $leaveId = null;

    public string $fromDate = '';

    public string $toDate = '';

    public string $reasonId = '';

    public string $remarks = '';

    public string $leaveTypeId = '';

    public string $session = '';

    public function mount($id = null): void
    {
        if ($id) {
            $leave = TeacherLeaveApplication::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

            $this->leaveId = $leave->id;
            $this->fromDate = $leave->from_date->format('Y-m-d');
            $this->toDate = $leave->to_date->format('Y-m-d');
            $this->reasonId = (string) $leave->reason_id;
            $this->remarks = (string) $leave->remarks;
            $this->leaveTypeId = (string) $leave->leave_type_id;
            $this->session = (string) $leave->session;
        } else {
            $this->fromDate = Carbon::now()->addHour()->format('Y-m-d');
            $this->toDate = Carbon::now()->addDay()->format('Y-m-d');
        }
    }

    protected function leaveTypeOptions()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        return LeaveType::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['status', 1],
        ])->get()->map(fn ($leaveType) => ['id' => $leaveType->id, 'name' => $leaveType->name]);
    }

    protected function reasonOptions()
    {
        return AbsentReason::where('status', 1)->get()->map(fn ($reason) => ['id' => $reason->id, 'title' => $reason->title]);
    }

    protected function rules(): array
    {
        $rules = [
            'fromDate' => ['required', 'date', function ($attribute, $value, $fail) {
                $schoolId = Auth::user()->school_id;
                $academicYear = SiteHelper::getAcademicYear($schoolId);
                $fromDate = date('Y-m-d', strtotime($value));

                $existing = TeacherLeaveApplication::where([
                    ['user_id', Auth::id()],
                    ['school_id', $schoolId],
                    ['academic_year_id', $academicYear->id],
                    ['status', '!=', 'cancelled'],
                ])
                    ->when($this->leaveId, fn ($q) => $q->where('id', '!=', $this->leaveId))
                    ->whereDate('from_date', '<=', $fromDate)
                    ->whereDate('to_date', '>=', $fromDate)
                    ->exists();

                if ($existing) {
                    $fail('Leave Request Already Exists For This Date');
                }
            }],
            'toDate' => ['required', 'date', 'after_or_equal:fromDate'],
            'reasonId' => ['required'],
            'remarks' => ['nullable'],
            'leaveTypeId' => ['required'],
        ];

        if ($this->leaveId === null) {
            $rules['session'] = ['required'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'fromDate.required' => 'From Date is required',
            'toDate.required' => 'To Date is required',
            'toDate.after_or_equal' => 'To Date should be on or after From date',
            'reasonId.required' => 'Reason is required',
            'leaveTypeId.required' => 'Leave Type is required',
            'session.required' => 'Please Select Session',
        ];
    }

    public function save()
    {
        $this->validate();

        return $this->leaveId ? $this->updateLeave() : $this->storeLeave();
    }

    protected function notifyManager(string $detailsKey): void
    {
        $reportingTo = TeacherProfile::where('user_id', Auth::id())->value('reporting_to');
        $user = $reportingTo ? User::find($reportingTo) : null;

        if ($user && $user->id !== Auth::id()) {
            event(new SingleNotificationEvent([
                'user' => $user,
                'details' => trans($detailsKey, ['user' => Auth::user()->FullName, 'module' => 'Leave Application']),
            ]));
        }
    }

    protected function storeLeave()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $leave = new TeacherLeaveApplication;
        $leave->school_id = $schoolId;
        $leave->academic_year_id = $academicYear->id;
        $leave->user_id = Auth::id();
        $leave->from_date = date('Y-m-d H:i:s', strtotime($this->fromDate));
        $leave->to_date = date('Y-m-d H:i:s', strtotime($this->toDate));
        $leave->reason_id = $this->reasonId;
        $leave->remarks = $this->remarks;
        $leave->leave_type_id = $this->leaveTypeId;
        $leave->session = $this->session;
        $leave->status = 'pending';
        $leave->save();

        $this->notifyManager('notification.add_success_msg');

        $message = trans('messages.add_success_msg', ['module' => 'Leave Application']);
        $this->doActivityLog($leave, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_ADD_LEAVEAPPLICATION, $message);

        return redirect('/teacher/leaves')->with('successmessage', $message);
    }

    protected function updateLeave()
    {
        $leave = TeacherLeaveApplication::where('id', $this->leaveId)->where('user_id', Auth::id())->firstOrFail();

        $leave->from_date = date('Y-m-d H:i:s', strtotime($this->fromDate));
        $leave->to_date = date('Y-m-d H:i:s', strtotime($this->toDate));
        $leave->reason_id = $this->reasonId;
        $leave->remarks = $this->remarks;
        $leave->leave_type_id = $this->leaveTypeId;
        $leave->status = 'pending';
        $leave->save();

        $this->notifyManager('notification.update_success_msg');

        $message = trans('messages.update_success_msg', ['module' => 'Leave Application']);
        $this->doActivityLog($leave, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_EDIT_LEAVEAPPLICATION, $message);

        return redirect('/teacher/leaves')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.leave.leave-form', [
            'leaveTypeOptions' => $this->leaveTypeOptions(),
            'reasonOptions' => $this->reasonOptions(),
        ]);
    }
}
