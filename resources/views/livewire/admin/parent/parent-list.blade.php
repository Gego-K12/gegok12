<div class="relative">
    @if (session()->has('success'))
        <div class="alert alert-success mt-2">{{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between my-3">
        <h1 class="admin-h1">Parents</h1>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="$toggle('showFilters')" class="text-sm font-semibold border rounded px-3 py-2 flex items-center gap-2 {{ $showFilters ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-50' }}">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            <button type="button" wire:click="resetFilters" class="text-sm border bg-gray-100 text-grey-darkest py-2 px-4">Reset</button>
        </div>
    </div>

    @if ($showFilters)
        <div class="bg-white shadow px-4 py-3 my-3">
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-sm font-semibold text-gray-700">Filter</h3>
                <button type="button" wire:click="$toggle('showFilters')" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Hide filter">&times;</button>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="tw-form-label text-xs">Name</label>
                    <input type="text" wire:model.live.debounce.400ms="name" class="tw-form-control" placeholder="Name">
                </div>
                <div>
                    <label class="tw-form-label text-xs">Parent Of</label>
                    <input type="text" wire:model.live.debounce.400ms="parentOf" class="tw-form-control" placeholder="Student Name">
                </div>
                <div>
                    <label class="tw-form-label text-xs">Mobile Number</label>
                    <input type="text" wire:model.live.debounce.400ms="mobileNo" class="tw-form-control" placeholder="Mobile Number">
                </div>
                <div>
                    <button type="button" wire:click="resetFilters" class="text-sm border bg-gray-100 text-grey-darkest py-2 px-4">Reset</button>
                </div>
            </div>
        </div>
    @endif

    <div class="flex flex-wrap custom-table my-3 overflow-auto">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Name</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Parent Of</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Mobile Number</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($parents as $parent)
                    <tr class="border-b" wire:key="parent-{{ $parent->id }}">
                        <td class="py-3 px-2">
                            <a href="{{ url('/admin/parent/show/'.$parent->name) }}" class="font-semibold text-sm text-blue-700 hover:underline">
                                {{ $parent->FullName }}
                            </a>
                            @if ($parent->status !== 'active')
                                <span class="ml-2 rounded-full px-2 py-0.5 text-xs font-semibold bg-gray-200 text-gray-600">Inactive</span>
                            @endif
                        </td>
                        <td class="py-3 px-2">
                            @forelse ($parent->children as $child)
                                <a href="{{ url('/admin/student/show/'.$child->userStudent->name) }}" class="block text-sm text-blue-700 hover:underline">
                                    {{ $child->userStudent->FullName }}
                                    @if (optional($child->userStudent->studentAcademicLatest)->standardLink)
                                        ({{ $child->userStudent->studentAcademicLatest->standardLink->StandardSection }})
                                    @endif
                                </a>
                            @empty
                                <p class="text-sm">-</p>
                            @endforelse
                        </td>
                        <td class="py-3 px-2">
                            <p class="text-sm">{{ $parent->mobile_no }}</p>
                        </td>
                        <td class="py-3 px-2">
                            <a href="{{ url('/admin/parent/edit/'.$parent->name) }}" class="inline-block btn px-3 py-1 bg-blue-600 text-white rounded text-sm">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr class="border-b">
                        <td colspan="4">
                            <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $parents->links() }}
    </div>
</div>
