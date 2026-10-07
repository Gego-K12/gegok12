<?php

namespace App\Livewire\Teacher\Leave;

use App\Events\Notification\SingleNotificationEvent;
use App\Helpers\SiteHelper;
use App\Models\TeacherLeaveApplication;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class MyLeaveList
 *
 * Livewire port of the teacher portal's own-leave-applications list, i.e.
 * the `<leave-teacher-list type="apply">` Vue component, mirroring
 * App\Http\Controllers\Teacher\LeaveController@myList/list(apply
 * branch)/destroy -- both endpoints run the exact same query
 * (TeacherLeaveApplication scoped to Auth::id()), so this one component
 * covers both pages that show it:
 * - `/teacher/myleaves` (role:leave_checker only, title "My Leave
 *   Applications") -- a leave_checker's own history, separate from the
 *   "pending applications to approve" view they see on /teacher/leaves.
 * - `/teacher/leaves` when the viewer has the `leave_applier` role
 *   (title "Leave Applications") -- see LeaveCheckList for the other
 *   branch of that same page (type=check, shown to leave_checkers).
 */
class MyLeaveList extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $status = '';

    public string $pageTitle = 'My Leave Applications';

    public function mount(string $pageTitle = 'My Leave Applications'): void
    {
        $this->pageTitle = $pageTitle;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $leave = TeacherLeaveApplication::where('id', $id)->where('user_id', Auth::id())->first();
        abort_unless($leave, 404);

        $leave->status = 'cancelled';
        $leave->save();
        $leave->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Leave Application']);

        $reportingTo = TeacherProfile::where('user_id', Auth::id())->value('reporting_to');
        $user = $reportingTo ? User::find($reportingTo) : null;
        if ($user && $user->id !== Auth::id()) {
            event(new SingleNotificationEvent([
                'user' => $user,
                'details' => trans('notification.delete_success_msg', ['user' => Auth::user()->FullName, 'module' => 'Leave Application']),
            ]));
        }

        $this->doActivityLog($leave, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_DELETE_LEAVEAPPLICATION, $message);

        $this->alert('success', $message);
    }

    protected function statusClass(string $status): string
    {
        return match (strtolower($status)) {
            'approved' => 'bg-green-100 text-green-700',
            'rejected', 'cancelled' => 'bg-red-100 text-red-700',
            default => 'bg-yellow-100 text-yellow-700',
        };
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $leaves = TeacherLeaveApplication::where([
            ['user_id', Auth::id()],
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
        ])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->orderBy('id', 'DESC')
            ->paginate(10);

        $leaves = $leaves->through(function ($leave) {
            $start = $leave->from_date->copy()->startOfDay();
            $end = $leave->to_date->copy()->startOfDay();
            $leaveDays = $start->diffInDays($end) + 1;
            if (in_array($leave->session, ['afternoon', 'forenoon'])) {
                $leaveDays /= 2;
            }

            return [
                'id' => $leave->id,
                'from_date' => $leave->from_date->format('d M Y'),
                'to_date' => $leave->to_date->format('d M Y'),
                'reason' => optional($leave->absentReason)->title,
                'remarks' => $leave->remarks,
                'leave_type' => optional($leave->leaveType)->name,
                'approved_by' => optional($leave->approvedUser)->FullName,
                'approved_on' => $leave->approved_on ? date('d M Y', strtotime($leave->approved_on)) : null,
                'applied_at' => $leave->created_at?->format('d M Y h:i:s A'),
                'leave_days' => $leaveDays,
                'comments' => $leave->comments,
                'status' => ucfirst($leave->status),
                'status_class' => $this->statusClass($leave->status),
                'session' => $leave->session ? ucfirst($leave->session) : '',
            ];
        });

        return view('livewire.teacher.leave.my-leave-list', ['leaves' => $leaves]);
    }
}
