<div class="px-3 py-3">
    @if ($classTeacherOf)
        <div class="mb-4 text-xs bg-gray-50 border border-gray-100 rounded px-3 py-2">
            <span class="font-semibold text-gray-700">Class Teacher of:</span>
            {{ $classTeacherOf['standard'] }} - {{ $classTeacherOf['section'] }}
        </div>
    @endif

    <div class="overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto">
        <div class="flex flex-wrap custom-table">
            <table class="w-full">
                <thead class="bg-grey-light">
                    <tr class="border-b">
                        <th class="text-left text-sm px-2 py-2 text-grey-darker">Standard</th>
                        <th class="text-left text-sm px-2 py-2 text-grey-darker">Section</th>
                        <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classes as $class)
                        <tr class="border-b">
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $class['standard'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $class['section'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $class['subject'] }}</p></td>
                        </tr>
                    @empty
                        <tr class="border-b">
                            <td colspan="3"><p class="font-semibold text-s" style="text-align: center">No Records Found</p></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
