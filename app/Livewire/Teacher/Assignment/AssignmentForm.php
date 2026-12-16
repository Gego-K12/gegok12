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
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Class AssignmentForm
 *
 * Livewire port of the teacher portal's Assignment Create
 * (`/teacher/assignment/add`) and Edit (`/teacher/assignment/edit/{id}`) Vue
 * forms, mirroring the live App\Http\Controllers\Teacher\Approval\
 * AssignmentController@store/update (the plain Teacher\AssignmentController
 * is dead code -- its routes are commented out in routes/teacher.php). Class
 * and Subject are only shown/editable on create, matching the original
 * Edit.vue, which never submitted them.
 */
class AssignmentForm extends Component
{
    use Common, LogActivity, TeacherScope, WithFileUploads;

    #[Locked]
    public ?int $assignmentId = null;

    public string $standardLinkId = '';

    public string $subjectId = '';

    public string $title = '';

    public string $description = '';

    public $attachment;

    #[Locked]
    public ?string $existingAttachmentPath = null;

    public string $marks = '';

    public string $assignedDate = '';

    public string $submissionDate = '';

    public string $status = '';

    public function mount($id = null): void
    {
        if ($id) {
            $assignment = $this->loadEditableAssignment($id);

            $this->assignmentId = $assignment->id;
            $this->standardLinkId = (string) $assignment->standardLink_id;
            $this->subjectId = (string) $assignment->subject_id;
            $this->title = (string) $assignment->title;
            $this->description = (string) $assignment->description;
            $this->existingAttachmentPath = $assignment->attachment ? $assignment->AttachmentPath : null;
            $this->marks = $assignment->marks !== null ? (string) $assignment->marks : '';
            $this->assignedDate = $assignment->assigned_date ? $assignment->assigned_date->format('Y-m-d') : '';
            $this->submissionDate = $assignment->submission_date ? $assignment->submission_date->format('Y-m-d') : '';
            $this->status = $assignment->status ?? '';
        }
    }

