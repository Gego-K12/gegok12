@php
    $selectedSet = array_flip($pickerSelected);
    $available = array_values(array_filter($pickerOptions, fn ($o) => ! isset($selectedSet[$o['id']])));
    $selectedItems = array_values(array_filter($pickerOptions, fn ($o) => isset($selectedSet[$o['id']])));

    if (! empty($pickerSearchValue)) {
        $needle = strtolower($pickerSearchValue);
        $available = array_values(array_filter($available, fn ($o) => str_contains(strtolower($o[$pickerLabel] ?? ''), $needle)));
    }

    $allIds = array_column($pickerOptions, 'id');
@endphp

<div class="border border-gray-200 rounded-lg overflow-hidden bg-white">
    <div class="flex items-center justify-between px-3 py-2 bg-gray-50 border-b border-gray-200">
        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Available ({{ count($available) }})</span>
        @if (count($allIds) > 0)
            <button type="button" wire:click="selectAllIds('{{ $pickerField }}', {{ json_encode($allIds) }})" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Select all</button>
        @endif
    </div>

    @isset($pickerSearchModel)
        <div class="px-3 py-2 border-b border-gray-100">
            <input type="text" wire:model.live.debounce.300ms="{{ $pickerSearchModel }}" placeholder="Search..." class="tw-form-control w-full text-sm">
        </div>
    @endisset

    <div class="max-h-56 overflow-y-auto divide-y divide-gray-100">
        @forelse ($available as $item)
            <button type="button" wire:click="toggleSelection('{{ $pickerField }}', {{ $item['id'] }})" wire:key="{{ $pickerField }}-avail-{{ $item['id'] }}" class="w-full flex items-center gap-2.5 px-3 py-2 text-left hover:bg-indigo-50">
                <span class="w-7 h-7 rounded-full bg-amber-500 text-white text-xs font-bold flex items-center justify-center shrink-0 uppercase">{{ mb_substr($item[$pickerLabel] ?? '-', 0, 1) }}</span>
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-gray-800 truncate">{{ $item[$pickerLabel] ?? '-' }}</span>
                    @isset($pickerSub)
                        <span class="block text-xs text-gray-400 truncate">{{ $item[$pickerSub] ?? '-' }}</span>
                    @endisset
                </span>
            </button>
        @empty
            <p class="text-xs text-gray-400 text-center py-6">{{ $pickerEmptyAvailable }}</p>
        @endforelse
    </div>
</div>

<div class="mt-3 border border-gray-200 rounded-lg overflow-hidden bg-gray-50">
    <div class="flex items-center justify-between px-3 py-2 bg-gray-100 border-b border-gray-200">
        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Selected ({{ count($selectedItems) }})</span>
        @if (count($selectedItems) > 0)
            <button type="button" wire:click="clearSelection('{{ $pickerField }}')" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Clear all</button>
        @endif
    </div>
    <div class="max-h-40 overflow-y-auto divide-y divide-gray-100">
        @forelse ($selectedItems as $item)
            <div wire:key="{{ $pickerField }}-sel-{{ $item['id'] }}" class="flex items-center gap-2.5 px-3 py-2">
                <span class="w-7 h-7 rounded-full bg-indigo-500 text-white text-xs font-bold flex items-center justify-center shrink-0 uppercase">{{ mb_substr($item[$pickerLabel] ?? '-', 0, 1) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-gray-800 truncate">{{ $item[$pickerLabel] ?? '-' }}</span>
                </span>
                <button type="button" wire:click="toggleSelection('{{ $pickerField }}', {{ $item['id'] }})" class="text-gray-400 hover:text-red-600 shrink-0 text-lg leading-none" title="Remove">&times;</button>
            </div>
        @empty
            <p class="text-xs text-gray-400 text-center py-5">{{ $pickerEmptySelected }}</p>
        @endforelse
    </div>
</div>
