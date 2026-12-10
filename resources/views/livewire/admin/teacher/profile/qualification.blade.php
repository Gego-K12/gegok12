<div class="px-3 py-3">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-x-6 gap-y-4 text-xs">
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">UG Degree</p>
            <p class="font-semibold text-gray-700">{{ $details['ug_degree_name'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">PG Degree</p>
            <p class="font-semibold text-gray-700">{{ $details['pg_degree_name'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Specialization</p>
            <p class="font-semibold text-gray-700">{{ $details['specialization'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Sub Qualification</p>
            <p class="font-semibold text-gray-700">{{ $details['sub_qualification'] ?? '--' }}</p>
        </div>
    </div>

    @if (! empty($details['qualification_name']))
        <div class="mt-4">
            <p class="uppercase text-gray-400 mb-1" style="font-size:10px;">Qualifications</p>
            <ul class="list-disc list-inside text-xs text-gray-700">
                @foreach ($details['qualification_name'] as $qualification)
                    <li>{{ $qualification }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
