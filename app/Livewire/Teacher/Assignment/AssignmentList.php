<?php

namespace App\Livewire\Teacher\Assignment;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Livewire\Teacher\Concerns\TeacherScope;
use App\Models\Assignment;
use App\Models\AssignmentApproval;
use App\Models\StandardLink;
use App\Models\Teacherlink;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class AssignmentList
 *
 * Livewire port of the teacher portal's Assignment list page
 * (`/teacher/assignments`), mirroring the live
 * App\Http\Controllers\Teacher\Approval\AssignmentController@showList and
 * App\Http\Controllers\Teacher\Approval\AssignmentApprovalController
 * (the plain Teacher\AssignmentController is dead code -- its routes are
 * commented out in routes/teacher.php). A plain teacher only ever sees
 * their OWN assignments (teacher_id); a principal sees every assignment in
 * the school for the selected status and can approve/reject. The Select
 * Class dropdown is scoped to the logged-in user's own classes even for a
 * principal, matching the original's (commented-out) behaviour exactly.
 */
class AssignmentList extends Component
{
    use Common, LivewireAlert, LogActivity, TeacherScope, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $status = 'pending';

    public string $standardLinkId = '';

    public string $search = '';

    #[Locked]
    // View hint only; every action re-checks the role via userIsPrincipal().
    public bool $isPrincipal = false;

    #[Locked]
    public ?int $approvalTargetId = null;

    #[Locked]
    public string $approvalAction = '';

    public string $principalComments = '';

    public function mount(): void
    {
        $this->isPrincipal = Auth::user()->hasRole('principal');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStandardLinkId(): void
    {
        $this->resetPage();
    }

    public function setTab(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function openApprovalModal(int $id, string $action): void
    {
        abort_unless($this->userIsPrincipal(), 403);
        abort_unless(in_array($action, ['approve', 'reject'], true), 422);

        Assignment::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        $this->approvalTargetId = $id;
        $this->approvalAction = $action;
        $this->principalComments = '';
        $this->resetErrorBag();
    }

    public function closeApprovalModal(): void
    {
        $this->approvalTargetId = null;
        $this->approvalAction = '';
        $this->principalComments = '';
    }

    protected function rules(): array
    {
        return [
            'principalComments' => ['nullable', 'regex:/^[A-Za-z0-9\s]+$/', 'max:100'],
        ];
    }

    protected function messages(): array
    {
        return [
            'principalComments.regex' => 'Enter Valid Comments',
            'principalComments.max' => 'Comments Cannot Be More Than 100 Characters',
        ];
    }

    public function submitApproval(): void
    {
        abort_unless($this->userIsPrincipal(), 403);
        abort_unless(in_array($this->approvalAction, ['approve', 'reject'], true), 422);
        $this->validate();

        $schoolId = Auth::user()->school_id;
        $assignment = Assignment::where('id', $this->approvalTargetId)->where('school_id', $schoolId)->firstOrFail();
        $assignmentApproval = AssignmentApproval::where('assignment_id', $assignment->id)->first();

        if (! $assignmentApproval) {
            $this->closeApprovalModal();

            return;
        }

        $assignmentApproval->comments = $this->principalComments;
        $assignmentApproval->approved_by = Auth::id();
        $assignmentApproval->approved_at = date('Y-m-d');

        if ($this->approvalAction === 'approve') {
            $assignmentApproval->status = 'approved';
            $assignmentApproval->save();

            $message = trans('messages.approve_success_msg', ['module' => 'Assignment']);
            $this->doActivityLog($assignmentApproval, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_APPROVE_ASSIGNMENT, $message);
        } else {
            $assignmentApproval->status = 'rejected';
            $assignmentApproval->save();

            $teacher = User::find($assignment->teacher_id);

            if ($teacher) {
                event(new SinglePushEvent([
                    'school_id' => $schoolId,
                    'user_id' => $teacher->id,
                    'message' => 'Assignment Rejected',
                    'type' => 'assignment',
                ]));

                event(new SingleNotificationEvent([
                    'user' => $teacher,
                    'details' => trans('notification.reject_success_msg', ['user' => Auth::user()->FullName, 'module' => 'Assignment']),
                ]));
            }

            $message = trans('messages.reject_success_msg', ['module' => 'Assignment']);
            $this->doActivityLog($assignmentApproval, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_REJECT_ASSIGNMENT, $message);
        }

        $this->closeApprovalModal();
        $this->alert('success', $message);
    }

    public function delete(int $id): void
    {
        $assignment = Assignment::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($assignment, 404);
        abort_unless($this->canManageOwnedBy($assignment->teacher_id), 403);

        $assignment->status = 'cancel';
        $assignment->save();
        $assignment->delete();

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $principal = TeacherProfile::with('user')->where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['designation', 'principal'],
        ])->first();

        if ($principal) {
            event(new SingleNotificationEvent([
                'user' => $principal->user,
                'details' => trans('notification.teacher_assignment_delete_msg'),
            ]));
        }

        event(new SinglePushEvent([
            'school_id' => $schoolId,
            'message' => 'Assignment Deleted',
            'type' => 'assignment',
        ]));

        $message = trans('messages.delete_success_msg', ['module' => 'Assignment']);
        $this->doActivityLog($assignment, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_DELETE_ASSIGNMENT, $message);

        $this->alert('success', $message);
    }

