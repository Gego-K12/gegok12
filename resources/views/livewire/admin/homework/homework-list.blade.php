<div>
    <div class="flex flex-row justify-between flex-wrap">
        <div class="w-full lg:w-auto">
            <h1 class="admin-h1 my-3">Home Work</h1>
        </div>
        <div class="flex items-center flex-wrap py-3">
            <select wire:model.live="standardLinkId" class="tw-form-control mx-2">
                <option value="">All Classes</option>
                @foreach ($classOptions as $standard)
                <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                @endforeach
            </select>
            <div class="search relative mx-2">
                <input type="text" wire:model.live.debounce.300ms="search" class="border px-10 py-1 text-sm border-gray-400 rounded bg-white shadow" placeholder="Search">
            </div>
            <button type="button" wire:click="$set('search', ''); $set('standardLinkId', '')" class="text-sm border bg-gray-100 text-grey-darkest py-1 px-4 mx-1">Reset</button>
        </div>
        <div class="relative flex items-center justify-end">
            <a href="{{ url('/admin/homework/add') }}" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center">
                <span class="mx-1 text-sm font-semibold">Add</span>
                <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 409.6 409.6" xml:space="preserve" class="w-3 h-3 fill-current text-white">
                    <g>
                        <g>
                            <path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path>
                        </g>
                    </g>
                </svg>
            </a>
        </div>
    </div>

    <ul class="list-reset flex text-sm profile-tab flex-wrap">
        <li class="px-2 mx-1 py-2 {{ $status === 'draft' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('draft')">Draft</a>
        </li>
        <li class="px-2 mx-1 py-2 {{ $status === 'publish' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('publish')">Publish</a>
        </li>
    </ul>

    <div class="flex flex-wrap custom-table my-3 overflow-auto">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Class</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker" width="25%">Descripiton</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Assigned Date</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Submission Date</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Attachment</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Pending Count</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Status</th>
                    @if ($role === 'admin')
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Comments</th>
                    @endif
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Actions</th>
                </tr>
            </thead>
            @if ($homeworks->isNotEmpty())
            <tbody>
                @foreach ($homeworks as $homework)
                <tr class="border-b" wire:key="homework-{{ $homework['id'] }}">
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['class_name'] }}</p>
                    </td>
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['subject_name'] }}</p>
                    </td>
                    <td class="py-3 px-2">
                        <div class="font-semibold text-xs">{!! $homework['description'] !!}</div>
                    </td>
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['date'] }}</p>
                    </td>
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['submission_date'] }}</p>
                    </td>
                    <td class="py-3 px-2">
                        @if ($homework['attachment'])
                        <a href="{{ $homework['attachment'] }}" target="_blank" title="Attachment"><i class="fa-solid fa-paperclip"></i></a>
                        @else
                        <p class="font-semibold text-xs">--</p>
                        @endif
                    </td>
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['pending_count'] }}</p>
                    </td>
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['status_display'] }}</p>
                    </td>
                    @if ($role === 'admin')
                    <td class="py-3 px-2">
                        <p class="font-semibold text-xs">{{ $homework['comments'] }}</p>
                    </td>
                    @endif
                    <td class="py-3 px-2">
                        <div class="flex items-center">
                            @if ($role === 'admin' && $homework['finished_count'] == 0)
                            <a href="{{ url('/admin/homework/edit/'.$homework['id']) }}" title="Edit" class="mx-1"><i class="fa-solid fa-pen"></i></a>
                            @endif
                            @if ($homework['status'] === 'publish')
                            <a href="{{ url('/admin/homework/show/'.$homework['id']) }}" title="View" class="mx-1"><i class="fa-solid fa-eye"></i></a>
                            @endif
                            @if (in_array($role, ['admin', 'principal']) && $homework['approve_status'] === 'pending' && $homework['status'] === 'publish')
                            <a href="#" wire:click.prevent="openApprovalModal({{ $homework['id'] }}, 'approve')" title="Approve" class="mx-1"><i class="fa-solid fa-check text-green-600"></i></a>
                            <a href="#" wire:click.prevent="openApprovalModal({{ $homework['id'] }}, 'reject')" title="Reject" class="mx-1"><i class="fa-solid fa-xmark text-red-600"></i></a>
                            @endif
                            @if ($homework['status'] === 'draft')
                            <a href="#" wire:click.prevent="delete({{ $homework['id'] }})" wire:confirm="Do you want to delete this Home work ?" title="Delete" class="mx-1"><i class="fa-solid fa-trash"></i></a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
            @else
            <tbody>
                <tr class="border-b">
                    <td colspan="10">
                        <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                    </td>
                </tr>
            </tbody>
            @endif
        </table>
    </div>
    <div class="px-3">{{ $homeworks->links() }}</div>

    @if ($approvalTargetId)
    <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
        <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
            <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                <div class="modal-header flex justify-between items-center">
                    <h2>{{ $approvalAction === 'approve' ? 'Approve Homework' : 'Reject Homework' }}</h2>
                    <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeApprovalModal">&times;</button>
                </div>
                <div class="modal-body my-3">
                    <label class="tw-form-label">Comments</label>
                    <textarea rows="3" class="tw-form-control w-full my-1" wire:model="principalComments"></textarea>
                    @error('principalComments') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
                <div class="my-6">
                    <button type="button" wire:click="submitApproval" class="btn btn-primary submit-btn">Submit</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>