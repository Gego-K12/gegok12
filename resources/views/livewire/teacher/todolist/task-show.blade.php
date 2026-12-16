@php
    $priorityClasses = match ($task->priority) {
        'high' => 'bg-red-100 text-red-800',
        'low' => 'bg-sky-100 text-sky-800',
        default => 'bg-gray-100 text-gray-700',
    };

    $taskStatusDone = in_array($task->task_status, [true, 1, '1'], true);
@endphp

<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 md:p-7">

    <div class="mb-6">
        <h4 class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-4">Task Details</h4>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Title</span>
                <p class="text-sm text-gray-900 m-0">{{ $task->title ?: '-' }}</p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Assignee Type</span>
                <p class="text-sm text-gray-900 m-0">{{ ucwords($task->type ?? '-') }}</p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Task Type</span>
                <p class="text-sm text-gray-900 m-0">{{ $task->task_type ? ucwords(str_replace('_', ' ', $task->task_type)) : '-' }}</p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Task Date</span>
                <p class="text-sm text-gray-900 m-0">{{ $task->task_date ? $task->task_date->format('d-m-Y H:i:s') : '-' }}</p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Reminder Date</span>
                <p class="text-sm text-gray-900 m-0">{{ $task->ReminderValue ? date('d-m-Y H:i:s', strtotime($task->ReminderValue)) : '-' }}</p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Priority</span>
                <p class="m-0">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $priorityClasses }}">{{ $task->priority ? ucfirst($task->priority) : '-' }}</span>
                </p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Status</span>
                <p class="m-0">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $taskStatusDone ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">{{ $taskStatusDone ? 'Completed' : 'Pending' }}</span>
                </p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Total Assignees</span>
                <p class="text-sm text-gray-900 m-0">{{ $totalCount }}</p>
            </div>

            <div class="border border-gray-200 rounded-lg px-3.5 py-3 bg-gray-50">
                <span class="block text-xs font-bold text-gray-500 mb-1.5">Completed</span>
                <p class="text-sm text-gray-900 m-0">{{ $completionCount }}</p>
            </div>
        </div>

        <div class="mt-3.5 border border-gray-200 rounded-lg px-3.5 py-3 bg-white">
            <span class="block text-xs font-bold text-gray-500 mb-1.5">Description</span>
            <div class="text-sm text-gray-900 leading-relaxed">{!! $task->to_do_list ? \Purify::clean($task->to_do_list) : '-' !!}</div>
        </div>
    </div>

    <div>
        <h4 class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-4">Assignee Details</h4>

        @if ($assignees->count() > 0)
            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="text-left font-bold text-gray-600 px-3 py-2.5">#</th>
                            <th class="text-left font-bold text-gray-600 px-3 py-2.5">Name</th>
                            <th class="text-left font-bold text-gray-600 px-3 py-2.5">User Name</th>
                            <th class="text-left font-bold text-gray-600 px-3 py-2.5">Assigned Type</th>
                            @if ($showClassColumn)
                                <th class="text-left font-bold text-gray-600 px-3 py-2.5">Class</th>
                            @endif
                            @if ($showClaimedColumn)
                                <th class="text-left font-bold text-gray-600 px-3 py-2.5">Claimed By</th>
                            @endif
                            <th class="text-left font-bold text-gray-600 px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignees as $index => $assignee)
                            @php
                                $statusClasses = match ($assignee['status']) {
                                    'completed' => 'bg-green-100 text-green-800',
                                    'claimed' => 'bg-blue-100 text-blue-800',
                                    default => 'bg-amber-100 text-amber-800',
                                };
                            @endphp
                            <tr class="border-b border-gray-100 last:border-b-0">
                                <td class="px-3 py-2.5 text-gray-700">{{ $index + 1 }}</td>
                                <td class="px-3 py-2.5 text-gray-900">{{ $assignee['name'] }}</td>
                                <td class="px-3 py-2.5 text-gray-700">{{ $assignee['username'] }}</td>
                                <td class="px-3 py-2.5 text-gray-700">{{ $assignee['assigned_type'] }}</td>
                                @if ($showClassColumn)
                                    <td class="px-3 py-2.5 text-gray-700">{{ $assignee['class'] ?? '-' }}</td>
                                @endif
                                @if ($showClaimedColumn)
                                    <td class="px-3 py-2.5 text-gray-700">{{ $assignee['claimed_by'] ?? '-' }}</td>
                                @endif
                                <td class="px-3 py-2.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusClasses }}">{{ $assignee['status'] ? ucfirst($assignee['status']) : 'Pending' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="border border-dashed border-gray-300 rounded-lg py-8 text-center text-sm text-gray-400 bg-gray-50">
                No assignee details found
            </div>
        @endif
    </div>
</div>
