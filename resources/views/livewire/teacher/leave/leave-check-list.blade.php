<div class="relative">
    <div class="flex flex-wrap lg:flex-row justify-between items-center">
        <div class="">
            <h1 class="admin-h1 my-3">Pending Leave Applications</h1>
        </div>
        <div class="relative flex items-center w-8/12 lg:w-1/4 md:w-1/4 justify-end">
            <div class="flex items-center w-full justify-end">
                <div class="flex items-center mx-2">
                    <div class="mb-1 w-8">
                        <input type="checkbox" wire:model.live="showOther" id="showOther" class="tw-form-control w-full">
                    </div>
                    <div class="mb-2">
                        <label for="showOther" class="tw-form-label whitespace-nowrap">Show Approved or Rejected</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="">
        @if ($leaves->isNotEmpty())
            <div class="flex flex-wrap -mx-2 my-3">
                @foreach ($leaves as $leave)
                    <div class="w-full md:w-1/2 lg:w-1/3 px-2 my-2" wire:key="leave-{{ $leave['id'] }}">
                        <div class="bg-white shadow rounded-lg border border-grey-light p-4 h-full flex flex-col">
                            <div class="flex items-start justify-between mb-2">
                                <div>
                                    <p class="font-semibold text-sm text-gray-800">{{ $leave['from_date'] }} <span class="text-gray-400 mx-1">&rarr;</span> {{ $leave['to_date'] }}</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ $leave['teacher_name'] }}</p>
                                </div>
                                <span class="text-xs font-semibold px-2 py-1 rounded-full whitespace-nowrap {{ $leave['status_class'] }}">{{ $leave['status'] }}</span>
                            </div>

                            <div class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs mb-2">
                                <div>
                                    <p class="uppercase text-gray-400" style="font-size:10px;">Leave Type</p>
                                    <p class="font-semibold">{{ $leave['leave_type'] }}</p>
                                </div>
                                <div>
                                    <p class="uppercase text-gray-400" style="font-size:10px;">Session</p>
                                    <p class="font-semibold">{{ $leave['session'] ?: '--' }}</p>
                                </div>
                                <div>
                                    <p class="uppercase text-gray-400" style="font-size:10px;">Days</p>
                                    <p class="font-semibold">{{ $leave['leave_days'] ?? '--' }}</p>
                                </div>
                                <div>
                                    <p class="uppercase text-gray-400" style="font-size:10px;">Reason</p>
                                    <p class="font-semibold">{{ $leave['reason'] }}</p>
                                </div>
                                @if ($leave['remarks'] !== null)
                                    <div class="col-span-2">
                                        <p class="uppercase text-gray-400" style="font-size:10px;">Remarks</p>
                                        <p class="font-semibold">{{ $leave['remarks'] }}</p>
                                    </div>
                                @endif
                                @if ($leave['comments'] !== null)
                                    <div class="col-span-2">
                                        <p class="uppercase text-gray-400" style="font-size:10px;">Comments</p>
                                        <p class="font-semibold">{{ $leave['comments'] }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-auto pt-2 border-t flex items-center justify-between">
                                <p class="text-xs text-gray-400">Applied {{ $leave['applied_at'] ?? '--' }}</p>
                                @if ($leave['status'] !== 'Pending')
                                    <div class="flex items-center">
                                        <a href="{{ url('/teacher/leave/show/'.$leave['id']) }}" title="View">
                                            <svg class="w-4 h-4 fill-current text-black-500 mx-1" height="512pt" viewBox="-27 0 512 512" width="512pt" xmlns="http://www.w3.org/2000/svg"><path d="m188 492c0 11.046875-8.953125 20-20 20h-88c-44.113281 0-80-35.886719-80-80v-352c0-44.113281 35.886719-80 80-80h245.890625c44.109375 0 80 35.886719 80 80v191c0 11.046875-8.957031 20-20 20-11.046875 0-20-8.953125-20-20v-191c0-22.054688-17.945313-40-40-40h-245.890625c-22.054688 0-40 17.945312-40 40v352c0 22.054688 17.945312 40 40 40h88c11.046875 0 20 8.953125 20 20zm117.890625-372h-206c-11.046875 0-20 8.953125-20 20s8.953125 20 20 20h206c11.042969 0 20-8.953125 20-20s-8.957031-20-20-20zm20 100c0-11.046875-8.957031-20-20-20h-206c-11.046875 0-20 8.953125-20 20s8.953125 20 20 20h206c11.042969 0 20-8.953125 20-20zm-226 60c-11.046875 0-20 8.953125-20 20s8.953125 20 20 20h105.109375c11.046875 0 20-8.953125 20-20s-8.953125-20-20-20zm355.472656 146.496094c-.703125 1.003906-3.113281 4.414062-4.609375 6.300781-6.699218 8.425781-22.378906 28.148437-44.195312 45.558594-27.972656 22.324219-56.757813 33.644531-85.558594 33.644531s-57.585938-11.320312-85.558594-33.644531c-21.816406-17.410157-37.496094-37.136719-44.191406-45.558594-1.5-1.886719-3.910156-5.300781-4.613281-6.300781-4.847657-6.898438-4.847657-16.097656 0-22.996094.703125-1 3.113281-4.414062 4.613281-6.300781 6.695312-8.421875 22.375-28.144531 44.191406-45.554688 27.972656-22.324219 56.757813-33.644531 85.558594-33.644531s57.585938 11.320312 85.558594 33.644531c21.816406 17.410157 37.496094 37.136719 44.191406 45.558594 1.5 1.886719 3.910156 5.300781 4.613281 6.300781 4.847657 6.898438 4.847657 16.09375 0 22.992188zm-41.71875-11.496094c-31.800781-37.832031-62.9375-57-92.644531-57-29.703125 0-60.84375 19.164062-92.644531 57 31.800781 37.832031 62.9375 57 92.644531 57s60.84375-19.164062 92.644531-57zm-91.644531-38c-20.988281 0-38 17.011719-38 38s17.011719 38 38 38 38-17.011719 38-38-17.011719-38-38-38zm0 0"/></svg>
                                        </a>
                                    </div>
                                @else
                                    <div class="flex items-center">
                                        <a href="{{ url('/teacher/leave/approve/'.$leave['id']) }}" class="capitalize text-white rounded px-1 py-1 font-medium activate" title="Approve">
                                            <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 512 512" xml:space="preserve" class="w-5 h-5 fill-current text-green-600 mx-auto"><g><g><path d="M383.841,171.838c-7.881-8.31-21.02-8.676-29.343-0.775L221.987,296.732l-63.204-64.893 c-8.005-8.213-21.13-8.393-29.35-0.387c-8.213,7.998-8.386,21.137-0.388,29.35l77.492,79.561 c4.061,4.172,9.458,6.275,14.869,6.275c5.134,0,10.268-1.896,14.288-5.694l147.373-139.762 C391.383,193.294,391.735,180.155,383.841,171.838z"></path></g></g><g><g><path d="M256,0C114.84,0,0,114.84,0,256s114.84,256,256,256s256-114.84,256-256S397.16,0,256,0z M256,470.487c-118.265,0-214.487-96.214-214.487-214.487c0-118.265,96.221-214.487,214.487-214.487c118.272,0,214.487,96.221,214.487,214.487C470.487,374.272,374.272,470.487,256,470.487z"></path></g></g></svg>
                                        </a>
                                        <a href="{{ url('/teacher/leave/reject/'.$leave['id']) }}" class="capitalize text-white rounded px-1 py-1 font-medium activate" title="Reject">
                                            <svg viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mx-auto text-red-600 fill-current"><path d="m256 512c-141.160156 0-256-114.839844-256-256s114.839844-256 256-256 256 114.839844 256 256-114.839844 256-256 256zm0-475.429688c-120.992188 0-219.429688 98.4375-219.429688 219.429688s98.4375 219.429688 219.429688 219.429688 219.429688-98.4375 219.429688-219.429688-98.4375-219.429688-219.429688-219.429688zm0 0"></path><path d="m347.429688 365.714844c-4.679688 0-9.359376-1.785156-12.929688-5.359375l-182.855469-182.855469c-7.144531-7.144531-7.144531-18.714844 0-25.855469 7.140625-7.140625 18.714844-7.144531 25.855469 0l182.855469 182.855469c7.144531 7.144531 7.144531 18.714844 0 25.855469-3.570313 3.574219-8.246094 5.359375-12.925781 5.359375zm0 0"></path><path d="m164.570312 365.714844c-4.679687 0-9.355468-1.785156-12.925781-5.359375-7.144531-7.140625-7.144531-18.714844 0-25.855469l182.855469-182.855469c7.144531-7.144531 18.714844-7.144531 25.855469 0 7.140625 7.140625 7.144531 18.714844 0 25.855469l-182.855469 182.855469c-3.570312 3.574219-8.25 5.359375-12.929688 5.359375zm0 0"></path></svg>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white shadow rounded-lg p-4 w-full text-center">
                <p class="font-semibold text-sm">No Records Found</p>
            </div>
        @endif
        <div class="px-3">{{ $leaves->links() }}</div>
    </div>
</div>
