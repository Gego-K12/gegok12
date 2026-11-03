<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Homework;

use App\Events\Notification\SingleNotificationEvent;
use App\Helpers\SiteHelper;
use App\Livewire\Teacher\Concerns\TeacherScope;
use App\Models\Homework;
use App\Models\HomeworkApproval;
use App\Models\StandardLink;
use App\Models\Teacherlink;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Class HomeworkForm
 *
 * Livewire port of the teacher portal's Home Work Create
 * (`/teacher/homework/add`) and Edit (`/teacher/homework/edit/{id}`) Vue
 * forms -- both handled here, mirroring App\Livewire\Admin\Homework\
 * HomeworkForm. Differs from the admin version in real ways the legacy
 * `Teacher\Approval\HomeWorkController` enforced: there's no Teacher
 * select (the legacy Vue form only showed it for mode=='admin') --
 * `teacher_id` is always the logged-in teacher; Class/Subject options are
 * restricted to classes this teacher teaches; and whether a newly
 * created homework starts 'pending' or 'approved' depends on the global
 * `settings.homework_status` flag, not a fixed rule.
 */
class HomeworkForm extends Component
{
    use Common, LogActivity, TeacherScope, WithFileUploads;

    #[Locked]
    public ?int $homeworkId = null;

    public string $standardLinkId = '';

    public string $subjectId = '';

    public string $description = '';

    public $attachment;

    #[Locked]
    public ?string $existingAttachmentPath = null;

    public string $date = '';

    public string $submissionDate = '';

    public string $status = '';

    public function mount($id = null, $standardLinkId = null): void
    {
        if ($id) {
            $homework = $this->loadEditableHomework($id);

            $this->homeworkId = $homework->id;
            $this->standardLinkId = (string) $homework->standardLink_id;
            $this->subjectId = (string) $homework->subject_id;
            $this->description = $homework->description ?? '';
            $this->existingAttachmentPath = $homework->attachment ? $homework->AttachmentPath : null;
            $this->date = $homework->date ? $homework->date->format('Y-m-d') : '';
            $this->submissionDate = $homework->submission_date ? date('Y-m-d', strtotime($homework->submission_date)) : '';
            $this->status = $homework->status ?? '';
        } else {
            $this->standardLinkId = $standardLinkId ?? '';
            $this->date = Carbon::now()->format('Y-m-d');
        }
    }

    /**
     * Same school, and a plain teacher may only edit their own homework.
     */
    protected function loadEditableHomework($id): Homework
    {
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        abort_unless($this->canManageOwnedBy($homework->teacher_id), 403);

        return $homework;
    }

    public function updatedStandardLinkId(): void
    {
        $this->subjectId = '';
    }

    protected function teacherStandardLinkIds()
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

