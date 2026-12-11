<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Todolist;

use App\Models\TaskAssignee;
use App\Services\TaskReaderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class TaskShow
 *
 * Livewire port of the teacher portal's View Task page
 * (`/teacher/task/view/{id}`), i.e. the `<task-show mode="teacher">` Vue
 * component, mirroring the data TaskController@show returns (used there as
 * a JSON endpoint; read directly here instead of round-tripping through it).
 */
class TaskShow extends Component
{
    #[Locked]
    public int $taskId;

    public function mount(int $taskId): void
    {
        $this->taskId = $taskId;
    }

    protected function formatLabel(?string $value): string
    {
        if (! $value) {
            return '-';
        }

        return ucwords(str_replace('_', ' ', $value));
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $task = app(TaskReaderService::class)->find($this->taskId, $schoolId);
        abort_unless($task, 404);

        $taskAssignees = TaskAssignee::with(['user', 'standardLink'])
            ->where('task_id', $task->id)
            ->get();

        $assignees = $taskAssignees->map(function ($taskAssignee) use ($task) {
            $name = '-';
            $username = '-';

            if ($taskAssignee->user) {
                $name = $taskAssignee->user->FullName ?? $taskAssignee->user->fullname ?? $taskAssignee->user->name;
                $username = $taskAssignee->user->name;
            }

            return [
                'id' => $taskAssignee->id,
                'name' => $name,
                'username' => $username,
                'class' => $taskAssignee->standardLink ? $taskAssignee->standardLink->StandardSection : null,
                'assigned_type' => $this->formatLabel($taskAssignee->assigned_type ?? $task->type),
                'status' => $taskAssignee->status,
                'claimed_by' => $taskAssignee->claimed_by,
            ];
        });

        return view('livewire.teacher.todolist.task-show', [
            'task' => $task,
            'assignees' => $assignees,
            'totalCount' => $taskAssignees->count(),
            'completionCount' => $taskAssignees->where('status', 'completed')->count(),
            'showClassColumn' => in_array($task->type, ['class', 'student'], true),
            'showClaimedColumn' => $taskAssignees->contains(fn ($a) => $a->claimed_by),
        ]);
    }
}
