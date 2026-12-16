<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Homework;

use App\Events\Notification\ClassNotificationEvent;
use App\Events\Notification\SingleNotificationEvent;
use App\Events\StandardPushEvent;
use App\Helpers\SiteHelper;
use App\Models\Homework;
use App\Models\HomeworkApproval;
use App\Models\StandardLink;
use App\Models\Teacherlink;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Class HomeworkForm
 *
 * Livewire port of the admin Home Work Create (`/admin/homework/add`) and
 * Edit (`/admin/homework/edit/{id}`) Vue forms -- both handled by the same
 * component, mirroring the Add/Edit Class (StandardLinkForm) convention.
 * The Description field's Quill editor can't bind through wire:model
 * directly, so it's wired via a wire:ignore'd element + Alpine, matching
 * the CKEditor pattern already used by the Short Term Courses feature.
 */
class HomeworkForm extends Component
{
    use Common, LogActivity, WithFileUploads;

    #[Locked]
    public ?int $homeworkId = null;

    public string $standardLinkId = '';

    public string $subjectId = '';

    public string $teacherId = '';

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
            $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

            $this->homeworkId = $homework->id;
            $this->standardLinkId = (string) $homework->standardLink_id;
            $this->subjectId = (string) $homework->subject_id;
            $this->teacherId = (string) $homework->teacher_id;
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

    public function updatedStandardLinkId(): void
    {
        $this->subjectId = '';
        $this->teacherId = '';
    }

    public function updatedSubjectId(): void
    {
        $this->teacherId = '';
    }

    protected function classOptions()
    {
        return SiteHelper::getStandardLinkList(Auth::user()->school_id) ?? collect();
    }

    protected function teacherlinksForClass()
    {
        if ($this->standardLinkId === '') {
            return collect();
        }

        $academicYear = SiteHelper::getAcademicYear(Auth::user()->school_id);

        return Teacherlink::with(['teacher', 'subject'])
            ->where([
                ['school_id', Auth::user()->school_id],
                ['academic_year_id', $academicYear->id],
                ['standardLink_id', $this->standardLinkId],
            ])->get();
    }

    protected function subjectOptions()
    {
        return $this->teacherlinksForClass()
            ->filter(fn ($link) => $link->subject !== null)
            ->unique('subject_id')
            ->map(fn ($link) => ['id' => $link->subject_id, 'name' => $link->subject->name])
            ->values();
    }

    protected function teacherOptions()
    {
        if ($this->subjectId === '') {
            return collect();
        }

        return $this->teacherlinksForClass()
            ->where('subject_id', $this->subjectId)
            ->filter(fn ($link) => $link->teacher !== null)
            ->map(fn ($link) => ['id' => $link->teacher_id, 'fullname' => $link->teacher->FullName])
            ->values();
    }

    protected function rules(): array
    {
        $schoolId = Auth::user()->school_id;

        $rules = [
            'standardLinkId' => ['required', Rule::exists('standards_link', 'id')->where('school_id', $schoolId)],
            'subjectId' => ['required', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'teacherId' => ['nullable', Rule::exists('users', 'id')
                ->where('school_id', $schoolId)
                ->where('usergroup_id', User::TEACHER_USERGROUP_ID)],
            'description' => ['nullable'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:20480'],
            'date' => ['nullable', 'after_or_equal:today'],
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
            'standardLinkId.exists' => 'Choose A Valid Class',
            'subjectId.exists' => 'Choose A Valid Subject',
            'teacherId.exists' => 'Choose A Valid Teacher',
            'attachment.mimes' => 'Choose A Valid File',
            'attachment.max' => 'Maximum File Size To Upload Is 20MB',
            'status.required' => 'Status Is Required',
        ];
    }

    public function save()
    {
        $this->validate();

        return $this->homeworkId ? $this->updateHomework() : $this->storeHomework();
    }

    protected function storeHomework()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $standardLink = StandardLink::where('id', $this->standardLinkId)->where('school_id', $schoolId)->firstOrFail();

        $homework = new Homework;
        $homework->school_id = $schoolId;
        $homework->academic_year_id = $academicYear->id;
        $homework->standardLink_id = $this->standardLinkId;
        $homework->subject_id = $this->subjectId;
        $homework->teacher_id = $this->teacherId !== '' ? $this->teacherId : $standardLink->class_teacher_id;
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

        if ($admin->id != Auth::id()) {
            $homeworkApproval->homework_id = $homework->id;
            $homeworkApproval->status = 'approved';

            event(new SingleNotificationEvent([
                'user' => $admin,
                'details' => trans('notification.homework_add_success_msg'),
            ]));
        } else {
            $homeworkApproval->homework_id = $homework->id;
            $homeworkApproval->comments = 'Created By Admin';
            $homeworkApproval->approved_by = Auth::id();
            $homeworkApproval->approved_at = date('Y-m-d');
            $homeworkApproval->status = 'approved';

            event(new StandardPushEvent([
                'school_id' => $schoolId,
                'standard_id' => $standardLink->id,
                'message' => 'New Home Work Added',
                'type' => 'homework',
            ]));

            event(new ClassNotificationEvent([
                'school_id' => $schoolId,
                'standardLink_id' => $standardLink->id,
                'details' => trans('notification.homework_add_success_msg'),
            ]));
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

        return redirect('/admin/homeworks')->with('successmessage', $message);
    }

    protected function updateHomework()
    {
        $schoolId = Auth::user()->school_id;
        $homework = Homework::where('id', $this->homeworkId)->where('school_id', $schoolId)->firstOrFail();
        $standardLink = StandardLink::where('id', $this->standardLinkId)->where('school_id', $schoolId)->firstOrFail();

        $homework->standardLink_id = $this->standardLinkId;
        $homework->subject_id = $this->subjectId;
        $homework->teacher_id = $this->teacherId !== '' ? $this->teacherId : $standardLink->class_teacher_id;
        $homework->description = $this->description;
        $homework->date = $this->date ? date('Y-m-d', strtotime($this->date)) : null;
        $homework->submission_date = $this->submissionDate ? date('Y-m-d', strtotime($this->submissionDate)) : null;
        $homework->status = $this->status;

        if ($this->attachment) {
            $homework->attachment = $this->uploadFile(Auth::user()->school->slug.'/homework', $this->attachment);
        }

        $homework->save();

        $admin = User::BySchool($schoolId)->ByRole(3)->first();

        if ($admin->id != Auth::id()) {
            event(new SingleNotificationEvent([
                'user' => $admin,
                'details' => trans('notification.homework_update_success_msg'),
            ]));
        } else {
            event(new StandardPushEvent([
                'school_id' => $schoolId,
                'standard_id' => $standardLink->id,
                'message' => 'Home Work Updated',
                'type' => 'homework',
            ]));

            event(new ClassNotificationEvent([
                'school_id' => $schoolId,
                'standardLink_id' => $standardLink->id,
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

        return redirect('/admin/homeworks')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.admin.homework.homework-form', [
            'classOptions' => $this->classOptions(),
            'subjectOptions' => $this->subjectOptions(),
            'teacherOptions' => $this->teacherOptions(),
        ]);
    }
}
