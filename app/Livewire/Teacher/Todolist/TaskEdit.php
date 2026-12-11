<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Todolist;

use App\Helpers\SiteHelper;
use App\Http\Resources\Teacher\Studentlist as StudentlistResource;
use App\Http\Resources\Teacher\Teacher as TeacherResource;
use App\Models\TaskAssignee;
use App\Services\TaskReaderService;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\TodolistProcess;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class TaskEdit
 *
 * Livewire port of the teacher portal's Edit To Do page
 * (`/teacher/task/edit/{id}`), i.e. the `<edit-todo mode="teacher">` Vue
 * component, mirroring App\Http\Controllers\Teacher\TaskController@editList/
 * update (via the shared TodolistProcess::editTaskAssignee()).
 *
 * TodolistProcess::editTaskAssignee() only ever handles the 'class',
 * 'student', 'teacher' and "everything else" (self) branches -- same four
 * options the original Edit.vue's assignee dropdown offered (no group /
 * non-teaching / whole-class-picklist support, unlike the richer Add form).
 * That scope is preserved here rather than widened to match TaskCreate.
 *
 * Unlike TaskController@update, save() calls editTaskAssignee() directly
 * instead of going through TaskRequest -- that FormRequest always requires
 * `priority`, a field the original Edit.vue form never submitted, so every
 * edit submitted through the old Vue page would have failed that shared
 * validation. editTaskAssignee() itself never touches priority on update, so
 * skipping TaskRequest here just avoids inheriting a pre-existing bug that
 * would otherwise block every save, consistent with TaskList bypassing the
 * (also broken) DELETE route the same way.
 */
class TaskEdit extends Component
{
    use Common, LogActivity, TodolistProcess;

    #[Locked]
    public int $taskId;

    public string $assignee = 'self';

    public string $title = '';

    public string $toDoList = '';

    public string $standardLinkId = '';

    public string $taskDate = '';

    public string $reminder = '';

    public string $reminderDate = '';

    /** @var array<int> */
    public array $selectedStudentIds = [];

    /** @var array<int> */
    public array $selectedTeacherIds = [];

    public function mount(int $taskId): void
    {
        $schoolId = Auth::user()->school_id;
        $task = $this->ownTask($taskId);

        $this->taskId = $task->id;
        $this->assignee = $task->type;
        $this->title = $task->title;
        $this->toDoList = $task->to_do_list;
        $this->taskDate = $task->task_date ? date('Y-m-d\TH:i', strtotime($task->task_date)) : '';
        $this->reminder = $task->reminder ?? '';
        $this->reminderDate = $task->reminder_date ? date('Y-m-d\TH:i', strtotime($task->reminder_date)) : '';

        $assignees = app(TaskReaderService::class)->resolveAssignees($task);

        if ($task->type === 'student') {
            // Matches TaskController@editList's teacher-specific quirk: the
            // *first* assignee's standardLink_id, not resolveAssignees()'s
            // last-assignee value used by the other five portals.
            $this->standardLinkId = (string) (TaskAssignee::where('task_id', $taskId)->value('standardLink_id') ?? '');
            $this->selectedStudentIds = $assignees['selectedUsers'];
        } elseif ($task->type === 'class') {
            $this->standardLinkId = (string) ($assignees['standardLinkId'] ?? '');
        } elseif ($task->type === 'teacher') {
            $this->selectedTeacherIds = $assignees['selectedTeachers'];
        }
    }

    /**
     * Same school AND created by the logged-in user -- only a task's creator
     * may edit it (the list only offers Edit to the creator, too).
     */
    protected function ownTask(int $taskId)
    {
        $task = app(TaskReaderService::class)->find($taskId, Auth::user()->school_id);
        abort_unless($task, 404);
        abort_unless((int) $task->user_id === (int) Auth::id(), 403);

        return $task;
    }

    protected const SELECTION_FIELDS = ['selectedStudentIds', 'selectedTeacherIds'];

