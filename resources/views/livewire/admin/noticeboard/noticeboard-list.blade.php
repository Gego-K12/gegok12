<div class="relative">
    <div class="flex flex-wrap lg:flex-row justify-between items-center">
        <div>
            <h1 class="admin-h1 my-3">Notice Board</h1>
        </div>
        <div class="relative flex items-center w-full lg:w-1/2 md:w-1/4 justify-end">
            <div class="flex items-center w-full justify-end flex-wrap">
                <select wire:model.live="standardLinkId" class="tw-form-control mx-2">
                    <option value="">Select Class</option>
                    @foreach ($classOptions as $standard)
                        <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                    @endforeach
                </select>
                <div class="flex items-center mx-2">
                    <div class="search relative mx-2">
                        <input type="text" wire:model.live.debounce.300ms="search" class="border px-10 py-1 text-sm border-gray-400 rounded bg-white shadow" placeholder="Search">
                    </div>
                    <div class="date-select date-select_none dashboard-reset mx-1 lg:mx-0 md:mx-0">
                        <button type="button" wire:click="resetFilters" class="text-sm border bg-gray-100 text-grey-darkest py-1 px-4">Reset</button>
                    </div>
                </div>
                <div class="flex items-center mx-3">
                    <div class="w-8">
                        <input type="checkbox" wire:model.live="showExpired" id="showExpired" class="tw-form-control w-full">
                    </div>
                    <div>
                        <label for="showExpired" class="tw-form-label whitespace-no-wrap">Show Expired</label>
                    </div>
                </div>
                <div class="flex items-center">
                    <a href="{{ url('/admin/notice/add') }}" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center">
                        <span class="mx-1 text-sm font-semibold">Add</span>
                        <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 409.6 409.6" xml:space="preserve" class="w-3 h-3 fill-current text-white"><g><g><path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path></g></g></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap custom-table my-3 overflow-auto">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Type</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Class</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Title</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker" width="40%">Descripiton</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Publish Date</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Expire Date</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Attachment</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Actions</th>
                </tr>
            </thead>
            @if ($notices->isNotEmpty())
                <tbody>
                    @foreach ($notices as $notice)
                        <tr class="border-b" wire:key="notice-{{ $notice['id'] }}">
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $notice['type'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $notice['class_name'] }}</p></td>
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
                            <td class="py-3 px-2">
                                <div class="flex items-center">
                                    <a href="{{ url('/admin/notice/edit/'.$notice['id']) }}" title="Edit" class="mx-1"><i class="fa-solid fa-pen"></i></a>
                                    <a href="#" wire:click.prevent="delete({{ $notice['id'] }})" wire:confirm="Do you want to delete this Notice ?" title="Delete" class="mx-1"><i class="fa-solid fa-trash"></i></a>
                                </div>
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
    <div class="px-3">{{ $notices->links() }}</div>
</div>
