<?php

namespace App\Livewire\Teacher\Leave;

use App\Helpers\SiteHelper;
use App\Models\TeacherLeaveApplication;
use App\Models\TeacherProfile;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class LeaveCheckList
 *
 * Livewire port of the `/teacher/leaves` page's "check" branch, i.e. the
 * `<leave-teacher-list type="check">` Vue component as seen by a
 * `leave_checker`, mirroring App\Http\Controllers\Teacher\LeaveController
 *
 * @list (the leave_checker branch). Shows subordinates' (TeacherProfile
 * reporting_to = Auth::id()) pending leave applications by default, or
 * their already-decided ones when "Show Approved or Rejected" is ticked --
 * these are two disjoint queries in the original, not a combined view, so
 * that's preserved here. See MyLeaveList for the other branch of this page
 * (type=apply, shown to leave_appliers).
 */
class LeaveCheckList extends Component
{
    use WithPagination;

    public string $paginationTheme = 'tailwind';

    public bool $showOther = false;

    public function updatingShowOther(): void
    {
        $this->resetPage();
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

        $subordinateIds = TeacherProfile::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['reporting_to', Auth::id()],
        ])->pluck('user_id');

        $leaves = TeacherLeaveApplication::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
        ])
            ->whereIn('user_id', $subordinateIds)
            ->where('status', $this->showOther ? '!=' : '=', 'pending')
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
                'teacher_name' => optional($leave->teacher)->FullName,
                'from_date' => $leave->from_date->format('d M Y'),
                'to_date' => $leave->to_date->format('d M Y'),
                'reason' => optional($leave->absentReason)->title,
                'remarks' => $leave->remarks,
                'leave_type' => optional($leave->leaveType)->name,
                'applied_at' => $leave->created_at?->format('d M Y h:i:s A'),
                'leave_days' => $leaveDays,
                'comments' => $leave->comments,
                'status' => ucfirst($leave->status),
                'status_class' => $this->statusClass($leave->status),
                'session' => $leave->session ? ucfirst($leave->session) : '',
            ];
        });

        return view('livewire.teacher.leave.leave-check-list', ['leaves' => $leaves]);
    }
}