        return $classTeacherIds->merge($subjectTeacherIds)->unique();
    }

    protected function classOptions()
    {
        return StandardLink::whereIn('id', $this->teacherStandardLinkIds())->get()
            ->map(fn ($standardLink) => ['id' => $standardLink->id, 'standard_section' => $standardLink->StandardSection]);
    }

    protected function subjectOptions()
    {
        if ($this->standardLinkId === '') {
            return collect();
        }

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        return Teacherlink::with('subject')
            ->where([
                ['school_id', $schoolId],
                ['academic_year_id', $academicYear->id],
                ['teacher_id', Auth::id()],
                ['standardLink_id', $this->standardLinkId],
            ])->get()
            ->filter(fn ($link) => $link->subject !== null)
            ->unique('subject_id')
            ->map(fn ($link) => ['id' => $link->subject_id, 'name' => $link->subject->name])
            ->values();
    }

    protected function rules(): array
    {
        $rules = [
            'standardLinkId' => ['required'],
            'subjectId' => ['required'],
            'description' => ['nullable'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:20480'],
            // "not in the past" only applies when creating; an existing
            // homework keeps its original date on edit.
            'date' => $this->homeworkId ? ['nullable', 'date'] : ['nullable', 'after_or_equal:today'],
            'submissionDate' => ['required', 'after_or_equal:date'],
            'status' => ['required', 'in:draft,publish'],
        ];

        if ($this->status === 'publish') {
            $rules['description'][] = 'required';
            $rules['date'][] = 'required';
            $rules['date'][] = 'before:submissionDate';
            $rules['submissionDate'][] = 'after:date';
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'standardLinkId.required' => 'Class Is Required',
            'subjectId.required' => 'Subject Is Required',
            'description.required' => 'Description Is Required',
            'date.required' => 'Date Is Required',
            'date.before' => 'Date must be before the submission date',
            'submissionDate.required' => 'Submission Date Is Required',
            'submissionDate.after_or_equal' => 'Submission date must be on or after the date',
            'submissionDate.after' => 'Submission date must be after the date',
            'attachment.mimes' => 'Choose A Valid File',
            'attachment.max' => 'Maximum File Size To Upload Is 20MB',
            'status.required' => 'Status Is Required',
        ];
    }

    public function save()
    {
        $this->validate();

        if ($this->homeworkId) {
            $homework = $this->loadEditableHomework($this->homeworkId);
            if ((string) $homework->standardLink_id !== (string) $this->standardLinkId
                || (string) $homework->subject_id !== (string) $this->subjectId) {
                $this->assertAllowedClassSubject($this->standardLinkId, $this->subjectId);
            }

            return $this->updateHomework($homework);
        }

        $this->assertAllowedClassSubject($this->standardLinkId, $this->subjectId);

        return $this->storeHomework();
    }

    protected function approvalStatus(): string
    {
        return config('settings.homework_status') == 1 ? 'pending' : 'approved';
    }

    protected function storeHomework()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $homework = new Homework;
        $homework->school_id = $schoolId;
        $homework->academic_year_id = $academicYear->id;
        $homework->standardLink_id = $this->standardLinkId;
        $homework->subject_id = $this->subjectId;
        $homework->teacher_id = Auth::id();
        $homework->description = $this->description;
        $homework->date = $this->date ? date('Y-m-d', strtotime($this->date)) : null;
        $homework->submission_date = $this->submissionDate ? date('Y-m-d', strtotime($this->submissionDate)) : null;
        $homework->status = $this->status;

        if ($this->attachment) {
            $homework->attachment = $this->uploadFile(Auth::user()->school->slug.'/homework', $this->attachment);
        }

        $homework->save();

        $homeworkApproval = new HomeworkApproval;
        $admin = User::BySchool($schoolId)->ByRole(3)->first();
        $statusApproval = $this->approvalStatus();

        if (! $admin || $admin->id != Auth::id()) {
            $homeworkApproval->homework_id = $homework->id;
            $homeworkApproval->status = $statusApproval;

            if ($admin) {
                event(new SingleNotificationEvent([
                    'user' => $admin,
                    'details' => trans('notification.homework_add_success_msg'),
                ]));
            }
        } else {
            $homeworkApproval->homework_id = $homework->id;
            $homeworkApproval->comments = 'Created By Admin';
            $homeworkApproval->approved_by = Auth::id();
            $homeworkApproval->approved_at = date('Y-m-d');
            $homeworkApproval->status = $statusApproval;
        }

        $homeworkApproval->save();

        $message = trans('messages.add_success_msg', ['module' => 'Homeworks']);
        $this->doActivityLog(
            $homework,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_HOMEWORK,
            $message
        );

        return redirect('/teacher/homeworks')->with('successmessage', $message);
    }

    protected function updateHomework(Homework $homework)
    {
        $schoolId = Auth::user()->school_id;

        $homework->standardLink_id = $this->standardLinkId;
        $homework->subject_id = $this->subjectId;
        // teacher_id is intentionally NOT reassigned on edit: the homework
        // stays owned by the teacher who created it.
        $homework->description = $this->description;
        $homework->date = $this->date ? date('Y-m-d', strtotime($this->date)) : null;
        $homework->submission_date = $this->submissionDate ? date('Y-m-d', strtotime($this->submissionDate)) : null;
        $homework->status = $this->status;

        // Unlike the original teacher-portal update() (which wiped the
        // attachment to an empty string whenever no new file was re-uploaded),
        // the existing attachment is preserved here when none is provided --
        // matching the admin-side behavior, which never had that bug.
        if ($this->attachment) {
            $homework->attachment = $this->uploadFile(Auth::user()->school->slug.'/homework', $this->attachment);
        }

        $homework->save();

        $admin = User::BySchool($schoolId)->ByRole(3)->first();
        if ($admin && $admin->id != Auth::id()) {
            event(new SingleNotificationEvent([
                'user' => $admin,
                'details' => trans('notification.homework_update_success_msg'),
            ]));
        }

        $message = trans('messages.update_success_msg', ['module' => 'Homeworks']);
        $this->doActivityLog(
            $homework,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_EDIT_HOMEWORK,
            $message
        );

        return redirect('/teacher/homeworks')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.homework.homework-form', [
            'classOptions' => $this->classOptions(),
            'subjectOptions' => $this->subjectOptions(),
        ]);
    }
}
