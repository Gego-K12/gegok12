<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Homework;

use App\Events\Notification\ClassNotificationEvent;
use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Events\StandardPushEvent;
use App\Helpers\SiteHelper;
use App\Livewire\Teacher\Concerns\TeacherScope;
use App\Models\Homework;
use App\Models\HomeworkApproval;
use App\Models\StandardLink;
use App\Models\Teacherlink;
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
 * Class HomeworkList
 *
 * Livewire port of the teacher portal's Home Work list page
 * (`/teacher/homeworks`). Same dead `settings->approval` branch/shape as
 * the admin page (see App\Livewire\Admin\Homework\HomeworkList), but this
 * is a genuinely separate backend: `App\Http\Controllers\Teacher\Approval\
 * HomeWorkController`/`HomeWorkApprovalController` are distinct classes
 * from their Admin\Approval counterparts, with real portal-specific rules:
 * a plain teacher only ever sees their OWN homework (teacher_id); only
 * users with the Laratrust 'principal' role can approve/reject (enforced
 * here too, not just hidden in the UI); and the class/subject scope for
 * a teacher is restricted to classes they teach.
 */
class HomeworkList extends Component
{
    use Common, LivewireAlert, LogActivity, TeacherScope, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $status = 'draft';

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

        Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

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
        $homework = Homework::where('id', $this->approvalTargetId)
            ->where('school_id', $schoolId)
            ->firstOrFail();
        $homeworkApproval = HomeworkApproval::where('homework_id', $homework->id)->first();

        if (! $homeworkApproval) {
            $this->closeApprovalModal();

            return;
        }

        $homeworkApproval->comments = $this->principalComments;
        $homeworkApproval->approved_by = Auth::id();
        $homeworkApproval->approved_at = date('Y-m-d');

        if ($this->approvalAction === 'approve') {
            $homeworkApproval->status = 'approved';
            $homeworkApproval->save();

            if ($homework->date && $homework->date->format('Y-m-d') === date('Y-m-d')) {
                event(new StandardPushEvent([
                    'school_id' => $schoolId,
                    'standard_id' => $homework->standardLink_id,
                    'message' => 'New Homework Added',
                    'type' => 'homework',
                ]));

                event(new ClassNotificationEvent([
                    'school_id' => $schoolId,
                    'standardLink_id' => $homework->standardLink_id,
                    'details' => 'New Homework Added',
                ]));
            }

            $message = trans('messages.approve_success_msg', ['module' => 'Homework']);
            $this->doActivityLog(
                $homeworkApproval,
                Auth::user(),
                ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
                LOGNAME_APPROVE_HOMEWORK,
                $message
            );
        } else {
            $homeworkApproval->status = 'rejected';
            $homeworkApproval->save();

            $teacher = User::find($homework->teacher_id);

            if ($teacher) {
                event(new SinglePushEvent([
                    'school_id' => $schoolId,
                    'user_id' => $teacher->id,
                    'message' => 'Homework Rejected',
                    'type' => 'homework',
                ]));

                event(new SingleNotificationEvent([
                    'user' => $teacher,
                    'details' => trans('notification.reject_success_msg', [
                        'user' => Auth::user()->FullName,
                        'module' => 'Homework',
                    ]),
                ]));
            }

            $message = trans('messages.reject_success_msg', ['module' => 'Homework']);
            $this->doActivityLog(
                $homeworkApproval,
                Auth::user(),
                ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
                LOGNAME_REJECT_HOMEWORK,
                $message
            );
        }

        $this->closeApprovalModal();
        $this->alert('success', $message);
    }

    public function delete(int $id): void
    {
        // Same-school, and a plain teacher may only delete their own
        // homework (principals manage every homework in the school).
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($homework, 404);
        abort_unless($this->canManageOwnedBy($homework->teacher_id), 403);

        $homework->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Homework']);
        $this->doActivityLog(
            $homework,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_HOMEWORK,
            $message
        );

        $this->alert('success', $message);
    }

    protected function classOptions()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        if ($this->userIsPrincipal()) {
            return SiteHelper::getStandardLinkList($schoolId) ?? collect();
        }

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

        $homeworks = Homework::with(['standardLink', 'subject', 'homeworkApproval'])
            ->where([
                ['school_id', $schoolId],
                ['academic_year_id', $academicYear->id],
                ['status', $this->status],
            ])
            ->when(! $this->userIsPrincipal(), fn ($q) => $q->where('teacher_id', Auth::id()))
            ->when($this->standardLinkId !== '', fn ($q) => $q->where('standardLink_id', $this->standardLinkId))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('description', 'LIKE', '%'.$this->search.'%')
                        ->orWhereHas('subject', fn ($sq) => $sq->where('name', 'LIKE', '%'.$this->search.'%'));
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate(10);

        $homeworks = $homeworks->through(fn ($homework) => [
            'id' => $homework->id,
            'class_name' => optional($homework->standardLink)->StandardSection,
            'subject_name' => optional($homework->subject)->name ?? '--',
            'description' => Str::limit(strip_tags((string) $homework->description), 50),
            'date' => $homework->date ? $homework->date->format('d-m-Y') : '--',
            'submission_date' => $homework->submission_date ? date('d-m-Y', strtotime($homework->submission_date)) : '--',
            'attachment' => $homework->attachment ? $homework->AttachmentPath : null,
            'pending_count' => $homework->PendingCount,
            'status' => $homework->status,
            'status_display' => optional($homework->homeworkApproval)->status ? ucwords($homework->homeworkApproval->status) : '--',
            'approve_status' => optional($homework->homeworkApproval)->status,
            'created_by' => $homework->created_by,
        ]);

        return view('livewire.teacher.homework.homework-list', [
            'homeworks' => $homeworks,
            'classOptions' => $this->classOptions(),
        ]);
    }
}
