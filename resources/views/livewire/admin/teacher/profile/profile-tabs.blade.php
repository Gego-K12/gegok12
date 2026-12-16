<div>
    <ul class="list-reset flex text-xs profile-tab flex-wrap border-b border-gray-100">
        @foreach ($tabs as $tab => $component)
            <li class="px-2 mx-3 py-3 {{ $activeTab === $tab ? 'active border-b-2 border-blue-500' : '' }}">
                <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('{{ $tab }}')">{{ $labels[$tab] }}</a>
            </li>
        @endforeach
    </ul>

    <div class="px-3 py-3">
        @if ($activeComponent)
            @if ($activeTab === 'additional')
                @livewire($activeComponent, ['name' => $name, 'mode' => $mode], key('teacher-profile-tab-'.$activeTab))
            @else
                @livewire($activeComponent, ['name' => $name], key('teacher-profile-tab-'.$activeTab))
            @endif
        @endif
    </div>
</div>