    protected function assertSelectionField(string $field): void
    {
        abort_unless(in_array($field, self::SELECTION_FIELDS, true), 422);
    }

    public function updatedAssignee(): void
    {
        $this->standardLinkId = '';
        $this->selectedStudentIds = [];
        $this->selectedTeacherIds = [];
    }

    public function selectAllIds(string $field, array $ids): void
    {
        $this->assertSelectionField($field);
        $this->{$field} = array_values(array_map('intval', array_filter($ids, 'is_numeric')));
    }

    public function clearSelection(string $field): void
    {
        $this->assertSelectionField($field);
        $this->{$field} = [];
    }

    protected function rules(): array
    {
        $rules = [
            'assignee' => ['required'],
            'title' => ['required', 'max:100'],
            'toDoList' => ['required', 'max:500'],
            'taskDate' => ['required', 'date', 'after:now'],
            'reminder' => ['required'],
        ];

        if ($this->reminder === 'others') {
            $rules['reminderDate'] = ['required'];
        }

        if ($this->assignee === 'student') {
            $rules['standardLinkId'] = ['required'];
            $rules['selectedStudentIds'] = ['required', 'array', 'min:1'];
        } elseif ($this->assignee === 'teacher') {
            $rules['selectedTeacherIds'] = ['required', 'array', 'min:1'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'assignee.required' => 'Assign To Is Required',
            'title.required' => 'Title Is Required',
            'title.max' => 'Title should not exceed 100 characters',
            'toDoList.required' => 'Description Is Required',
            'toDoList.max' => 'Description should not exceed 500 characters',
            'taskDate.required' => 'Task Date Is Required',
            'taskDate.after' => 'Enter a task date in the future',
            'reminder.required' => 'Reminder Is Required',
            'reminderDate.required' => 'Reminder Date Is Required',
            'standardLinkId.required' => 'Class Is Required',
            'selectedStudentIds.required' => 'Select Atleast One Student',
            'selectedStudentIds.min' => 'Select Atleast One Student',
            'selectedTeacherIds.required' => 'Select Atleast One Teacher',
            'selectedTeacherIds.min' => 'Select Atleast One Teacher',
        ];
    }

    public function save()
    {
        $this->ownTask($this->taskId);
        $this->validate();

        $schoolId = Auth::user()->school_id;
        $authId = Auth::id();

        $payload = (object) [
            'assignee' => $this->assignee,
            'title' => $this->title,
            'to_do_list' => $this->toDoList,
            'task_date' => $this->taskDate,
            'reminder' => $this->reminder,
            'reminder_date' => $this->reminderDate,
            'standardLink_id' => $this->standardLinkId,
            'selectedUsers' => $this->selectedStudentIds,
            'selectedTeachers' => $this->selectedTeacherIds,
        ];

        $task = $this->editTaskAssignee($payload, $authId, $this->taskId, $schoolId);

        $message = trans('messages.update_success_msg', ['module' => 'Task']);
        $this->doActivityLog(
            $task,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_EDIT_TASK,
            $message
        );

        return redirect('/teacher/tasks')->with('successmessage', $message);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $classOptions = SiteHelper::getStandardLinkList($schoolId)?->toArray(request()) ?? [];

        $studentOptions = $this->assignee === 'student' && $this->standardLinkId !== ''
            ? StudentlistResource::collection(SiteHelper::getClassStudents($schoolId, $academicYear->id, $this->standardLinkId))->toArray(request())
            : [];

        $teacherOptions = $this->assignee === 'teacher'
            ? TeacherResource::collection(SiteHelper::getTeachers($schoolId, $academicYear->id))->toArray(request())
            : [];

        return view('livewire.teacher.todolist.task-edit', [
            'classOptions' => $classOptions,
            'studentOptions' => $studentOptions,
            'teacherOptions' => $teacherOptions,
        ]);
    }
}
