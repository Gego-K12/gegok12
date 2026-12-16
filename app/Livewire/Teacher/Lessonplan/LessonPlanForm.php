<?php

namespace App\Livewire\Teacher\Lessonplan;

use App\Events\Notification\SingleNotificationEvent;
use App\Helpers\SiteHelper;
use App\Livewire\Teacher\Concerns\TeacherScope;
use App\Models\LessonPlan;
use App\Models\StandardLink;
use App\Models\Teacherlink;
use App\Models\TeacherProfile;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class LessonPlanForm
 *
 * Livewire port of the teacher portal's 4-step Lesson Plan Create
 * (`/teacher/lessonplan/add`) and Edit (`/teacher/lessonplan/edit/{id}`)
 * wizard, mirroring App\Http\Controllers\Teacher\LessonPlanAddController and
 * LessonPlanEditController. Each "Save & Continue" persists immediately
 * (matching the original's per-step AJAX saves, not one final submit);
 * Steps 2 and 3 also have a plain "Next" that only advances the step
 * without saving, same as the original.
 *
 * Two things fixed rather than reproduced:
 * - The original Edit flow never checked that the lesson plan actually
 *   belonged to the logged-in teacher (LessonPlan::where('id', $id) with
 *   no teacher scoping at all), so any teacher could edit any other
 *   teacher's lesson plan by guessing the id. mount() now aborts with 404
 *   unless the viewer owns it.
 * - Nearly every per-step `check_*` custom validation rule
 *   (check_title, check_description, check_objective, ... check_notes)
 *   validated the literal field name string, not the submitted value
 *   (`preg_match($pattern, $attribute)` instead of `$value`), so they
 *   could never fail. Left out rather than faithfully reproducing dead
 *   checks; only unit_name's check (the one rule that got this right) is
 *   kept.
 */
class LessonPlanForm extends Component
{
    use Common, LogActivity, TeacherScope;

    #[Locked]
    public ?int $lessonPlanId = null;

    #[Locked]
    public bool $isEditFlow = false;

    #[Locked]
    public int $currentStep = 1;

    // Step 1
    public string $standardLinkId = '';

    public string $subjectId = '';

    public string $unitNo = '';

    public string $unitName = '';

    public string $title = '';

    public string $durationMinutes = '';

    public string $description = '';

    // Step 2
    public string $objective = '';

    public string $materialsRequired = '';

    public string $assessment = '';

    // Step 3
    public string $introduction = '';

    public string $procedure = '';

    public string $conclusion = '';

    // Step 4
    public string $modification = '';

    public string $notes = '';

    public function mount($id = null): void
    {
        if ($id) {
            $lessonPlan = $this->loadOwnLessonPlan($id);

            $this->isEditFlow = true;
            $this->lessonPlanId = $lessonPlan->id;
            $this->standardLinkId = (string) $lessonPlan->teacherlink->standardLink_id;
            $this->subjectId = (string) $lessonPlan->teacherlink->subject_id;
            $this->unitNo = (string) $lessonPlan->unit_no;
            $this->unitName = (string) $lessonPlan->unit_name;
            $this->title = (string) $lessonPlan->title;
            $parts = explode(':', $lessonPlan->duration);
            $this->durationMinutes = (string) ($parts[0] * 60 + $parts[1]);
            $this->description = (string) $lessonPlan->description;
            $this->objective = (string) $lessonPlan->objective;
            $this->materialsRequired = (string) $lessonPlan->materials_required;
            $this->assessment = (string) $lessonPlan->assessment;
            $this->introduction = (string) $lessonPlan->introduction;
            $this->procedure = (string) $lessonPlan->procedure;
            $this->conclusion = (string) $lessonPlan->conclusion;
            $this->modification = (string) $lessonPlan->modification;
            $this->notes = (string) $lessonPlan->notes;
        }
    }

    /**
     * Re-load a lesson plan the logged-in teacher may edit: it must belong
     * to their school (via its teacherlink) and to a teacherlink they own.
     * Used by mount() AND every save step -- never trust $lessonPlanId.
     */
    protected function loadOwnLessonPlan($id): LessonPlan
    {
        $lessonPlan = LessonPlan::with('teacherlink')
            ->where('id', $id)
            ->whereHas('teacherlink', fn ($q) => $q
                ->where('school_id', Auth::user()->school_id)
                ->where('teacher_id', Auth::id()))
            ->first();

        abort_unless($lessonPlan, 404);

        return $lessonPlan;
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

    public function goToStep(int $step): void
    {
        // Steps beyond 1 only make sense once step 1 has created the plan.
        $this->currentStep = $this->lessonPlanId === null ? 1 : max(1, min(4, $step));
    }

    protected function step1Rules(): array
    {
        $rules = [
            'unitNo' => ['required', 'numeric'],
            'unitName' => ['required', 'regex:/^[A-Za-z\s]+$/'],
            'durationMinutes' => ['required', 'numeric'],
            'title' => ['required', 'max:50'],
            'description' => ['required'],
        ];

        if ($this->lessonPlanId === null) {
            $rules['standardLinkId'] = ['required'];
            $rules['subjectId'] = ['required'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'standardLinkId.required' => 'Class Is Required',
            'subjectId.required' => 'Subject Is Required',
            'unitNo.required' => 'Unit Number Is Required',
            'unitNo.numeric' => 'Unit Number Should Be Number',
            'unitName.required' => 'Unit Name Is Required',
            'unitName.regex' => 'Enter Valid Unit Name',
            'durationMinutes.required' => 'Duration Is Required',
            'durationMinutes.numeric' => 'Duration Should Be Number',
            'title.required' => 'Title Is Required',
            'title.max' => 'Title Cannot Be More Than 50 Characters',
            'description.required' => 'Unit Breakdown Is Required',
            'objective.required' => 'Objective is required',
            'materialsRequired.required' => 'Materials Required is required',
            'assessment.required' => 'Assessment is required',
            'introduction.required' => 'Introduction is required',
            'procedure.required' => 'Procedure is required',
            'conclusion.required' => 'Conclusion is required',
        ];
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

    public function saveStep1(): void
    {
        $this->validate($this->step1Rules());

        $duration = date('H:i:s', mktime(0, (int) $this->durationMinutes, 0));

        if ($this->lessonPlanId === null) {
            $teacherLink = Teacherlink::where([
                ['school_id', Auth::user()->school_id],
                ['standardLink_id', $this->standardLinkId],
                ['subject_id', $this->subjectId],
                ['teacher_id', Auth::id()],
            ])->firstOrFail();

            $lessonPlan = new LessonPlan;
            $lessonPlan->teacher_link_id = $teacherLink->id;
            $lessonPlan->unit_no = $this->unitNo;
            $lessonPlan->unit_name = $this->unitName;
            $lessonPlan->title = $this->title;
            $lessonPlan->duration = $duration;
            $lessonPlan->description = $this->description;
            $lessonPlan->status = 'draft';
            $lessonPlan->save();

            $this->lessonPlanId = $lessonPlan->id;
            $logName = LOGNAME_ADD_LESSON_PLAN_1;
        } else {
            $lessonPlan = $this->loadOwnLessonPlan($this->lessonPlanId);
            $lessonPlan->unit_no = $this->unitNo;
            $lessonPlan->unit_name = $this->unitName;
            $lessonPlan->title = $this->title;
            $lessonPlan->duration = $duration;
            $lessonPlan->description = $this->description;
            $lessonPlan->status = 'pending';
            $lessonPlan->save();
            $logName = LOGNAME_EDIT_LESSON_PLAN_1;
        }

        $message = trans('messages.save_success_msg', ['module' => 'Step 1']);
        $this->doActivityLog($lessonPlan, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $logName, $message);

        $this->currentStep = 2;
    }

    public function saveStep2(): void
    {
        $this->validate([
            'objective' => ['required'],
            'materialsRequired' => ['required'],
            'assessment' => ['required'],
        ]);

        $lessonPlan = $this->loadOwnLessonPlan($this->lessonPlanId);
        $lessonPlan->objective = $this->objective;
        $lessonPlan->materials_required = $this->materialsRequired;
        $lessonPlan->assessment = $this->assessment;
        $lessonPlan->status = $this->isEditFlow ? 'pending' : 'draft';
        $lessonPlan->save();

        $logName = $this->isEditFlow ? LOGNAME_EDIT_LESSON_PLAN_2 : LOGNAME_ADD_LESSON_PLAN_2;
        $message = trans('messages.save_success_msg', ['module' => 'Step 2']);
        $this->doActivityLog($lessonPlan, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $logName, $message);

        $this->currentStep = 3;
    }

    public function saveStep3(): void
    {
        $this->validate([
            'introduction' => ['required'],
            'procedure' => ['required'],
            'conclusion' => ['required'],
        ]);

        $lessonPlan = $this->loadOwnLessonPlan($this->lessonPlanId);
        $lessonPlan->introduction = $this->introduction;
        $lessonPlan->procedure = $this->procedure;
        $lessonPlan->conclusion = $this->conclusion;
        $lessonPlan->status = 'pending';
        $lessonPlan->save();

        $this->notifyPrincipal($this->isEditFlow ? 'notification.lesson_plan_update_success_msg' : 'notification.lesson_plan_add_success_msg');

        $message = trans('messages.save_success_msg', ['module' => 'Step 3']);
        $this->doActivityLog($lessonPlan, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $this->isEditFlow ? LOGNAME_EDIT_LESSON_PLAN_3 : LOGNAME_ADD_LESSON_PLAN_3, $message);

        $this->currentStep = 4;
    }

    public function saveStep4()
    {
        $lessonPlan = $this->loadOwnLessonPlan($this->lessonPlanId);

        $lessonPlan->notes = $this->notes;
        $lessonPlan->modification = $this->modification;
        // Status is decided server-side only: a teacher's save always goes
        // back to review; only a real principal's own plan is auto-approved.
        $lessonPlan->status = 'pending';

        if ($this->userIsPrincipal()) {
            $lessonPlan->status = 'approved';
        }

        $lessonPlan->save();

        $message = trans('messages.save_success_msg', ['module' => 'Step 4']);
        $this->doActivityLog($lessonPlan, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $this->isEditFlow ? LOGNAME_EDIT_LESSON_PLAN_4 : LOGNAME_ADD_LESSON_PLAN_4, $message);

        return redirect('/teacher/lessonplans')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.lessonplan.lesson-plan-form', [
            'classOptions' => $this->lessonPlanId === null ? $this->classOptions() : collect(),
            'subjectOptions' => $this->lessonPlanId === null ? $this->subjectOptions() : collect(),
        ]);
    }
}
