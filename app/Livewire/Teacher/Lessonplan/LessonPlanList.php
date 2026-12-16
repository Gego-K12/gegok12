<?php

namespace App\Livewire\Teacher\Lessonplan;

use App\Helpers\SiteHelper;
use App\Livewire\Teacher\Concerns\TeacherScope;
use App\Models\LessonPlan;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class LessonPlanList
 *
 * Livewire port of the teacher portal's Lesson Plan list page
 * (`/teacher/lessonplans`), i.e. the `<list-tab-lesson>`/`<List>` Vue
 * components, mirroring App\Http\Controllers\Teacher\LessonPlanController
 *
 * @list/destroy and LessonPlanAddController@publish. Behaves differently
 * for a `principal` (sees every teacher's lesson plans for the school,
 * defaults to the "Waiting For Review" tab, can Approve/Reject) versus a
 * regular teacher (sees only their own, defaults to Draft, can Add/Edit/
 * Delete/Publish). Approve/Reject/Edit/Add/Print/Show all stay as plain
 * links to their existing pages -- out of scope for this list conversion.
 *
 * One bug found while porting was fixed rather than reproduced: the
 * original list() crashed with a 500 (uncaught BadMethodCallException)
 * the moment a search term was typed, because it called
 * `LessonPlan::search($term)` -- a Scout method the model doesn't actually
 * have (`use Searchable;` is commented out) -- which replaced the whole
 * scoped query instead of filtering it. Implemented a real, properly
 * scoped search (title/unit_name/unit_no) instead.
 */
class LessonPlanList extends Component
{
    use Common, LivewireAlert, LogActivity, TeacherScope;

    // View hint only; actions/queries re-check via userIsPrincipal().
    #[Locked]
    public bool $isPrincipal = false;

    public string $status = 'draft';

    public string $search = '';

    #[Locked]
    public ?int $publishTargetId = null;

    public string $publishStartDate = '';

    public string $publishEndDate = '';

    public function mount(): void
    {
        $this->isPrincipal = $this->userIsPrincipal();
        $this->status = $this->isPrincipal ? 'pending' : 'draft';
    }

    public function setTab(string $status): void
    {
        $this->status = $status;
    }

    /**
     * Same school (via teacherlink) and owned by the logged-in teacher
     * unless they are a principal.
     */
    protected function manageableLessonPlan($id): LessonPlan
    {
        $lessonPlan = LessonPlan::with('teacherlink')
            ->where('id', $id)
            ->whereHas('teacherlink', fn ($q) => $q->where('school_id', Auth::user()->school_id))
            ->first();

        abort_unless($lessonPlan, 404);
        abort_unless($this->canManageOwnedBy($lessonPlan->teacherlink->teacher_id), 403);

        return $lessonPlan;
    }

    public function delete(int $id): void
    {
        $lessonPlan = $this->manageableLessonPlan($id);

        $lessonPlan->status = 'cancel';
        $lessonPlan->save();
        $lessonPlan->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Lesson Plan']);
        $this->doActivityLog($lessonPlan, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_DELETE_LESSON_PLAN, $message);

        $this->alert('success', $message);
    }

    public function openPublishModal(int $id, ?string $startDate, ?string $endDate): void
    {
        $this->publishTargetId = $this->manageableLessonPlan($id)->id;
        $this->publishStartDate = $startDate ?: now()->format('Y-m-d');
        $this->publishEndDate = $endDate ?: now()->format('Y-m-d');
        $this->resetErrorBag();
    }

    public function closePublishModal(): void
    {
        $this->publishTargetId = null;
        $this->publishStartDate = '';
        $this->publishEndDate = '';
    }

    protected function rules(): array
    {
        return [
            'publishStartDate' => ['required', 'date', 'after_or_equal:today'],
            'publishEndDate' => ['required', 'date', 'after_or_equal:publishStartDate'],
        ];
    }

    protected function messages(): array
    {
        return [
            'publishStartDate.required' => 'Start date is required',
            'publishStartDate.after_or_equal' => 'Start date should not be before today',
            'publishEndDate.required' => 'End date is required',
            'publishEndDate.after_or_equal' => 'End date should be same as or after start date',
        ];
    }

    public function publish(): void
    {
        $this->validate();

        $lessonPlan = $this->manageableLessonPlan($this->publishTargetId);

        if ($lessonPlan->status !== 'approved') {
            $this->closePublishModal();

            return;
        }

        $lessonPlan->is_published = 1;
        $lessonPlan->published_at = now();
        $lessonPlan->start_date = date('Y-m-d', strtotime($this->publishStartDate));
        $lessonPlan->end_date = date('Y-m-d', strtotime($this->publishEndDate));
        $lessonPlan->save();

        $this->closePublishModal();
        $this->alert('success', 'Lesson plan published successfully');
    }

    protected function durationDisplay(string $duration): string
    {
        $hour = date('H', strtotime($duration));
        $minutes = date('i', strtotime($duration));

        if ($hour === '00') {
            return $minutes.' minutes';
        }

        if ($minutes === '00') {
            return $hour.' hours';
        }

        return $hour.' hours '.$minutes.' minutes';
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $lessonPlans = LessonPlan::with(['teacherlink.standardLink', 'teacherlink.subject', 'teacherlink.teacher'])
            ->whereHas('teacherlink', function ($query) use ($schoolId, $academicYear) {
                $query->where('school_id', $schoolId)->where('academic_year_id', $academicYear->id);
                if (! $this->userIsPrincipal()) {
                    $query->where('teacher_id', Auth::id());
                }
            })
            ->where('status', $this->status)
            ->when($this->search !== '', function ($query) {
                $query->where(function ($sub) {
                    $sub->where('title', 'LIKE', '%'.$this->search.'%')
                        ->orWhere('unit_name', 'LIKE', '%'.$this->search.'%')
                        ->orWhere('unit_no', 'LIKE', '%'.$this->search.'%');
                });
            })
            ->orderBy('id', 'DESC')
            ->get();

        $lessonPlans = $lessonPlans->map(fn ($lessonPlan) => [
            'id' => $lessonPlan->id,
            'teacher_fullname' => optional($lessonPlan->teacherlink->teacher)->FullName,
            'class' => optional($lessonPlan->teacherlink->standardLink)->StandardSection,
            'subject' => optional($lessonPlan->teacherlink->subject)->name,
            'unit_no' => $lessonPlan->unit_no,
            'unit_name' => $lessonPlan->unit_name,
            'title' => $lessonPlan->title,
            'duration' => $this->durationDisplay($lessonPlan->duration),
            'status' => $lessonPlan->status,
            'is_published' => $lessonPlan->is_published,
            'start_date' => $lessonPlan->start_date ? date('Y-m-d', strtotime($lessonPlan->start_date)) : null,
            'end_date' => $lessonPlan->end_date ? date('Y-m-d', strtotime($lessonPlan->end_date)) : null,
        ]);

        return view('livewire.teacher.lessonplan.lesson-plan-list', ['lessonPlans' => $lessonPlans]);
    }
}
