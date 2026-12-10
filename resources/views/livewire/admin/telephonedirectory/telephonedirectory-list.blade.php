<div class="relative">
    <div class="flex flex-wrap lg:flex-row justify-between items-center">
        <div>
            <h1 class="admin-h1 my-3">Telephone Directory</h1>
        </div>
        <div class="relative flex flex-wrap items-center justify-end">
            <div class="search relative mx-2">
                <input type="text" wire:model.live.debounce.300ms="search" class="border px-10 py-1 text-sm border-gray-400 rounded bg-white shadow" placeholder="Search table">
            </div>
            <div class="flex items-center">
                <a href="{{ url('/admin/phonenumber/add') }}" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center whitespace-nowrap">
                    <span class="mx-1 text-sm font-semibold whitespace-nowrap">Add Phone Number</span>
                    <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 409.6 409.6" xml:space="preserve" class="w-3 h-3 fill-current text-white"><g><g><path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path></g></g></svg>
                </a>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap custom-table my-3 overflow-auto">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Name</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Designation</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Phone Number</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Actions</th>
                </tr>
            </thead>
            @if ($rows->isNotEmpty())
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-b" wire:key="phone-{{ $row['type'] }}-{{ $row['id'] }}">
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $row['name'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $row['designation'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $row['phone_number'] }}</p></td>
                            <td class="py-3 px-2">
                                @if ($row['type'] === 'telephone_directory')
                                    <div class="flex items-center gap-2">
                                        <a href="{{ url('/admin/phonenumber/edit/'.$row['id']) }}" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <a href="#" wire:click.prevent="delete({{ $row['id'] }})" wire:confirm="Are you sure you want to delete?" title="Delete"><i class="fa-solid fa-trash"></i></a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @else
                <tbody>
                    <tr class="border-b">
                        <td colspan="4">
                            <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                        </td>
                    </tr>
                </tbody>
            @endif
        </table>
    </div>
    <div class="px-3">{{ $rows->links() }}</div>
</div>
