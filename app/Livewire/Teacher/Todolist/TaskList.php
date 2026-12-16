<?php

namespace App\Livewire\Teacher\Todolist;

use App\Helpers\SiteHelper;
use App\Models\Task;
use App\Models\TaskAssignee;
use App\Services\TaskReaderService;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\TodolistProcess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

/**
 * Class TaskList
 *
 * Livewire port of the teacher portal's To Do List page (`/teacher/tasks`),
 * i.e. the `<list-todo mode="teacher">` Vue component, mirroring
 * App\Http\Controllers\Teacher\TaskController@showlist/changeStatus/snooze/
 * destroy. The shared Vue component stays registered for the other five
 * portals (admin/accountant/library/receptionist/student) that still use
 * it with their own `mode`. The "Claim" action and the task-details modal
 * are both unreachable for mode=teacher in the original (claim is
 * student-only; the modal's `v-else` branch never fires since teacher
 * falls into the "navigate to /teacher/task/view/{id}" branch), so neither
 * is ported here.
 *
 * One bug found while porting was not reproduced: the original Delete
 * button sent an HTTP DELETE to `/teacher/task/{id}/delete`, but that route
 * is only ever registered as GET -- every delete attempt would 405. This
 * port calls the same logic TaskController::destroy() runs directly,
 * bypassing the broken route entirely (same pattern as every other list
 * conversion this session).
 */
class TaskList extends Component
{
    use Common, LivewireAlert, LogActivity, TodolistProcess;

    public string $type = 'by_me';

    public string $search = '';

    /** @var array<int> */
    public array $selectedTaskIds = [];

    public function setType(string $type): void
    {
        $this->type = $type;
        $this->selectedTaskIds = [];
    }

    public function toggleTask(int $taskId): void
    {
        if (in_array($taskId, $this->selectedTaskIds)) {
            $this->selectedTaskIds = array_values(array_diff($this->selectedTaskIds, [$taskId]));
        } else {
            $this->selectedTaskIds[] = $taskId;
        }
    }

    public function resetSearch(): void
    {
        $this->search = '';
    }

    public function snooze(int $id): void
    {
        $schoolId = Auth::user()->school_id;
        $task = app(TaskReaderService::class)->find($id, $schoolId);
        abort_unless($task, 404);

        if ($task->snooze == 0) {
            // The $data (Request) argument the shared trait method takes is
            // never actually read inside it - safe to pass null here.
            $this->snoozeTask(null, Auth::id(), $id, $schoolId);
            $mins = env('SNOOZE_TIME') / 60;
            $this->alert('success', trans('messages.task_snooze_msg', ['mins' => $mins]));
        } else {
            $this->alert('info', trans('messages.task_snooze_exists_msg'));
        }
    }

    public function completeSelected(): void
    {
        if (empty($this->selectedTaskIds)) {
            return;
        }

        DB::transaction(function () {
            foreach ($this->selectedTaskIds as $id) {
                $assignee = TaskAssignee::where([
                    ['task_id', $id],
                    ['user_id', Auth::id()],
                ])->first();

                if (! $assignee) {
                    continue;
                }

                $assignee->update(['status' => 'completed']);

                $pendingCount = TaskAssignee::where('task_id', $assignee->task_id)->where('status', 'pending')->count();
                if ($pendingCount === 0) {
                    Task::where('id', $assignee->task_id)->update(['task_status' => 1]);
                }

                $message = trans('messages.task_check_success_msg');
                $this->doActivityLog($assignee, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_MARK_TASK_COMPLETE, $message);
            }
        });

        $this->selectedTaskIds = [];
        $this->alert('success', trans('messages.task_check_success_msg'));
    }

    public function deleteTask(int $id): void
    {
        $task = app(TaskReaderService::class)->find($id, Auth::user()->school_id);
        abort_unless($task, 404);
        // Only the task's creator may delete it (matches the list UI).
        abort_unless((int) $task->user_id === (int) Auth::id(), 403);

        TaskAssignee::where('task_id', $task->id)->get()->each->delete();
        $task->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Task']);
        $this->doActivityLog($task, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_DELETE_TASK, $message);

        $this->alert('success', $message);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $tasks = app(TaskReaderService::class)->listByType(
            schoolId: $schoolId,
            academicYearId: $academicYear->id,
            type: $this->type,
            userId: Auth::id(),
            status: 0,
            search: $this->search !== '' ? $this->search : null,
            orderByIdDesc: true,
        );

        $sections = $tasks->map(function ($task) {
            $claimed = $task->taskAssignee()->whereNotNull('claimed_by')->with('claimedBy')->first();

            return [
                'task_id' => $task->id,
                'title' => ucfirst($task->title),
                'task_date' => $task->task_date ? $task->task_date->format('d-m-Y H:i:s') : '-',
                'task_flag' => $task->task_flag,
                'assignee_display' => ucwords($task->type),
                'snooze' => (strtotime($task->task_date) <= time()) ? 1 : 0,
                'auth_id' => Auth::id(),
                'created_by' => $task->user_id,
                'priority' => $task->priority,
                'total_count' => $task->taskAssignee->count(),
                'completion_count' => $task->taskAssignee->where('status', 'completed')->count(),
                'task_type' => $task->task_type,
                'claimed_by' => optional($claimed)->claimed_by,
                'claimed_by_name' => optional(optional($claimed)->claimedBy)->FullName,
            ];
        })->groupBy('task_flag');

        return view('livewire.teacher.todolist.task-list', ['sections' => $sections]);
    }
}
