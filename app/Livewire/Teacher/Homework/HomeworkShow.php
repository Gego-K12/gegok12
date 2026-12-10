<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Homework;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Models\Homework;
use App\Models\StudentHomework;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class HomeworkShow
 *
 * Livewire port of the teacher portal's "View Homework" page
 * (`/teacher/homework/show/{id}`), mirroring App\Livewire\Admin\Homework\
 * HomeworkShow. Backed by a genuinely separate controller
 * (Teacher\StudentHomeworkController), with two real differences from the
 * admin side: a submission can't be checked twice (the legacy
 * StudentHomeworkCheckRequest's `check_status` rule), and its search
 * covers comments and roll number in addition to student name.
 */
class HomeworkShow extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    public int $homeworkId;

    public string $search = '';

    public ?int $viewFilesFor = null;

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

    public function viewFiles(int $id): void
    {
        $this->viewFilesFor = $id;
    }

    public function closeViewFiles(): void
    {
        $this->viewFilesFor = null;
    }

    public function openComments(int $id): void
    {
        $this->editCommentsFor = $id;
        $this->comments = '';
        $this->resetErrorBag();
    }

    public function closeComments(): void
    {
        $this->editCommentsFor = null;
        $this->comments = '';
    }

    protected function rules(): array
    {
        return [
            'comments' => ['nullable', 'regex:/^[A-Za-z0-9_~\-!@#\$%\^&*.,:(\)\s]+$/', 'max:100'],
        ];
    }

    protected function messages(): array
    {
        return [
            'comments.regex' => 'Enter Valid Comments',
            'comments.max' => 'Comments Cannot Be More Than 100 Characters',
        ];
    }

    public function saveComments(): void
    {
        $this->validate();

        $studentHomework = StudentHomework::with('student.parents.userParent')
            ->where('id', $this->editCommentsFor)
            ->whereHas('homework', fn ($q) => $q->where('school_id', Auth::user()->school_id))
            ->firstOrFail();

        if ($studentHomework->status === 'checked') {
            $this->addError('comments', 'Homework Already Checked');

            return;
        }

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
        $homework = Homework::with('standardLink')->where('id', $this->homeworkId)->first();

        $submissions = StudentHomework::with(['student.userprofile', 'student.studentAcademicLatest', 'teacher'])
            ->where('homework_id', $this->homeworkId)
            ->when($this->search !== '', function ($q) {
                $search = $this->search;
                $q->where(function ($outer) use ($search) {
                    $outer->where('comments', 'LIKE', '%'.$search.'%')
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->whereHas('userprofile', function ($pq) use ($search) {
                                $pq->where('firstname', 'LIKE', '%'.$search.'%')
                                    ->orWhere('lastname', 'LIKE', '%'.$search.'%');
                            })->orWhereHas('studentAcademicLatest', function ($aq) use ($search) {
                                $aq->where('roll_number', 'LIKE', '%'.$search.'%');
                            });
                        });
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate(10);

        $submissions = $submissions->through(fn ($sh) => [
            'id' => $sh->id,
            'user_fullname' => $sh->student->FullName,
            'status' => ucfirst($sh->status),
            'submitted_on' => $sh->submitted_on ? date('d-m-Y', strtotime($sh->submitted_on)) : '--',
            'checked_by' => optional($sh->teacher)->FullName,
            'checked_on' => $sh->checked_on ? date('d-m-Y', strtotime($sh->checked_on)) : '--',
            'comments' => $sh->comments,
            'reply_comment' => $sh->reply_comment,
        ]);

        $viewFiles = $this->viewFilesFor
            ? (optional(StudentHomework::find($this->viewFilesFor))->AttachmentPath ?? [])
            : [];

        return view('livewire.teacher.homework.homework-show', [
            'homework' => $homework,
            'submissions' => $submissions,
            'viewFiles' => $viewFiles,
        ]);
    }
}
