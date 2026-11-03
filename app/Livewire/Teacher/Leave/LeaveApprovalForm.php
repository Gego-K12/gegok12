<?php

namespace App\Livewire\Teacher\Leave;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Models\TeacherLeaveApplication;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class LeaveApprovalForm
 *
 * Livewire port of the teacher portal's Approve
 * (`/teacher/leave/approve/{id}`) and Reject (`/teacher/leave/reject/{id}`)
 * Vue pages -- both handled by the shared `<approve-leave status="...">`
 * Vue component, mirroring
 * App\Http\Controllers\Teacher\LeaveController@approveStore/rejectStore.
 * Those controller methods (and their routes) are deliberately left
 * untouched: Reception's identical approve/reject pages hardcode calls to
 * these same `/teacher/leave/...` endpoints regardless of portal, the same
 * sharing pattern already found for /teacher/leave/mylist and
 * /teacher/leave/delete/{id}.
 */
class LeaveApprovalForm extends Component
{
    use Common, LogActivity;

    #[Locked]
    public int $leaveId;

    #[Locked]
    public string $action = 'approve';

    public string $teacherName = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $reason = '';

    public ?string $remarks = null;

    public string $session = '';

    public string $leaveType = '';

    public string $comments = '';

    public function mount(int $id, string $action): void
    {
        abort_unless(in_array($action, ['approve', 'reject'], true), 404);

        $leave = $this->actionableLeave($id);

        $this->leaveId = $leave->id;
        $this->action = $action;
        $this->teacherName = optional($leave->teacher)->FullName ?? '';
        $this->fromDate = date('d-m-Y', strtotime($leave->from_date));
        $this->toDate = date('d-m-Y', strtotime($leave->to_date));
        $this->reason = optional($leave->absentReason)->title ?? '';
        $this->remarks = $leave->remarks;
        $this->session = $leave->session ? ucfirst($leave->session) : '';
        $this->leaveType = optional($leave->leaveType)->name ?? '';
    }

    /**
     * A leave the current user may act on: same school, not their own, and
     * applied by someone who reports to them (TeacherProfile.reporting_to),
     * which is exactly the set LeaveCheckList shows a leave_checker.
     * Re-checked on every action, never trusting $leaveId.
     */
    protected function actionableLeave($id): TeacherLeaveApplication
    {
        $user = Auth::user();
        abort_unless($user->hasRole('leave_checker'), 403);

        $leave = TeacherLeaveApplication::where('id', $id)
            ->where('school_id', $user->school_id)
            ->first();
        abort_unless($leave, 404);

        abort_if((int) $leave->user_id === (int) $user->id, 403);

        $reportsToMe = TeacherProfile::where('school_id', $user->school_id)
            ->where('user_id', $leave->user_id)
            ->where('reporting_to', $user->id)
            ->exists();
        abort_unless($reportsToMe, 403);

        return $leave;
    }

    protected function rules(): array
    {
        return [
            'comments' => ['nullable', 'regex:/^[A-Za-z_~\-!@#\$%\^&*.,:(\)\s]+$/'],
        ];
    }

    protected function messages(): array
    {
        return [
            'comments.regex' => 'Enter Valid Comments',
        ];
    }

    public function save()
    {
        abort_unless(in_array($this->action, ['approve', 'reject'], true), 404);
        $leave = $this->actionableLeave($this->leaveId);

        $this->validate();

        $leave->comments = $this->comments;
        $leave->approved_by = Auth::id();
        $leave->approved_on = date('Y-m-d');
        $leave->status = $this->action === 'approve' ? 'approved' : 'cancelled';
        $leave->save();

        $message = trans('messages.'.($this->action === 'approve' ? 'approve' : 'reject').'_success_msg', ['module' => 'Leave Application']);

        $this->notifyApplicant($leave);

        $logName = $this->action === 'approve' ? LOGNAME_APPROVE_LEAVEAPPLICATION : LOGNAME_REJECT_LEAVEAPPLICATION;
        $this->doActivityLog($leave, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $logName, $message);

        return redirect('/teacher/leaves')->with('successmessage', $message);
    }

    protected function notifyApplicant(TeacherLeaveApplication $leave): void
    {
        $teacher = User::find($leave->user_id);

        if (! $teacher) {
            return;
        }

        event(new SinglePushEvent([
            'school_id' => Auth::user()->school_id,
            'user_id' => $teacher->id,
            'message' => trans('notification.leave_status_msg', ['status' => ucfirst($leave->status)]),
            'type' => 'leave',
        ]));

        event(new SingleNotificationEvent([
            'user' => $teacher,
            'details' => trans('notification.leave_status_msg', ['status' => ucfirst($leave->status)]),
        ]));
    }

    public function render()
    {
        return view('livewire.teacher.leave.leave-approval-form');
    }
}
