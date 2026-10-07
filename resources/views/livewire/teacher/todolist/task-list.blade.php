<div class="relative">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <h1 class="text-lg font-semibold text-gray-900 m-0">Tasks</h1>
            <select class="tw-form-control w-auto text-sm" wire:model.live="type">
                <option value="by_me">Assigned By Me</option>
                <option value="to_me">Assigned To Me</option>
            </select>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <div class="relative flex items-center">
                <svg viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg" class="absolute left-2.5" style="width:13px;height:13px;fill:#9ca3af;pointer-events:none">
                    <path d="M20.194,3.46c-4.613-4.613-12.121-4.613-16.734,0c-4.612,4.614-4.612,12.121,0,16.735c4.108,4.107,10.506,4.547,15.116,1.34c0.097,0.459,0.319,0.897,0.676,1.254l6.718,6.718c0.979,0.977,2.561,0.977,3.535,0c0.978-0.978,0.978-2.56,0-3.535l-6.718-6.72c-0.355-0.354-0.794-0.577-1.253-0.674C24.743,13.967,24.303,7.57,20.194,3.46z M18.073,18.074c-3.444,3.444-9.049,3.444-12.492,0c-3.442-3.444-3.442-9.048,0-12.492c3.443-3.443,9.048-3.443,12.492,0C21.517,9.026,21.517,14.63,18.073,18.074z"/>
                </svg>
                <input type="text" wire:model.live.debounce.300ms="search" class="border border-gray-300 rounded-lg pl-8 pr-3 py-1.5 text-sm bg-white text-gray-900 w-48 focus:outline-none focus:border-gray-400" placeholder="Search tasks...">
            </div>

            <a href="#" wire:click.prevent="resetSearch" class="flex items-center gap-1 px-3 py-1.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-sm font-medium whitespace-nowrap hover:bg-gray-100">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:13px;height:13px;stroke:#374151;stroke-width:2;stroke-linecap:round;stroke-linejoin:round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                </svg>
                Reset
            </a>

            @if ($type === 'to_me' && count($selectedTaskIds) > 0)
                <a href="#" wire:click.prevent="completeSelected" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-green-600 text-white text-sm font-medium whitespace-nowrap hover:bg-green-700">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:13px;height:13px;stroke:#fff;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    Mark as completed ({{ count($selectedTaskIds) }})
                </a>
            @endif

            <a href="{{ url('/teacher/task/add') }}" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-gray-900 text-white text-sm font-medium whitespace-nowrap hover:bg-gray-800">
                <svg viewBox="0 0 409.6 409.6" xmlns="http://www.w3.org/2000/svg" style="width:11px;height:11px;fill:#fff;flex-shrink:0">
                    <path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"/>
                </svg>
                New task
            </a>
        </div>
    </div>

    @if ($sections->isNotEmpty())
        <div class="mt-5 bg-white rounded-xl border border-gray-200 overflow-hidden">
            @foreach ($sections as $key => $tasklist)
                <div class="border-b border-gray-100 last:border-b-0" x-data="{ open: true }">
                    <div class="flex items-center justify-between px-5 py-3 bg-gray-50 border-b border-gray-100 cursor-pointer select-none hover:bg-gray-100" @click="open = !open">
                        <div class="flex items-center gap-2">
                            <span class="flex items-center text-gray-400 transition-transform" :class="{ '-rotate-90': !open }">
                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:16px;height:16px">
                                    <polyline points="6 9 12 15 18 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            @if ($key == 0)
                                <span class="text-xs font-bold uppercase tracking-wide text-red-600 flex items-center"><span class="inline-block w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></span>Overdue</span>
                            @elseif ($key == 1)
                                <span class="text-xs font-bold uppercase tracking-wide text-blue-600 flex items-center"><span class="inline-block w-1.5 h-1.5 rounded-full bg-blue-500 mr-1.5"></span>Today</span>
                            @else
                                <span class="text-xs font-bold uppercase tracking-wide text-green-600 flex items-center"><span class="inline-block w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span>Upcoming</span>
                            @endif
                        </div>
                        <span class="text-xs text-gray-400 font-medium">{{ count($tasklist) }} task{{ count($tasklist) !== 1 ? 's' : '' }}</span>
                    </div>

                    <div class="flex flex-col" x-show="open">
                        @forelse ($tasklist as $list)
                            @php $isChecked = in_array($list['task_id'], $selectedTaskIds); @endphp
                            <div class="group border-b border-gray-50 last:border-b-0 hover:bg-gray-50 {{ $key == 0 ? 'border-l-4 border-l-red-500' : '' }}" wire:key="task-{{ $list['task_id'] }}">
                                <div class="flex items-start gap-3.5 px-5 py-3.5 {{ $key == 0 ? 'pl-4' : '' }}">
                                    @if ($type === 'to_me')
                                        <label class="flex items-center cursor-pointer shrink-0 mt-0.5" for="chk_{{ $list['task_id'] }}">
                                            <input class="hidden" type="checkbox" id="chk_{{ $list['task_id'] }}"
                                                   @checked($isChecked)
                                                   wire:click="toggleTask({{ $list['task_id'] }})">
                                            <span class="w-[18px] h-[18px] border-2 rounded-[5px] flex items-center justify-center shrink-0 transition-colors {{ $isChecked ? 'bg-green-600 border-green-600' : 'bg-white border-gray-300' }}">
                                                <svg viewBox="0 0 24 24" fill="none" class="transition-opacity {{ $isChecked ? 'opacity-100' : 'opacity-0' }}" style="width:10px;height:10px">
                                                    <polyline points="20 6 9 17 4 12" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </span>
                                        </label>
                                    @endif

                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-medium text-gray-900 leading-snug mb-1.5">{{ $list['title'] }}</div>

                                        <div class="flex flex-wrap gap-1.5 items-center">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-purple-100 text-purple-800">{{ $list['assignee_display'] }}</span>
                                            @if ($key == 0)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-red-100 text-red-800">
                                                    Overdue &bull; {{ $list['task_date'] }}
                                                </span>
                                            @elseif ($key == 1)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-blue-100 text-blue-800">Today</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-gray-100 text-gray-700">{{ $list['task_date'] }}</span>
                                            @endif
                                            @if ($list['priority'] === 'high')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-amber-100 text-amber-800">High priority</span>
                                            @elseif ($list['priority'] === 'normal')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-sky-100 text-sky-800">Normal</span>
                                            @elseif ($list['priority'] === 'low')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-green-100 text-green-800">Low priority</span>
                                            @endif

                                            @if ($list['task_type'] === 'open' && ! $list['claimed_by'])
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-purple-100 text-purple-700">Open task</span>
                                            @elseif ($list['task_type'] === 'open' && $list['claimed_by'])
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-blue-100 text-blue-800">Claimed by {{ $list['claimed_by_name'] }}</span>
                                            @endif
                                        </div>

                                        @if ($list['completion_count'] && $list['total_count'] && $list['task_type'] !== 'open')
                                            <div class="mt-2.5">
                                                <div class="flex justify-between text-[11px] text-gray-400 mb-1">
                                                    <span>Task completion</span>
                                                    <span class="font-semibold text-gray-500">{{ $list['completion_count'] }} / {{ $list['total_count'] }}</span>
                                                </div>
                                                <div class="w-full max-w-[300px] h-[5px] bg-gray-200 rounded-full overflow-hidden">
                                                    <div class="h-full bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full transition-[width] duration-300" style="width: {{ round(($list['completion_count'] / $list['total_count']) * 100) }}%"></div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        @if ($list['snooze'] == 1)
                                            <a href="#" wire:click.prevent="snooze({{ $list['task_id'] }})" title="Snooze" class="flex items-center justify-center w-[30px] h-[30px] rounded-lg opacity-0 group-hover:opacity-100 transition-opacity hover:bg-gray-100">
                                                <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px"><text y=".9em" font-size="90">&#9200;</text></svg>
                                            </a>
                                        @endif

                                        <a href="{{ url('/teacher/task/view/'.$list['task_id']) }}" title="View" class="flex items-center justify-center w-[30px] h-[30px] rounded-lg opacity-0 group-hover:opacity-100 transition-opacity hover:bg-gray-100">
                                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;stroke:#9ca3af;stroke-width:2;stroke-linecap:round;stroke-linejoin:round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>

                                        @if ($list['auth_id'] == $list['created_by'])
                                            <a href="{{ url('/teacher/task/edit/'.$list['task_id']) }}" title="Edit" class="flex items-center justify-center w-[30px] h-[30px] rounded-lg opacity-0 group-hover:opacity-100 transition-opacity hover:bg-gray-100">
                                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;stroke:#9ca3af;stroke-width:2;stroke-linecap:round;stroke-linejoin:round">
                                                    <path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                                                </svg>
                                            </a>

                                            <a href="#" wire:click.prevent="deleteTask({{ $list['task_id'] }})" wire:confirm="Do you want to delete this task?" title="Delete" class="flex items-center justify-center w-[30px] h-[30px] rounded-lg opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-100">
                                                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;stroke:#6b7280;stroke-width:2;stroke-linecap:round;stroke-linejoin:round">
                                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-5 text-sm text-gray-300 text-center">No tasks found</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white border border-gray-200 rounded-xl py-14 px-8 text-center mt-5">
            <div class="w-14 h-14 mx-auto mb-4">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:56px;height:56px">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="9" y="3" width="6" height="4" rx="1" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <p class="text-[15px] font-semibold text-gray-700 mb-1">No tasks yet</p>
            <p class="text-sm text-gray-400 m-0">Create your first task to get started</p>
        </div>
    @endif
</div>
