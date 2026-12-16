<?php

namespace App\Livewire\Teacher\Lessonplan;

use App\Models\LessonPlan;
use App\Models\LessonPlanApproval;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class LessonPlanApprovalForm
 *
 * Livewire port of the `<approve-lesson-plan>` Vue component embedded in
 * the Lesson Plan Show page when `?status=approve|reject`, mirroring
 * App\Http\Controllers\Teacher\LessonPlanApprovalController@approve/reject.
 */
class LessonPlanApprovalForm extends Component
{
    use Common, LogActivity;

    #[Locked]
    public int $lessonPlanId;

    #[Locked]
    public string $action = 'approve';

    public string $comments = '';

    public function mount(int $id, string $action): void
    {
        abort_unless(in_array($action, ['approve', 'reject'], true), 404);

        $this->lessonPlanId = $this->scopedLessonPlan($id)->id;
        $this->action = $action;
    }

    protected function scopedLessonPlan($id): LessonPlan
    {
        $lessonPlan = LessonPlan::where('id', $id)
            ->whereHas('teacherlink', fn ($q) => $q->where('school_id', Auth::user()->school_id))
            ->first();

        abort_unless($lessonPlan, 404);

        return $lessonPlan;
    }

    public function save()
    {
        // The original POST /teacher/lessonplan/approve|reject/{id} routes are
        // gated by middleware('role:principal'); Livewire actions bypass the
        // route middleware stack entirely, so that check has to be repeated here.
        abort_unless(Auth::user()->hasRole('principal'), 403);
        abort_unless(in_array($this->action, ['approve', 'reject'], true), 404);

        $lessonPlan = $this->scopedLessonPlan($this->lessonPlanId);

        $lessonPlanApproval = DB::transaction(function () use ($lessonPlan) {
            $lessonPlan->status = $this->action === 'approve' ? 'approved' : 'rejected';
            $lessonPlan->save();

            $lessonPlanApproval = new LessonPlanApproval;
            $lessonPlanApproval->lesson_plan_id = $lessonPlan->id;
            $lessonPlanApproval->comments = $this->comments;
            $lessonPlanApproval->approved_by = Auth::id();
            $lessonPlanApproval->approved_at = date('Y-m-d');
            $lessonPlanApproval->save();

            return $lessonPlanApproval;
        });

        $message = trans($this->action === 'approve' ? 'messages.approve_success_msg' : 'messages.reject_success_msg', ['module' => 'Lesson Plan']);

        $logName = $this->action === 'approve' ? LOGNAME_APPROVE_LESSON_PLAN : LOGNAME_REJECT_LESSON_PLAN;
        $this->doActivityLog($lessonPlanApproval, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $logName, $message);

        return redirect('/teacher/lessonplans')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.lessonplan.lesson-plan-approval-form');
    }
}
