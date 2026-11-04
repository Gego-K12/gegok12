<div class="px-3 py-3">
    <ul class="list-reset flex text-xs mb-3 border-b border-gray-100">
        <li class="px-2 mx-1 py-2 {{ $subTab === 'monthly' ? 'active border-b-2 border-blue-500' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setSubTab('monthly')">Monthly Record</a>
        </li>
        <li class="px-2 mx-1 py-2 {{ $subTab === 'staff' ? 'active border-b-2 border-blue-500' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setSubTab('staff')">Staff Record</a>
        </li>
    </ul>

    @if ($subTab === 'monthly')
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto">
            <div class="flex flex-wrap custom-table">
                <table class="w-full overflow-x-auto">
                    <thead class="bg-grey-light">
                        <tr class="border-b">
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Month</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Days</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monthly as $month => $days)
                            <tr class="border-b">
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $month }}</p></td>
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $days }}</p></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2"><p class="font-semibold text-s" style="text-align: center">No Records Found</p></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white shadow px-4 py-3 my-3">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="tw-form-label text-xs">From Date</label>
                    <input type="date" wire:model.live="dateFrom" class="tw-form-control">
                </div>
                <div>
                    <label class="tw-form-label text-xs">To Date</label>
                    <input type="date" wire:model.live="dateTo" class="tw-form-control">
                </div>
                <div>
                    <label class="tw-form-label text-xs">Status</label>
                    <select wire:model.live="statusFilter" class="tw-form-control">
                        <option value="">All</option>
                        <option value="1">Present</option>
                        <option value="0">Absent</option>
                    </select>
                </div>
                <div>
                    <label class="tw-form-label text-xs">Session</label>
                    <select wire:model.live="sessionFilter" class="tw-form-control">
                        <option value="">All</option>
                        <option value="forenoon">Forenoon</option>
                        <option value="afternoon">Afternoon</option>
                    </select>
                </div>
                <div>
                    <button type="button" wire:click="resetFilters" class="text-sm border bg-gray-100 text-grey-darkest py-2 px-4">Reset</button>
                </div>
                <div>
                    <a href="{{ $this->exportUrl() }}" class="inline-block text-sm border bg-green-600 hover:bg-green-700 text-white py-2 px-4">Export</a>
                </div>
            </div>
        </div>
        <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto">
            <div class="flex flex-wrap custom-table">
                <table class="w-full overflow-x-auto">
                    <thead class="bg-grey-light">
                        <tr class="border-b">
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Date</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Session</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Status</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Reason For Absent</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Remarks</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Recorded By</th>
                            <th class="text-left text-sm px-2 py-2 text-grey-darker">Recorded On</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffRecords as $attendance)
                            <tr class="border-b">
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $attendance['date'] }}</p></td>
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $attendance['session'] }}</p></td>
                                <td class="py-3 px-2">
                                    @if($attendance['status'] === 'Present')
                                        <span class="text-xs font-semibold text-green-700 bg-green-100 rounded px-2 py-1">Present</span>
                                    @else
                                        <span class="text-xs font-semibold text-red-700 bg-red-100 rounded px-2 py-1">Absent</span>
                                    @endif
                                </td>
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $attendance['reason'] }}</p></td>
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $attendance['remarks'] }}</p></td>
                                <td class="py-3 px-2"><p class="font-semibold text-xs"><a href="{{ url('/admin/teacher/show/'.$attendance['recorded_by_name']) }}">{{ $attendance['recorded_by'] }}</a></p></td>
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $attendance['recorded_on'] }}</p></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"><p class="font-semibold text-s" style="text-align: center">No Records Found</p></td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $staffRecords->links() }}
            </div>
        </div>
    @endif
</div>
