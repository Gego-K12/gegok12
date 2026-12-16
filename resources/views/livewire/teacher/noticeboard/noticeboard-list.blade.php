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
                        <span class="input-group-btn absolute left-0 px-3 py-2 top-0">
                            <svg class="w-4 h-4 fill-current text-gray-600" version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="30.239px" height="30.239px" viewBox="0 0 30.239 30.239" xml:space="preserve"><g><path d="M20.194,3.46c-4.613-4.613-12.121-4.613-16.734,0c-4.612,4.614-4.612,12.121,0,16.735 c4.108,4.107,10.506,4.547,15.116,1.34c0.097,0.459,0.319,0.897,0.676,1.254l6.718,6.718c0.979,0.977,2.561,0.977,3.535,0 c0.978-0.978,0.978-2.56,0-3.535l-6.718-6.72c-0.355-0.354-0.794-0.577-1.253-0.674C24.743,13.967,24.303,7.57,20.194,3.46z M18.073,18.074c-3.444,3.444-9.049,3.444-12.492,0c-3.442-3.444-3.442-9.048,0-12.492c3.443-3.443,9.048-3.443,12.492,0 C21.517,9.026,21.517,14.63,18.073,18.074z"/></g></svg>
                        </span>
                    </div>
                    <button type="button" wire:click="$set('search', ''); $set('standardLinkId', ''); $set('showExpired', false)" class="text-sm border bg-gray-100 text-grey-darkest py-1 px-4">Reset</button>
                </div>
                <div class="flex items-center mx-3">
                    <div class="w-8">
                        <input type="checkbox" wire:model.live="showExpired" id="showExpired" class="tw-form-control w-full">
                    </div>
                    <div>
                        <label for="showExpired" class="tw-form-label whitespace-nowrap">Show Expired</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap custom-table my-3 overflow-auto">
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
                        <tr class="border-b" wire:key="notice-{{ $notice['id'] }}">
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $notice['title'] }}</p></td>
                            <td class="py-3 px-2"><div class="font-semibold text-xs">{{ \Illuminate\Support\Str::limit(strip_tags((string) $notice['description']), 140) }}</div></td>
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
