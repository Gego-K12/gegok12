<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Homework;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Models\Homework;
use App\Models\StudentHomework;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class HomeworkShow
 *
 * Livewire port of the "View Homework" page (`/admin/homework/show/{id}`):
 * homework summary + the per-student submission list, with the "view
 * uploaded files" and "add checked comments" actions.
 */
class HomeworkShow extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    #[Locked]
    public int $homeworkId;

    public string $search = '';

    #[Locked]
    public ?int $viewFilesFor = null;

    #[Locked]
    public ?int $editCommentsFor = null;

    public string $comments = '';

    public function mount(int $id): void
    {
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        $this->homeworkId = $homework->id;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function resetSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    protected function homework(): Homework
    {
        return Homework::with('standardLink')
            ->where('id', $this->homeworkId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    /**
     * A submission of this homework (which itself belongs to the current school).
     */
    protected function submissionQuery($id)
    {
        $homework = $this->homework();

        return StudentHomework::where('id', $id)->where('homework_id', $homework->id);
    }

    public function viewFiles(int $id): void
    {
        $this->viewFilesFor = $this->submissionQuery($id)->firstOrFail()->id;
    }

    public function closeViewFiles(): void
    {
        $this->viewFilesFor = null;
    }

    public function openComments(int $id): void
    {
        $this->editCommentsFor = $this->submissionQuery($id)->firstOrFail()->id;
        $this->comments = '';
        $this->resetErrorBag();
    }

    public function closeComments(): void
    {
        $this->editCommentsFor = null;
        $this->comments = '';
    }

    public function saveComments(): void
    {
        $studentHomework = $this->submissionQuery($this->editCommentsFor)
            ->with('student.parents.userParent')
            ->whereHas('homework', fn ($q) => $q->where('school_id', Auth::user()->school_id))
            ->firstOrFail();

        $studentHomework->comments = $this->comments;
        $studentHomework->checked_by = Auth::id();
        $studentHomework->checked_on = date('Y-m-d');
        $studentHomework->status = 'checked';
        $studentHomework->save();

        $student = $studentHomework->student;

        foreach ($student->parents as $parent) {
            if (! $parent->userParent) {
                continue;
            }

            event(new SinglePushEvent([
                'school_id' => Auth::user()->school_id,
                'user_id' => $parent->userParent->id,
                'message' => 'Homework Checked',
                'type' => 'homework',
            ]));
        }

        event(new SingleNotificationEvent([
            'user' => $student,
            'details' => trans('notification.student_homework_check_msg'),
        ]));

        $message = trans('messages.homework_check_success_msg');

        $this->doActivityLog(
            $studentHomework,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_CHECK_HOMEWORK,
            $message
        );

        $this->closeComments();
        $this->alert('success', $message);
    }

    public function render()
    {
        $homework = $this->homework();

        $submissions = StudentHomework::with(['student.userprofile', 'teacher'])
            ->where('homework_id', $homework->id)
            ->when($this->search !== '', function ($q) {
                $search = $this->search;
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('name', 'LIKE', '%'.$search.'%')
                        ->orWhereHas('userprofile', function ($pq) use ($search) {
                            $pq->where('firstname', 'LIKE', '%'.$search.'%')
                                ->orWhere('lastname', 'LIKE', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate(10);

        $submissions = $submissions->through(fn ($sh) => [
            'id' => $sh->id,
            'user_name' => $sh->student->name,
            'user_fullname' => $sh->student->FullName,
            'status' => ucfirst($sh->status),
            'submitted_on' => $sh->submitted_on ? date('d-m-Y', strtotime($sh->submitted_on)) : '--',
            'checked_by' => optional($sh->teacher)->FullName,
            'checked_by_name' => optional($sh->teacher)->name,
            'checked_on' => $sh->checked_on ? date('d-m-Y', strtotime($sh->checked_on)) : '--',
            'comments' => $sh->comments,
            'reply_comment' => $sh->reply_comment,
        ]);

        $viewFiles = $this->viewFilesFor
            ? (optional($this->submissionQuery($this->viewFilesFor)->first())->AttachmentPath ?? [])
            : [];

        return view('livewire.admin.homework.homework-show', [
            'homework' => $homework,
            'submissions' => $submissions,
            'viewFiles' => $viewFiles,
        ]);
    }
}
