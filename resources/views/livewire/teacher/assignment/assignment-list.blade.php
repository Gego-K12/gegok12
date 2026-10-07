<div>
    <div class="flex flex-row justify-between flex-wrap">
        <div class="w-full lg:w-auto">
            <h1 class="admin-h1 my-3">Assignment</h1>
        </div>
        <div class="flex items-center flex-wrap py-3">
            <select wire:model.live="standardLinkId" class="tw-form-control mx-2">
                <option value="">Select Class</option>
                @foreach ($classOptions as $standard)
                    <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                @endforeach
            </select>
            <div class="search relative mx-2">
                <input type="text" wire:model.live.debounce.300ms="search" class="border px-10 py-1 text-sm border-gray-400 rounded bg-white shadow" placeholder="Search">
                <span class="input-group-btn absolute left-0 px-3 py-2 top-0">
                    <svg class="w-4 h-4 fill-current text-gray-600" version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="30.239px" height="30.239px" viewBox="0 0 30.239 30.239" xml:space="preserve"><g><path d="M20.194,3.46c-4.613-4.613-12.121-4.613-16.734,0c-4.612,4.614-4.612,12.121,0,16.735 c4.108,4.107,10.506,4.547,15.116,1.34c0.097,0.459,0.319,0.897,0.676,1.254l6.718,6.718c0.979,0.977,2.561,0.977,3.535,0 c0.978-0.978,0.978-2.56,0-3.535l-6.718-6.72c-0.355-0.354-0.794-0.577-1.253-0.674C24.743,13.967,24.303,7.57,20.194,3.46z M18.073,18.074c-3.444,3.444-9.049,3.444-12.492,0c-3.442-3.444-3.442-9.048,0-12.492c3.443-3.443,9.048-3.443,12.492,0 C21.517,9.026,21.517,14.63,18.073,18.074z"/></g></svg>
                </span>
            </div>
            <button type="button" wire:click="$set('search', ''); $set('standardLinkId', '')" class="text-sm border bg-gray-100 text-grey-darkest py-1 px-4 mx-1">Reset</button>
        </div>
        @if (! $isPrincipal)
            <div class="relative flex items-center justify-end">
                <a href="{{ url('/teacher/assignment/add') }}" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center">
                    <span class="mx-1 text-sm font-semibold">Add</span>
                    <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 409.6 409.6" xml:space="preserve" class="w-3 h-3 fill-current text-white"><g><g><path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path></g></g></svg>
                </a>
            </div>
        @endif
    </div>

    <ul class="list-reset flex text-sm profile-tab flex-wrap">
        <li class="px-2 mx-1 py-2 {{ $status === 'pending' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('pending')">Draft</a>
        </li>
        <li class="px-2 mx-1 py-2 {{ $status === 'ongoing' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('ongoing')">Publish</a>
        </li>
    </ul>

    <div class="flex flex-wrap custom-table my-3 overflow-auto">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Class</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Title</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker" width="25%">Descripiton</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Assigned Date</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Submission Date</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Attachment</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Status</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Comments</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Actions</th>
                </tr>
            </thead>
            @if ($assignments->isNotEmpty())
                <tbody>
                    @foreach ($assignments as $assignment)
                        <tr class="border-b" wire:key="assignment-{{ $assignment['id'] }}">
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['class_name'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['subject_name'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['title'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['description'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['assigned_date'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['submission_date'] }}</p></td>
                            <td class="py-3 px-2">
                                @if ($assignment['attachment'])
                                    <a href="{{ $assignment['attachment'] }}" target="_blank" title="Attachment"><i class="fa-solid fa-paperclip"></i></a>
                                @else
                                    <p class="font-semibold text-xs">--</p>
                                @endif
                            </td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['status_display'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $assignment['comments'] }}</p></td>
                            <td class="py-3 px-2">
                                <div class="flex items-center">
                                    @if (! $isPrincipal && $assignment['status'] === 'pending')
                                        <a href="{{ url('/teacher/assignment/edit/'.$assignment['id']) }}" title="Edit" class="mx-1"><i class="fa-solid fa-pen"></i></a>
                                    @endif
                                    @if ($assignment['show'] && $assignment['status'] === 'ongoing')
                                        <a href="{{ url('/teacher/assignment/show/'.$assignment['id']) }}" title="Show" class="mx-1"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    @if (! $isPrincipal && $assignment['status'] === 'pending')
                                        <a href="#" wire:click.prevent="delete({{ $assignment['id'] }})" wire:confirm="Do you want to delete this assignment?" title="Delete" class="mx-1"><i class="fa-solid fa-trash"></i></a>
                                    @endif
                                    @if ($isPrincipal && $assignment['approve_status'] === 'pending' && $assignment['status'] === 'ongoing')
                                        <a href="#" wire:click.prevent="openApprovalModal({{ $assignment['id'] }}, 'approve')" title="Approve" class="mx-1"><i class="fa-solid fa-check text-green-600"></i></a>
                                        <a href="#" wire:click.prevent="openApprovalModal({{ $assignment['id'] }}, 'reject')" title="Reject" class="mx-1"><i class="fa-solid fa-xmark text-red-600"></i></a>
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
    <div class="px-3">{{ $assignments->links() }}</div>

    @if ($approvalTargetId)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>{{ $approvalAction === 'approve' ? 'Approve Assignment' : 'Reject Assignment' }}</h2>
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
