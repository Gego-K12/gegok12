<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="assignee" class="tw-form-label">Assign To<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                        <select id="assignee" wire:model.live="assignee" class="tw-form-control w-full">
                            <option value="class">Class</option>
                            <option value="self">Self</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teachers</option>
                        </select>
                        @error('assignee') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        @if (in_array($assignee, ['class', 'student']))
            <div class="my-5">
                <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                    <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                        <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                            <label for="standardLinkId" class="tw-form-label">Class<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                            <select id="standardLinkId" wire:model.live="standardLinkId" class="tw-form-control w-full">
                                <option value="" disabled>Select Class</option>
                                @foreach ($classOptions as $standard)
                                    <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                                @endforeach
                            </select>
                            @error('standardLinkId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($assignee === 'student' && $standardLinkId !== '')
            <div class="my-5">
                <div class="w-full flex flex-wrap items-center justify-between mb-3">
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <span class="px-3 border-r border-gray-200">{{ count($selectedStudentIds) }} students selected</span>
                        <button type="button" wire:click="selectAllIds('selectedStudentIds', {{ json_encode(array_column($studentOptions, 'id')) }})" class="text-indigo-600 font-medium hover:text-indigo-800">Select All</button>
                        @if (count($selectedStudentIds) > 0)
                            <button type="button" wire:click="clearSelection('selectedStudentIds')" class="text-indigo-600 font-medium hover:text-indigo-800">Select None</button>
                        @endif
                    </div>
                </div>
                @if (count($studentOptions) > 0)
                    <div class="flex flex-wrap -mx-2">
                        @foreach ($studentOptions as $user)
                            <div class="w-full lg:w-1/4 md:w-1/2 px-2 my-1.5">
                                <label class="flex items-center gap-2 border border-gray-200 rounded-lg px-3 py-2 cursor-pointer hover:bg-gray-50">
                                    <input type="checkbox" wire:model="selectedStudentIds" value="{{ $user['id'] }}" class="w-4 h-4">
                                    <span>
                                        <span class="block text-sm font-semibold text-gray-700">{{ $user['name'] }}</span>
                                        <span class="block text-xs text-gray-400">{{ $user['class'] }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-400 text-center py-4">No Students Found</p>
                @endif
                @error('selectedStudentIds') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($assignee === 'teacher')
            <div class="my-5">
                <div class="w-full flex flex-wrap items-center justify-between mb-3">
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <span class="px-3 border-r border-gray-200">{{ count($selectedTeacherIds) }} teachers selected</span>
                        <button type="button" wire:click="selectAllIds('selectedTeacherIds', {{ json_encode(array_column($teacherOptions, 'id')) }})" class="text-indigo-600 font-medium hover:text-indigo-800">Select All</button>
                        @if (count($selectedTeacherIds) > 0)
                            <button type="button" wire:click="clearSelection('selectedTeacherIds')" class="text-indigo-600 font-medium hover:text-indigo-800">Select None</button>
                        @endif
                    </div>
                </div>
                @if (count($teacherOptions) > 0)
                    <div class="flex flex-wrap -mx-2">
                        @foreach ($teacherOptions as $user)
                            <div class="w-full lg:w-1/4 md:w-1/2 px-2 my-1.5">
                                <label class="flex items-center gap-2 border border-gray-200 rounded-lg px-3 py-2 cursor-pointer hover:bg-gray-50">
                                    <input type="checkbox" wire:model="selectedTeacherIds" value="{{ $user['id'] }}" class="w-4 h-4">
                                    <span>
                                        <span class="block text-sm font-semibold text-gray-700">{{ $user['fullname'] }}</span>
                                        <span class="block text-xs text-gray-400">{{ $user['designation'] }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-400 text-center py-4">No Teachers Found</p>
                @endif
                @error('selectedTeacherIds') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        @endif

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="title" class="tw-form-label">Title<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                        <input type="text" id="title" wire:model="title" class="tw-form-control w-full" placeholder="Title">
                        @error('title') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="toDoList" class="tw-form-label">Description<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                        <textarea id="toDoList" wire:model="toDoList" rows="3" class="tw-form-control w-full"></textarea>
                        @error('toDoList') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="taskDate" class="tw-form-label">Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                        <input type="datetime-local" id="taskDate" wire:model="taskDate" class="tw-form-control w-full">
                        @error('taskDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="reminder" class="tw-form-label">Reminder<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                        <select id="reminder" wire:model.live="reminder" class="tw-form-control w-full">
                            <option value="" disabled>Select Reminder</option>
                            <option value="one_hour_before_the_task">One Hour Before The Task</option>
                            <option value="one_day_before_the_task">One Day Before The Task</option>
                            <option value="two_days_before_the_task">Two Days Before The Task</option>
                            <option value="others">Select Date</option>
                        </select>
                        @error('reminder') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        @if ($reminder === 'others')
            <div class="my-5">
                <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                    <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                        <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                            <label for="reminderDate" class="tw-form-label">Reminder Date<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                            <input type="datetime-local" id="reminderDate" wire:model="reminderDate" class="tw-form-control w-full">
                            @error('reminderDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url('/teacher/tasks') }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Cancel</a>
        </div>
    </form>
</div>
