<div class="relative">
    <div class="flex flex-wrap lg:flex-row items-center mb-5 justify-between">
        <div class="relative flex items-center w-8/12 lg:w-3/4 md:w-1/4 justify-end ml-auto">
            <div class="search relative mx-2">
                <input type="text" wire:model.live.debounce.300ms="search" class="border px-10 py-1 text-sm border-gray-400 rounded bg-white shadow" placeholder="Search">
            </div>
            <button type="button" wire:click="resetSearch" class="text-sm border bg-gray-100 text-grey-darkest py-1 px-4 mx-1">Reset</button>
        </div>
    </div>

    @if ($homework)
        <ul class="flex flex-col lg:flex-row md:flex-row list-reset leading-loose my-2 text-sm">
            <li class="flex lg:px-4 md:px-2 py-1">
                <div class="flex items-center"><span class="text-gray-700 font-medium mx-2">Description : </span></div>
                <div><p>{!! \Purify::clean($homework->description) !!}</p></div>
            </li>
        </ul>
        <ul class="flex flex-col lg:flex-row md:flex-row list-reset leading-loose my-2 text-sm">
            <li class="flex lg:px-4 md:px-2 py-1">
                <div class="flex items-center"><span class="text-gray-700 font-medium mx-2">Class : </span></div>
                <div><p>{{ optional($homework->standardLink)->StandardSection }}</p></div>
            </li>
            <li class="flex lg:px-4 md:px-2 py-1">
                <div class="flex items-center"><span class="text-gray-700 font-medium mx-2">Date : </span></div>
                <div><p>{{ $homework->date ? $homework->date->format('d-m-Y') : '--' }}</p></div>
            </li>
            <li class="flex lg:px-4 md:px-2 py-1">
                <div class="flex items-center"><span class="text-gray-700 font-medium mx-2">Attachment : </span></div>
                <div>
                    @if ($homework->attachment)
                        <a href="{{ $homework->AttachmentPath }}" target="_blank" title="Attachment"><i class="fa-solid fa-paperclip"></i></a>
                    @else
                        <p class="font-semibold text-xs">--</p>
                    @endif
                </div>
            </li>
            <li class="flex lg:px-4 md:px-2 py-1">
                <div class="flex items-center"><span class="text-gray-700 font-medium mx-2">Pending Count : </span></div>
                <div><p>{{ $homework->PendingCount }}</p></div>
            </li>
            <li class="flex lg:px-4 md:px-2 py-1">
                <div class="flex items-center"><span class="text-gray-700 font-medium mx-2">Viewers : </span></div>
                <div><a href="{{ url('/admin/homework/viewers/'.$homework->id) }}"><p>{{ $homework->viewers()->count() }}</p></a></div>
            </li>
        </ul>
    @endif

    <div class="flex flex-wrap custom-table my-3 overflow-x-auto">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">User Name</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Homework File</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Status</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Submitted On</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Checked By</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Checked On</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker" width="5%">Comments</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker" width="5%">Student Reply</th>
                </tr>
            </thead>
            @if ($submissions->isNotEmpty())
                <tbody>
                    @foreach ($submissions as $submission)
                        <tr class="border-b" wire:key="submission-{{ $submission['id'] }}">
                            <td class="py-3 px-2">
                                <p class="font-semibold text-xs">
                                    <a href="{{ url('/admin/student/show/'.$submission['user_name']) }}" target="_blank">{{ $submission['user_fullname'] }}</a>
                                </p>
                            </td>
                            <td class="py-3 px-2">
                                <a href="#" class="font-semibold text-xs" wire:click.prevent="viewFiles({{ $submission['id'] }})">View Files</a>
                            </td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $submission['status'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $submission['submitted_on'] }}</p></td>
                            <td class="py-3 px-2">
                                @if ($submission['status'] !== 'Unchecked')
                                    <p class="font-semibold text-xs"><a href="{{ url('/admin/teacher/show/'.$submission['checked_by_name']) }}">{{ $submission['checked_by'] }}</a></p>
                                @else
                                    <p class="font-semibold text-xs">--</p>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                <p class="font-semibold text-xs">{{ $submission['status'] !== 'Unchecked' ? $submission['checked_on'] : '--' }}</p>
                            </td>
                            <td class="py-3 px-2">
                                <div class="flex items-center">
                                    @if ($submission['status'] === 'Unchecked')
                                        <a href="#" wire:click.prevent="openComments({{ $submission['id'] }})" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @endif
                                    @if ($submission['status'] === 'Checked')
                                        <p>{{ $submission['comments'] }}</p>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-2">
                                <p class="font-semibold text-xs">{{ $submission['reply_comment'] ?: '--' }}</p>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @else
                <tbody>
                    <tr class="border-b">
                        <td colspan="8">
                            <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                        </td>
                    </tr>
                </tbody>
            @endif
        </table>
    </div>
    <div class="px-3">{{ $submissions->links() }}</div>

    @if ($viewFilesFor)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>View Homework Files</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeViewFiles">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="flex flex-wrap w-full">
                            @forelse ($viewFiles as $file)
                                <div class="m-1"><img src="{{ $file['path'] }}" class="w-20 h-20 object-cover"></div>
                            @empty
                                <p class="font-semibold text-sm">No Files Found</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($editCommentsFor)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Edit Student Homework</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeComments">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="flex flex-col lg:flex-row">
                            <div class="w-full lg:w-1/4">
                                <label for="comments" class="tw-form-label">Comments</label>
                            </div>
                            <div class="w-full lg:w-3/4">
                                <textarea wire:model="comments" class="tw-form-control w-full" id="comments" placeholder="Comments" rows="3"></textarea>
                                @error('comments') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="saveComments" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
