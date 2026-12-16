<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Homework;

use App\Events\Notification\ClassNotificationEvent;
use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Events\StandardPushEvent;
use App\Helpers\SiteHelper;
use App\Models\Homework;
use App\Models\HomeworkApproval;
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
 * Livewire port of the admin Home Work list page (`/admin/homeworks`).
 *
 * The legacy page branched on `Auth::user()->school->settings->approval`
 * between a flat list (<home-work-list>) and a Draft/Publish tabbed
 * approval-workflow list (<list-tab-homework>). `School` has no
 * `settings` relation anywhere in this codebase, so that condition always
 * evaluates falsy -- the tabbed branch is the only one any school has
 * ever actually seen. This component ports that branch only, faithfully,
 * including approve/reject. It deliberately drops the "bulk publish/draft"
 * modal from the legacy Vue component: `approvallist` was never populated
 * by any control in that template (no row checkboxes existed), and the
 * one code path that did call it sent `all_status` values ('publish'/
 * 'draft') that never matched what the bulk endpoint checked for
 * ('approve'/'reject') -- it was already dead and broken, not worth
 * reproducing.
 */
class HomeworkList extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $status = 'draft';

    public string $standardLinkId = '';

    public string $search = '';

    #[Locked]
    public string $role = 'teacher';

    #[Locked]
    public ?int $approvalTargetId = null;

    #[Locked]
    public string $approvalAction = '';

    public string $principalComments = '';

    public function mount(): void
    {
        $schoolId = Auth::user()->school_id;
        $admin = User::BySchool($schoolId)->ByRole(3)->first();
        $this->role = (optional($admin)->id == Auth::id()) ? 'admin' : 'teacher';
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
        abort_unless(in_array($action, ['approve', 'reject'], true), 404);

        $homework = Homework::where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();

        $this->approvalTargetId = $homework->id;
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
        abort_unless(in_array($this->approvalAction, ['approve', 'reject'], true), 404);

        $this->validate();

        $homework = Homework::where('id', $this->approvalTargetId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
        $homeworkApproval = HomeworkApproval::where('homework_id', $homework->id)->first();

        if (! $homeworkApproval) {
            $this->closeApprovalModal();

            return;
        }

        $homeworkApproval->comments = $this->principalComments;
        $homeworkApproval->approved_by = Auth::id();
        $homeworkApproval->approved_at = date('Y-m-d');
        $homeworkApproval->status = $this->approvalAction === 'approve' ? 'approved' : 'rejected';
        $homeworkApproval->save();

        if ($this->approvalAction === 'approve') {
            event(new StandardPushEvent([
                'school_id' => Auth::user()->school_id,
                'standard_id' => $homework->standardLink_id,
                'message' => 'New Home Work Added',
                'type' => 'homework',
            ]));

            event(new ClassNotificationEvent([
                'school_id' => Auth::user()->school_id,
                'standardLink_id' => $homework->standardLink_id,
                'details' => trans('notification.homework_add_success_msg'),
            ]));
        }

        $message = trans(
            $this->approvalAction === 'approve' ? 'messages.approve_success_msg' : 'messages.reject_success_msg',
            ['module' => 'Homework']
        );

        $this->doActivityLog(
            $homeworkApproval,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            $this->approvalAction === 'approve' ? LOGNAME_APPROVE_HOMEWORK : LOGNAME_REJECT_HOMEWORK,
            $message
        );

        if ($homework->teacher_id) {
            $this->notifyTeacher($homework->teacher_id, $message);
        }

        $this->closeApprovalModal();
        $this->alert('success', $message);
    }

    protected function notifyTeacher(int $teacherId, string $message): void
    {
        $teacher = User::where('id', $teacherId)->where('school_id', Auth::user()->school_id)->first();

        if (! $teacher) {
            return;
        }

        event(new SinglePushEvent([
            'school_id' => Auth::user()->school_id,
            'user_id' => $teacher->id,
            'message' => $message,
            'type' => 'homework',
        ]));

        event(new SingleNotificationEvent([
            'user' => $teacher,
            'details' => $message,
        ]));
    }

    public function delete(int $id): void
    {
        $homework = Homework::where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->where('status', 'draft')
            ->first();

        abort_unless($homework, 404);

        $homework->delete();

        $admin = User::BySchool(Auth::user()->school_id)->ByRole(3)->first();
        if ($admin && $admin->id != Auth::id()) {
            event(new SingleNotificationEvent([
                'user' => $admin,
                'details' => trans('notification.homework_delete_success_msg'),
            ]));
        }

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
        return SiteHelper::getStandardLinkList(Auth::user()->school_id) ?? collect();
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
            'finished_count' => $homework->FinishedCount,
            'status' => $homework->status,
            'status_display' => optional($homework->homeworkApproval)->status ? ucwords($homework->homeworkApproval->status) : '--',
            'approve_status' => optional($homework->homeworkApproval)->status,
            'comments' => optional($homework->homeworkApproval)->comments ?: '--',
        ]);

        return view('livewire.admin.homework.homework-list', [
            'homeworks' => $homeworks,
            'classOptions' => $this->classOptions(),
        ]);
    }
}