    protected function classOptions()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $teacherId = Auth::id();

        $classTeacherIds = StandardLink::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['class_teacher_id', $teacherId],
        ])->pluck('id');

        $subjectTeacherIds = Teacherlink::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['teacher_id', $teacherId],
        ])->pluck('standardLink_id');

        $ids = $classTeacherIds->merge($subjectTeacherIds)->unique();

        return StandardLink::whereIn('id', $ids)->get()->map(fn ($standardLink) => [
            'id' => $standardLink->id,
            'standard_section' => $standardLink->StandardSection,
        ]);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $assignments = Assignment::with(['standardLink', 'subject', 'assignmentApproval'])
            ->where([
                ['school_id', $schoolId],
                ['academic_year_id', $academicYear->id],
                ['status', $this->status],
            ])
            ->when(! $this->userIsPrincipal(), fn ($q) => $q->where('teacher_id', Auth::id()))
            ->when($this->standardLinkId !== '', fn ($q) => $q->where('standardLink_id', $this->standardLinkId))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('title', 'LIKE', '%'.$this->search.'%')
                        ->orWhere('description', 'LIKE', '%'.$this->search.'%')
                        ->orWhere('marks', 'LIKE', '%'.$this->search.'%')
                        ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'LIKE', '%'.$this->search.'%'));
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate(10);

        $assignments = $assignments->through(fn ($assignment) => [
            'id' => $assignment->id,
            'class_name' => optional($assignment->standardLink)->StandardSection,
            'subject_name' => optional($assignment->subject)->name ?? '--',
            'title' => $assignment->title,
            'description' => Str::limit((string) $assignment->description, 140),
            'assigned_date' => $assignment->assigned_date ? $assignment->assigned_date->format('d M Y') : '--',
            'submission_date' => $assignment->submission_date ? $assignment->submission_date->format('d M Y') : '--',
            'attachment' => $assignment->attachment ? $assignment->AttachmentPath : null,
            'marks' => $assignment->marks,
            'status' => $assignment->status,
            'status_display' => optional($assignment->assignmentApproval)->status ? ucwords($assignment->assignmentApproval->status) : '--',
            'approve_status' => optional($assignment->assignmentApproval)->status,
            'comments' => optional($assignment->assignmentApproval)->comments,
            'show' => $assignment->assigned_date && date('Y-m-d') >= $assignment->assigned_date->format('Y-m-d'),
            'teacher_id' => $assignment->teacher_id,
        ]);

        return view('livewire.teacher.assignment.assignment-list', [
            'assignments' => $assignments,
            'classOptions' => $this->classOptions(),
        ]);
    }
}
