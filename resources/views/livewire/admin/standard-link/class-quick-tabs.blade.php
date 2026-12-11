<div x-data x-init="window.bus.on('adminQuickTab', (tab) => $wire.setTab(tab))">
    {{-- The tab nav itself lives in the legacy <class-tab> Vue component (it owns the
         other 7 tabs), so the whole page keeps one unified nav bar. Its buttons relay
         clicks here over the `bus` event emitter listened to above. --}}

    {{-- Time Table --}}
    @if ($activeTab === 'timetable')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            @if ($timetable['rows']->isNotEmpty())
                <div class="flex flex-wrap custom-table mx-3 my-3">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Day</th>
                                @for ($i = 0; $i < $timetable['periodCount']; $i++)
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">{{ $i + 1 }}</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($timetable['rows'] as $row)
                                <tr>
                                    <td class="py-3 px-2" style="border-style: none;">
                                        <p class="font-semibold text-xs">{{ $row->day }}</p>
                                    </td>
                                    @foreach (($row->schedule ?? []) as $period)
                                        <td class="py-3 px-2" style="border-style: none;">
                                            <p class="font-semibold text-xs">{{ $period['subject_id'] ?? '' }}</p>
                                            @if (! empty($period['teacher_name']))
                                                <p class="text-xs text-grey-darker">{{ $period['teacher_name'] }}</p>
                                            @endif
                                            <p class="font-semibold text-xs">({{ $period['start_time'] ?? '' }} - {{ $period['end_time'] ?? '' }})</p>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="my-5 items-center">
                    <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                </div>
            @endif
        </div>
    @endif

    {{-- Teachers --}}
    @if ($activeTab === 'teachers')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <div class="flex flex-wrap custom-table mx-3 my-3">
                <table class="w-full">
                    <thead class="bg-grey-light">
                        <tr class="border-b">
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Teacher</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                        </tr>
                    </thead>
                    @if ($teachers->isNotEmpty())
                        <tbody>
                            @foreach ($teachers as $teacher)
                                <tr class="border-b">
                                    <td class="py-3 px-2">
                                        <div class="flex items-center">
                                            <img src="{{ $teacher['teacher_avatar'] }}" class="w-10 h-10">
                                            <p class="font-semibold text-xs mx-2">
                                                <a href="{{ url('/admin/teacher/show/'.$teacher['teacher_name']) }}">{{ $teacher['teacher_fullname'] }}</a>
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3 px-2">
                                        <p class="font-semibold text-xs">{{ $teacher['subject_name'] }}</p>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <tbody>
                            <tr class="border-b">
                                <td colspan="2">
                                    <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                                </td>
                            </tr>
                        </tbody>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- List Of Students --}}
    @if ($activeTab === 'students')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-1">
            <div class="flex flex-wrap">
                @forelse ($students as $student)
                    <div class="w-full lg:w-1/4 md:w-1/2 my-2 px-2 relative">
                        <div class="flex p-2 member-list active">
                            <img src="{{ $student['avatar'] }}" class="w-16 h-16">
                            <div class="px-2">
                                <h2 class="font-bold text-base text-gray-700">
                                    <a href="{{ url('/admin/student/show/'.$student['name']) }}">{{ $student['fullname'] }}</a>
                                </h2>
                                <p>{{ $student['class'] }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="my-5 items-center w-full">
                        <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Events --}}
    @if ($activeTab === 'events')
        <div class="px-3 overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto">
            @if ($events->isNotEmpty())
                <div class="my-5">
                    @foreach ($events as $event)
                        <div class="flex mx-2 my-3 items-start">
                            <div class="w-full mx-4 border rounded px-2 py-2">
                                <div class="flex flex-col lg:flex-row md:flex-row justify-between lg:items-center">
                                    <div class="flex w-full lg:w-1/3">
                                        <div>
                                            <img src="{{ $event['image'] }}" class="w-10 h-10">
                                        </div>
                                        <div class="flex items-center cursor-pointer">
                                            <h4 class="font-semibold text-sm text-gray-700 mx-4">
                                                <a href="{{ url('/admin/events/show/details/'.$event['id']) }}">{{ $event['title'] }}</a>
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="w-full lg:w-1/3 flex lg:items-center">
                                        <h4 class="font-semibold text-sm text-gray-700 lg:mx-4 my-1 lg:my-0">
                                            <span class="mx-1">By : {{ $event['organised_by'] }}</span>
                                        </h4>
                                    </div>
                                    <div class="w-full lg:w-2/3 flex justify-end">
                                        <p class="text-xs text-gray-600 flex items-center">
                                            <span class="mx-1">{{ $event['start_date'] }} - {{ $event['end_date'] }}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="my-5 items-center">
                    <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                </div>
            @endif
        </div>
    @endif

    {{-- Attendance --}}
    @if ($activeTab === 'attendance')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <div class="flex px-3 mb-3">
                <button type="button" wire:click="setAttendanceView('monthly')" class="px-3 py-1 mr-2 text-sm rounded {{ $attendanceView === 'monthly' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700' }}">Monthly Record</button>
                <button type="button" wire:click="setAttendanceView('student')" class="px-3 py-1 text-sm rounded {{ $attendanceView === 'student' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700' }}">Student Record</button>
            </div>

            @if ($attendanceView === 'monthly')
                <div class="flex justify-end w-full px-3">
                    <select wire:model.live="selectedMonth" class="tw-form-control w-full lg:w-auto">
                        @foreach ($monthOptions as $month)
                            <option value="{{ $month['id'] }}">{{ $month['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div wire:ignore
                     x-data
                     x-init="renderClassAttendanceChart('class-attendance-chart-{{ $standardLinkId }}', @js($chartData))"
                     @attendance-chart-updated.window="renderClassAttendanceChart('class-attendance-chart-{{ $standardLinkId }}', $event.detail.chart)"
                     class="px-3 my-3">
                    <div id="class-attendance-chart-{{ $standardLinkId }}" style="min-height: 300px;"></div>
                </div>

                <div class="custom-table mx-3 my-3">
                    <table class="w-full">
                        <thead class="bg-grey-light">
                            <tr class="border-b">
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Date</th>
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Session</th>
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">No. of Absentees</th>
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Recorded By</th>
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Recorded On</th>
                            </tr>
                        </thead>
                        @if ($monthlyAttendance->isNotEmpty())
                            <tbody>
                                @foreach ($monthlyAttendance as $row)
                                    <tr class="border-b">
                                        <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $row['date'] }}</p></td>
                                        <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $row['session'] }}</p></td>
                                        <td class="py-3 px-2 cursor-pointer" wire:click="showAbsentees('{{ $row['id_date'] }}')">
                                            <p class="font-semibold text-xs">{{ $row['count'] }}</p>
                                        </td>
                                        <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $row['recorded_by'] }}</p></td>
                                        <td class="py-3 px-2"><p class="font-semibold text-xs py-2">{{ $row['created_at'] }}</p></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @else
                            <tbody>
                                <tr class="border-b">
                                    <td colspan="5">
                                        <p class="font-semibold text-sm" style="text-align: center">No Records Found</p>
                                    </td>
                                </tr>
                            </tbody>
                        @endif
                    </table>
                </div>

                @if ($absenteesFor && $absentees)
                    <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
                        <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                            <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                                <div class="modal-header flex justify-between items-center">
                                    <h2>Absent Students</h2>
                                    <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeAbsentees">&times;</button>
                                </div>
                                <div class="modal-body">
                                    <table class="w-full">
                                        <thead class="bg-grey-light">
                                            <tr class="border-b">
                                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Student Name</th>
                                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Reason</th>
                                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Remark</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($absentees['students'] as $student)
                                                <tr class="border-b">
                                                    <td class="py-3 px-2">
                                                        <p class="font-semibold text-xs">
                                                            <a href="{{ url('/admin/student/show/'.$student['user_name']) }}">{{ $student['user_fullname'] }}</a>
                                                        </p>
                                                    </td>
                                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $student['reason'] }}</p></td>
                                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $student['remarks'] ?? '--' }}</p></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @else
                <div class="custom-table mx-5 py-5">
                    <table class="w-full">
                        <thead class="bg-grey-light">
                            <tr class="border-b">
                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Student</th>
                                <th class="text-left text-sm px-2 py-2 text-grey-darker" colspan="{{ count($studentAttendance['months']) }}" style="text-align: center;">Months</th>
                            </tr>
                        </thead>
                        @if (count($studentAttendance['students']) > 0)
                            <tbody>
                                @foreach ($studentAttendance['students'] as $username => $student)
                                    <tr class="border-b">
                                        <td class="py-3 px-2">
                                            <p class="font-semibold text-xs">
                                                <a href="{{ url('/admin/student/show/'.$username) }}">{{ $student['fullname'] }}</a>
                                            </p>
                                        </td>
                                        @foreach ($studentAttendance['months'] as $month)
                                            <td class="py-3 px-2">
                                                <p class="font-semibold text-xs">{{ $month }} : {{ $student['months'][$month] ?? 0 }} days</p>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        @else
                            <tbody>
                                <tr class="border-b">
                                    <td colspan="2">
                                        <p class="font-semibold text-sm" style="text-align: center">No Records Found</p>
                                    </td>
                                </tr>
                            </tbody>
                        @endif
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Notice Board --}}
    @if ($activeTab === 'notice')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto">
            <div class="flex flex-wrap custom-table my-3 overflow-auto mx-3">
                <table class="w-full">
                    <thead class="bg-grey-light">
                        <tr class="border-b">
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Title</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker" width="40%">Descripiton</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Publish Date</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Expire Date</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Attachment</th>
                        </tr>
                    </thead>
                    @if ($notices->isNotEmpty())
                        <tbody>
                            @foreach ($notices as $notice)
                                <tr class="border-b">
                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $notice['title'] }}</p></td>
                                    <td class="py-3 px-2"><div class="font-semibold text-xs">{{ \Illuminate\Support\Str::limit(strip_tags($notice['description'] ?? ''), 140) }}</div></td>
                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $notice['publish_date'] }}</p></td>
                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $notice['expire_date'] }}</p></td>
                                    <td class="py-3 px-2">
                                        @if ($notice['attachment_file'])
                                            <a href="{{ $notice['attachment_file'] }}" target="_blank" title="Attachment"><i class="fa-solid fa-paperclip"></i></a>
                                        @else
                                            <p class="font-semibold text-xs">--</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <tbody>
                            <tr class="border-b">
                                <td colspan="5">
                                    <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                                </td>
                            </tr>
                        </tbody>
                    @endif
                </table>
            </div>
            <div class="px-3">{{ $notices->links() }}</div>
        </div>
    @endif

    {{-- Homeworks --}}
    @if ($activeTab === 'homework')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto">
            <div class="flex flex-wrap custom-table my-3 overflow-auto mx-3">
                <table class="w-full">
                    <thead class="bg-grey-light">
                        <tr class="border-b">
                            <th class="text-left text-sm px-2 py-2 text-grey-darker" width="40%">Descripiton</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Assigned Date</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Sumbission Date</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Attachment</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Pending Count</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Actions</th>
                        </tr>
                    </thead>
                    @if ($homeworks->isNotEmpty())
                        <tbody>
                            @foreach ($homeworks as $homework)
                                <tr class="border-b">
                                    <td class="py-3 px-2"><div class="font-semibold text-xs">{{ \Illuminate\Support\Str::limit(strip_tags($homework['description'] ?? ''), 140) }}</div></td>
                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $homework['date'] }}</p></td>
                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $homework['submission_date'] }}</p></td>
                                    <td class="py-3 px-2">
                                        @if ($homework['attachment'])
                                            <a href="{{ $homework['attachment'] }}" target="_blank" title="Attachment"><i class="fa-solid fa-paperclip"></i></a>
                                        @else
                                            <p class="font-semibold text-xs">--</p>
                                        @endif
                                    </td>
                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $homework['pending_count'] }}</p></td>
                                    <td class="py-3 px-2">
                                        <a href="{{ url('/admin/homework/show/'.$homework['id']) }}" title="View"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @else
                        <tbody>
                            <tr class="border-b">
                                <td colspan="6">
                                    <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                                </td>
                            </tr>
                        </tbody>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- Upcoming Exams / Past Exams --}}
    @if ($activeTab === 'upcomingExams' || $activeTab === 'pastExams')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            @if ($exams->isNotEmpty())
                <div class="my-5">
                    @foreach ($exams as $examId => $examRows)
                        <div class="flex mx-2 my-3 items-center" x-data="{ open: false }">
                            <div class="w-full lg:w-4/5 mx-4 border rounded px-2 py-2">
                                <div class="flex justify-between items-center cursor-pointer" @click="open = !open">
                                    <h4 class="font-semibold text-sm text-gray-700 mx-4">{{ $examRows->first()['exam_name'] }}</h4>
                                    <p class="text-xs text-gray-600">Starts {{ $examRows->first()['start_time'] }}</p>
                                </div>
                                <div class="flex flex-wrap custom-table mx-3 my-3" x-show="open" x-cloak>
                                    <table class="w-full">
                                        <thead class="bg-grey-light">
                                            <tr class="border-b">
                                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                                                <th class="text-left text-sm px-2 py-2 text-grey-darker">Start Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($examRows as $exam)
                                                <tr class="border-b">
                                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $exam['subject_name'] }}</p></td>
                                                    <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $exam['start_time'] }}</p></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="my-5 items-center">
                    <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                </div>
            @endif
        </div>
    @endif

    {{-- Notes --}}
    @if ($activeTab === 'notes')
        <div class="px-3 overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <label class="font-semibold text-lg text-gray-800 capitalize">Notes</label>
            <div class="flex flex-col lg:flex-row md:flex-row py-4">
                <div class="w-full lg:w-1/2 md:w-1/2">
                    <div class="notes-content">
                        <ul>
                            @forelse ($tasks as $task)
                                <li class="task_item px-4 py-2 mb-2 bg-gray-200 border-b-1 flex" wire:key="note-{{ $task->id }}">
                                    <div class="flex w-full">
                                        <div class="flex-1 flex flex-col">
                                            <div class="task_item_title" style="cursor: pointer;" wire:click="editNote({{ $task->id }})">{{ $task->notes }}</div>
                                            <p class="date text-xs text-gray-500">{{ $task->created_at?->format('d M Y, H:i') }}</p>
                                        </div>
                                        <div class="delete" style="cursor: pointer;" wire:click="deleteNote({{ $task->id }})" wire:confirm="Are you sure to delete note?">&times;</div>
                                    </div>
                                </li>
                            @empty
                                <li class="emptyList text-sm text-gray-700">No notes added</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                <div class="w-full lg:w-1/2 md:w-1/2 lg:mx-4 md:mx-4 my-3 lg:my-0 md:my-0">
                    <div class="form-group">
                        <textarea rows="5" cols="50" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-0" wire:model="notes" placeholder="Add a note"></textarea>
                        @error('notes') <p class="text-red-500 text-xs my-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="saveNote" wire:loading.attr="disabled" wire:target="saveNote" class="btn btn-primary submit-btn">{{ $editingNoteId ? 'Update' : 'Submit' }}</button>
                        @if ($editingNoteId)
                            <button type="button" wire:click="cancelEditNote" class="mx-2 text-sm text-gray-600">Cancel</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Online Class --}}
    @if ($activeTab === 'onlineClass')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <div class="my-5">
                <div class="flex mx-2 items-center">
                    <div class="w-full rounded custom-table">
                        <table class="w-full">
                            <thead class="bg-grey-light">
                                <tr class="border-b">
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Title</th>
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Description</th>
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Staff</th>
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Scheduled at</th>
                                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Status</th>
                                </tr>
                            </thead>
                            @if ($conferences && $conferences->isNotEmpty())
                                <tbody>
                                    @foreach ($conferences as $conference)
                                        <tr class="border-b">
                                            <td class="py-3 px-2">
                                                <a href="{{ url('/admin/video-conference/show/'.$conference['id']) }}" target="_blank">
                                                    <p class="font-semibold text-xs">{{ $conference['title'] }}</p>
                                                </a>
                                            </td>
                                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $conference['description'] }}</p></td>
                                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $conference['created_by'] }}</p></td>
                                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $conference['subject'] }}</p></td>
                                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $conference['joining_date'] }} {{ $conference['start_time'] }}</p></td>
                                            <td class="py-3 px-2">
                                                @if ($conference['compose_status'] !== 'available')
                                                    <p class="font-semibold text-xs">{{ $conference['status'] }}</p>
                                                @else
                                                    <a href="{{ url('/admin/video-conference/recordings/'.$conference['id']) }}" target="_blank" title="play">Play</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @else
                                <tbody>
                                    <tr class="border-b">
                                        <td colspan="6">
                                            <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                                        </td>
                                    </tr>
                                </tbody>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
            @if ($conferences)
                <div class="px-3">{{ $conferences->links() }}</div>
            @endif
        </div>
    @endif
</div>
