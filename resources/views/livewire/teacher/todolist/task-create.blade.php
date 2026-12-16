<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 md:p-7">
    <form wire:submit.prevent="save">

        <div class="mb-5">
            <label for="title" class="block text-sm font-semibold text-gray-700 mb-1.5">Task title<span class="text-red-500">*</span></label>
            <input type="text" id="title" wire:model="title" class="tw-form-control w-full lg:w-3/4" placeholder="e.g. Complete worksheet on osmosis">
            @error('title') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>

        <div class="mb-5">
            <label for="toDoList" class="block text-sm font-semibold text-gray-700 mb-1.5">Description <span class="text-gray-400 font-normal">(optional)</span></label>
            <textarea id="toDoList" wire:model="toDoList" rows="3" class="tw-form-control w-full lg:w-3/4" placeholder="Add notes or instructions..."></textarea>
            @error('toDoList') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>

        <div class="mb-5">
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Assign to</label>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-2.5 w-full lg:w-3/4">
                @foreach ([
                    ['id' => 'self', 'icon' => '👤', 'title' => 'Myself', 'sub' => 'Personal reminder'],
                    ['id' => 'student', 'icon' => '🎓', 'title' => 'Students', 'sub' => 'One or more'],
                    ['id' => 'class', 'icon' => '🏫', 'title' => 'Whole class', 'sub' => 'One or more classes'],
                    ['id' => 'group', 'icon' => '👥', 'title' => 'Groups', 'sub' => 'One or more groups'],
                    ['id' => 'teacher', 'icon' => '📋', 'title' => 'Teaching staff', 'sub' => 'One or more'],
                    ['id' => 'non_teaching', 'icon' => '🔧', 'title' => 'Non-teaching', 'sub' => 'Support staff'],
                ] as $card)
                    <button type="button" wire:click="setAssignee('{{ $card['id'] }}')" class="flex items-center gap-2.5 border-[1.5px] rounded-lg px-3 py-2.5 text-left transition-colors {{ $assignee === $card['id'] ? 'bg-gray-900 border-gray-900 text-white' : 'bg-white border-gray-200 hover:bg-gray-50' }}">
                        <span class="text-base shrink-0">{{ $card['icon'] }}</span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold leading-tight">{{ $card['title'] }}</span>
                            <span class="block text-xs leading-tight mt-0.5 {{ $assignee === $card['id'] ? 'text-gray-300' : 'text-gray-400' }}">{{ $card['sub'] }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
            @error('assignee') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>

        @if (in_array($assignee, ['student', 'group']))
            <div class="mb-5 w-full lg:w-3/4">
                <label for="standardLinkId" class="block text-sm font-semibold text-gray-700 mb-1.5">Class<span class="text-red-500">*</span></label>
                <select id="standardLinkId" wire:model.live="standardLinkId" class="tw-form-control w-full">
                    <option value="" disabled>Select Class</option>
                    @foreach ($classOptions as $standard)
                        <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                    @endforeach
                </select>
                @error('standardLinkId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'class')
            <div class="mb-5 w-full lg:w-3/4">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Select class(es)</label>
                @include('livewire.teacher.todolist.partials.dual-picker', [
                    'pickerField' => 'selectedClassIds',
                    'pickerOptions' => $classOptions,
                    'pickerSelected' => $selectedClassIds,
                    'pickerLabel' => 'standard_section',
                    'pickerSub' => null,
                    'pickerSearchModel' => 'classSearch',
                    'pickerSearchValue' => $classSearch,
                    'pickerEmptyAvailable' => 'No classes found',
                    'pickerEmptySelected' => 'No classes selected',
                ])
                @error('selectedClassIds') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'student' && $standardLinkId !== '')
            <div class="mb-5 w-full lg:w-3/4">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Select students</label>
                @include('livewire.teacher.todolist.partials.dual-picker', [
                    'pickerField' => 'selectedStudentIds',
                    'pickerOptions' => $studentOptions,
                    'pickerSelected' => $selectedStudentIds,
                    'pickerLabel' => 'name',
                    'pickerSub' => 'class',
                    'pickerEmptyAvailable' => 'No students available',
                    'pickerEmptySelected' => 'No students selected',
                ])
                @error('selectedStudentIds') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'group' && $standardLinkId !== '')
            <div class="mb-5 w-full lg:w-3/4">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Select groups</label>
                @include('livewire.teacher.todolist.partials.dual-picker', [
                    'pickerField' => 'selectedGroupIds',
                    'pickerOptions' => $groupOptions,
                    'pickerSelected' => $selectedGroupIds,
                    'pickerLabel' => 'group_name',
                    'pickerSub' => 'created_at',
                    'pickerEmptyAvailable' => 'No groups available',
                    'pickerEmptySelected' => 'No groups selected',
                ])
                @error('selectedGroupIds') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'teacher')
            <div class="mb-5 w-full lg:w-3/4">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Select teaching staff</label>
                @include('livewire.teacher.todolist.partials.dual-picker', [
                    'pickerField' => 'selectedTeacherIds',
                    'pickerOptions' => $teacherOptions,
                    'pickerSelected' => $selectedTeacherIds,
                    'pickerLabel' => 'fullname',
                    'pickerSub' => 'designation',
                    'pickerEmptyAvailable' => 'No staff available',
                    'pickerEmptySelected' => 'No staff selected',
                ])
                @error('selectedTeacherIds') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'non_teaching')
            <div class="mb-5 w-full lg:w-3/4">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Select non-teaching staff</label>
                @include('livewire.teacher.todolist.partials.dual-picker', [
                    'pickerField' => 'selectedNonTeacherIds',
                    'pickerOptions' => $nonTeacherOptions,
                    'pickerSelected' => $selectedNonTeacherIds,
                    'pickerLabel' => 'fullname',
                    'pickerSub' => 'designation',
                    'pickerEmptyAvailable' => 'No staff available',
                    'pickerEmptySelected' => 'No staff selected',
                ])
                @error('selectedNonTeacherIds') <span class="text-red-500 text-xs font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'group')
            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Task Type</label>
                <div class="inline-flex border-[1.5px] border-gray-300 rounded-lg overflow-hidden">
                    @foreach (['individual' => 'Individual', 'group_task' => 'Group task', 'open' => 'Open task'] as $value => $label)
                        <button type="button" wire:click="$set('taskType', '{{ $value }}')" class="px-4 py-2 text-sm font-medium border-r border-gray-300 last:border-r-0 {{ $taskType === $value ? 'bg-gray-900 text-white' : 'bg-gray-50 text-gray-700 hover:bg-gray-100' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mb-5 w-full lg:w-3/4">
            <label for="taskDate" class="block text-sm font-semibold text-gray-700 mb-1.5">Due date<span class="text-red-500">*</span></label>
            <input type="datetime-local" id="taskDate" wire:model="taskDate" class="tw-form-control w-full">
            @error('taskDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>

        <div class="mb-5 w-full lg:w-3/4">
            <label for="reminder" class="block text-sm font-semibold text-gray-700 mb-1.5">Reminder<span class="text-red-500">*</span></label>
            <select id="reminder" wire:model.live="reminder" class="tw-form-control w-full">
                <option value="" disabled>Select Reminder</option>
                <option value="one_hour_before_the_task">One Hour Before The Task</option>
                <option value="one_day_before_the_task">One Day Before The Task</option>
                <option value="two_days_before_the_task">Two Days Before The Task</option>
                <option value="others">Select Date</option>
            </select>
            @error('reminder') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>

        @if ($reminder === 'others')
            <div class="mb-5 w-full lg:w-3/4">
                <label for="reminderDate" class="block text-sm font-semibold text-gray-700 mb-1.5">Reminder Date<span class="text-red-500">*</span></label>
                <input type="datetime-local" id="reminderDate" wire:model="reminderDate" class="tw-form-control w-full">
                @error('reminderDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        @endif

        <div class="mb-6 w-full lg:w-3/4">
            <label for="priority" class="block text-sm font-semibold text-gray-700 mb-1.5">Priority</label>
            <select id="priority" wire:model="priority" class="tw-form-control w-full">
                <option value="" disabled>Select Priority</option>
                <option value="low">Low</option>
                <option value="normal">Normal</option>
                <option value="high">High</option>
            </select>
            @error('priority') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
        </div>

        <div class="flex gap-2.5">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="px-5 py-2 rounded-lg bg-gray-900 text-white text-sm font-semibold hover:bg-gray-800">Submit</button>
            <a href="{{ url('/teacher/task/add') }}" class="px-5 py-2 rounded-lg bg-white text-gray-700 text-sm font-medium border border-gray-300 hover:bg-gray-50">Reset</a>
        </div>
    </form>
</div>
