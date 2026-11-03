<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Todolist;

use App\Helpers\SiteHelper;
use App\Http\Resources\GroupResource;
use App\Http\Resources\Teacher\Studentlist as StudentlistResource;
use App\Http\Resources\Teacher\Teacher as TeacherResource;
use App\Models\Group;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\TodolistProcess;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Class TaskCreate
 *
 * Livewire port of the teacher portal's Add To Do page (`/teacher/task/add`),
 * i.e. the `<create-todo mode="teacher">` Vue component, mirroring
 * App\Http\Controllers\Teacher\TaskController@list/store (via the shared
 * TodolistProcess::addTaskAssignee()).
 *
 * The Vue original's drag-and-drop dual list boxes are ported as a simpler
 * tap-to-add / tap-to-remove available/selected pair (toggleSelection()),
 * matching the toggle-based interaction pattern already used by TaskList's
 * checkboxes rather than reintroducing draggable list JS.
 */
class TaskCreate extends Component
{
    use Common, LogActivity, TodolistProcess;

    public string $assignee = 'self';

    public string $title = '';

    public string $toDoList = '';

    public string $standardLinkId = '';

    public string $taskDate = '';

    public string $reminder = '';

    public string $reminderDate = '';

    public string $priority = '';

    public string $taskType = 'individual';

    /** @var array<int> */
    public array $selectedStudentIds = [];

    /** @var array<int> */
    public array $selectedTeacherIds = [];

    /** @var array<int> */
    public array $selectedNonTeacherIds = [];

    /** @var array<int> */
    public array $selectedGroupIds = [];

    /** @var array<int> */
    public array $selectedClassIds = [];

    public string $classSearch = '';

    public function setAssignee(string $type): void
    {
        $this->assignee = $type;
        $this->standardLinkId = '';
        $this->classSearch = '';
        $this->selectedStudentIds = [];
        $this->selectedTeacherIds = [];
        $this->selectedNonTeacherIds = [];
        $this->selectedGroupIds = [];
        $this->selectedClassIds = [];
    }

    public function updatedStandardLinkId(): void
    {
        $this->selectedGroupIds = [];
    }

    /**
     * Only these properties may be targeted by the generic picker actions
     * below -- the field name arrives from the client.
     */
    protected const SELECTION_FIELDS = [
        'selectedStudentIds', 'selectedTeacherIds', 'selectedNonTeacherIds', 'selectedGroupIds', 'selectedClassIds',
    ];

    protected function assertSelectionField(string $field): void
    {
        abort_unless(in_array($field, self::SELECTION_FIELDS, true), 422);
    }

    public function toggleSelection(string $field, int $id): void
    {
        $this->assertSelectionField($field);
        $current = $this->{$field};

        $this->{$field} = in_array($id, $current)
            ? array_values(array_diff($current, [$id]))
            : [...$current, $id];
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
            'title' => ['required', 'max:100'],
            'toDoList' => ['required', 'max:500'],
            'taskDate' => ['required', 'date', 'after:now'],
            'reminder' => ['required'],
            'priority' => ['required'],
        ];

        if ($this->reminder === 'others') {
            $rules['reminderDate'] = ['required'];
        }

        if (in_array($this->assignee, ['student', 'group'], true)) {
            $rules['standardLinkId'] = ['required'];
        }

        if ($this->assignee === 'student') {
            $rules['selectedStudentIds'] = ['required', 'array', 'min:1'];
        } elseif ($this->assignee === 'teacher') {
            $rules['selectedTeacherIds'] = ['required', 'array', 'min:1'];
        } elseif ($this->assignee === 'non_teaching') {
            $rules['selectedNonTeacherIds'] = ['required', 'array', 'min:1'];
        } elseif ($this->assignee === 'class') {
            $rules['selectedClassIds'] = ['required', 'array', 'min:1'];
        } elseif ($this->assignee === 'group') {
            $rules['selectedGroupIds'] = ['required', 'array', 'min:1'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'title.required' => 'Title Is Required',
            'title.max' => 'Title should not exceed 100 characters',
            'toDoList.required' => 'Description Is Required',
            'toDoList.max' => 'Description should not exceed 500 characters',
            'taskDate.required' => 'Task Date Is Required',
            'taskDate.after' => 'Enter a task date in the future',
            'reminder.required' => 'Reminder Is Required',
            'reminderDate.required' => 'Reminder Date Is Required',
            'priority.required' => 'Priority Is Required',
            'standardLinkId.required' => 'Class Is Required',
            'selectedStudentIds.required' => 'Select Atleast One Student',
            'selectedStudentIds.min' => 'Select Atleast One Student',
            'selectedTeacherIds.required' => 'Select Atleast One Teacher',
            'selectedTeacherIds.min' => 'Select Atleast One Teacher',
            'selectedNonTeacherIds.required' => 'Select Atleast One Staff Member',
            'selectedNonTeacherIds.min' => 'Select Atleast One Staff Member',
            'selectedClassIds.required' => 'Select Atleast One Class',
            'selectedClassIds.min' => 'Select Atleast One Class',
            'selectedGroupIds.required' => 'Select Atleast One Group',
            'selectedGroupIds.min' => 'Select Atleast One Group',
        ];
    }

    public function save()
    {
        $this->validate();

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $authId = Auth::id();

        $payload = (object) [
            'assignee' => $this->assignee,
            'title' => $this->title,
            'to_do_list' => $this->toDoList,
            'task_date' => $this->taskDate,
            'reminder' => $this->reminder,
            'reminder_date' => $this->reminderDate,
            'priority' => $this->priority,
            'task_type' => $this->taskType,
            'standardLink_id' => $this->standardLinkId,
            'selectedUsers' => $this->selectedStudentIds,
            'selectedTeachers' => $this->selectedTeacherIds,
            'non_teachers' => $this->selectedNonTeacherIds,
            'groups' => $this->selectedGroupIds,
            'class_ids' => $this->selectedClassIds,
        ];

        $task = $this->addTaskAssignee($payload, $schoolId, $academicYear->id, $authId);

        $message = trans('messages.add_success_msg', ['module' => 'Task']);
        $this->doActivityLog(
            $task,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_TASK,
            $message
        );

        return redirect('/teacher/tasks')->with('successmessage', $message);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $classOptions = SiteHelper::getStandardSubjectList($schoolId, Auth::id())['standardLinklist']->toArray(request());

        $studentOptions = $this->assignee === 'student' && $this->standardLinkId !== ''
            ? StudentlistResource::collection(SiteHelper::getClassStudents($schoolId, $academicYear->id, $this->standardLinkId))->toArray(request())
            : [];

        $teacherOptions = $this->assignee === 'teacher'
            ? TeacherResource::collection(SiteHelper::getDoToTeachers($schoolId, $academicYear->id))->toArray(request())
            : [];

        $nonTeacherOptions = $this->assignee === 'non_teaching'
            ? TeacherResource::collection(SiteHelper::getNonTeachers($schoolId, $academicYear->id))->toArray(request())
            : [];

        $groupOptions = $this->assignee === 'group' && $this->standardLinkId !== ''
            ? GroupResource::collection(Group::where('standardLink_id', $this->standardLinkId)->latest()->get())->toArray(request())
            : [];

        return view('livewire.teacher.todolist.task-create', [
            'classOptions' => $classOptions,
            'studentOptions' => $studentOptions,
            'teacherOptions' => $teacherOptions,
            'nonTeacherOptions' => $nonTeacherOptions,
            'groupOptions' => $groupOptions,
        ]);
    }
}