    /**
     * Same school, and a plain teacher may only edit their own assignment.
     */
    protected function loadEditableAssignment($id): Assignment
    {
        $assignment = Assignment::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        abort_unless($this->canManageOwnedBy($assignment->teacher_id), 403);

        return $assignment;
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
            'title' => ['nullable', 'max:50', 'regex:/\p{L}\p{M}*|./u'],
            'description' => ['nullable', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:20480'],
            'marks' => ['nullable'],
            'assignedDate' => ['nullable', 'after_or_equal:today'],
            'submissionDate' => ['nullable'],
            'status' => ['required', 'in:pending,ongoing'],
        ];

        if ($this->assignmentId === null) {
            $rules['standardLinkId'] = ['required'];
            $rules['subjectId'] = ['required'];
        }

        if ($this->status === 'ongoing') {
            $rules['title'] = ['required', 'max:50', 'regex:/\p{L}\p{M}*|./u'];
            $rules['description'] = ['required', 'max:255'];
            $rules['marks'] = [
                'required', 'numeric',
                fn ($attribute, $value, $fail) => $value >= 100 ? $fail('Mark cannot be more than 100') : null,
                fn ($attribute, $value, $fail) => ! preg_match('/^[0-9]+$/', (string) $value) ? $fail('Enter Valid Mark') : null,
            ];
            $rules['assignedDate'] = ['required', 'after_or_equal:today', 'before:submissionDate'];
            $rules['submissionDate'] = ['required', 'after:assignedDate'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'standardLinkId.required' => 'Class is required',
            'subjectId.required' => 'Subject is required',
            'title.required' => 'Title is required',
            'title.max' => 'Title cannot be more than 50 characters',
            'title.regex' => 'Enter Valid Title',
            'description.required' => 'Description is required',
            'description.max' => 'Description cannot be more than 255 characters',
            'attachment.mimes' => 'Choose a valid file',
            'marks.numeric' => 'Enter Valid Mark',
            'assignedDate.required' => 'Assigned Date Required',
            'assignedDate.after_or_equal' => 'Choose Valid Assigned Date',
            'assignedDate.before' => 'Assigned date must be before the submission date',
            'submissionDate.required' => 'Submission Date Required',
            'submissionDate.after' => 'Submission date must be after the assigned date',
        ];
    }

    public function save()
    {
        $this->validate();

        if ($this->assignmentId) {
            return $this->updateAssignment($this->loadEditableAssignment($this->assignmentId));
        }

        $this->assertAllowedClassSubject($this->standardLinkId, $this->subjectId);

        return $this->storeAssignment();
    }

    protected function notifyPrincipal(string $detailsKey): void
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $principal = TeacherProfile::with('user')->where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['designation', 'principal'],
        ])->first();

        if (! $principal) {
            return;
        }

        event(new SingleNotificationEvent([
            'user' => $principal->user,
            'details' => trans($detailsKey),
        ]));
    }

    protected function storeAssignment()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $assignment = new Assignment;
        $assignment->school_id = $schoolId;
        $assignment->academic_year_id = $academicYear->id;
        $assignment->standardLink_id = $this->standardLinkId;
        $assignment->subject_id = $this->subjectId;
        $assignment->teacher_id = Auth::id();
        $assignment->title = $this->title;
        $assignment->description = $this->description;
        $assignment->marks = $this->marks !== '' ? $this->marks : null;
        $assignment->assigned_date = $this->assignedDate ? date('Y-m-d', strtotime($this->assignedDate)) : null;
        $assignment->submission_date = $this->submissionDate ? date('Y-m-d', strtotime($this->submissionDate)) : null;
        $assignment->status = $this->status;

        if ($this->attachment) {
            $assignment->attachment = $this->uploadFile(Auth::user()->school->slug.'/uploads/teacher/assignment', $this->attachment);
        }

        $assignment->save();

        $assignmentApproval = new AssignmentApproval;
        $assignmentApproval->assignment_id = $assignment->id;
        $assignmentApproval->status = config('settings.assignment_status') == 1 ? 'pending' : 'approved';
        $assignmentApproval->save();

        $this->notifyPrincipal('notification.teacher_assignment_add_msg');

        event(new SinglePushEvent([
            'school_id' => $schoolId,
            'message' => 'New Assignment Added',
            'type' => 'assignment',
        ]));

        $message = trans('messages.add_success_msg', ['module' => 'Assignment']);
        $this->doActivityLog($assignment, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_ADD_ASSIGNMENT, $message);

        return redirect('/teacher/assignments')->with('successmessage', $message);
    }

    protected function updateAssignment(Assignment $assignment)
    {

        $assignment->title = $this->title;
        $assignment->description = $this->description;
        $assignment->marks = $this->marks !== '' ? $this->marks : null;
        $assignment->assigned_date = $this->assignedDate ? date('Y-m-d', strtotime($this->assignedDate)) : null;
        $assignment->submission_date = $this->submissionDate ? date('Y-m-d', strtotime($this->submissionDate)) : null;
        $assignment->status = $this->status;

        if ($this->attachment) {
            $assignment->attachment = $this->uploadFile(Auth::user()->school->slug.'/uploads/teacher/assignment', $this->attachment);
        }

        $assignment->save();

        $this->notifyPrincipal('notification.teacher_assignment_update_msg');

        event(new SinglePushEvent([
            'school_id' => Auth::user()->school_id,
            'message' => 'Assignment Updated',
            'type' => 'assignment',
        ]));

        $message = trans('messages.update_success_msg', ['module' => 'Assignment']);
        $this->doActivityLog($assignment, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_EDIT_ASSIGNMENT, $message);

        return redirect('/teacher/assignments')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.assignment.assignment-form', [
            'classOptions' => $this->assignmentId === null ? $this->classOptions() : collect(),
            'subjectOptions' => $this->assignmentId === null ? $this->subjectOptions() : collect(),
        ]);
    }
}
