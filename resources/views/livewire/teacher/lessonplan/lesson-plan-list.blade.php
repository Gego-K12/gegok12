<div>
    <div class="flex flex-wrap lg:flex-row items-center mb-5 justify-between">
        <div class="">
            <h1 class="admin-h1 my-3">Lesson Plans</h1>
        </div>
        <div class="relative flex items-center w-6/12 lg:w-1/2 md:w-1/2 justify-end">
            <div class="w-full relative mt-2">
                <input type="text" wire:model.live.debounce.300ms="search" class="border px-4 py-2 text-sm border-gray-400 w-full rounded bg-white shadow" placeholder="Search">
                <span class="input-group-btn absolute right-0 px-3 py-3 top-0">
                    <svg class="w-4 h-4 fill-current text-gray-600" version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="30.239px" height="30.239px" viewBox="0 0 30.239 30.239" xml:space="preserve"><g><path d="M20.194,3.46c-4.613-4.613-12.121-4.613-16.734,0c-4.612,4.614-4.612,12.121,0,16.735 c4.108,4.107,10.506,4.547,15.116,1.34c0.097,0.459,0.319,0.897,0.676,1.254l6.718,6.718c0.979,0.977,2.561,0.977,3.535,0 c0.978-0.978,0.978-2.56,0-3.535l-6.718-6.72c-0.355-0.354-0.794-0.577-1.253-0.674C24.743,13.967,24.303,7.57,20.194,3.46z M18.073,18.074c-3.444,3.444-9.049,3.444-12.492,0c-3.442-3.444-3.442-9.048,0-12.492c3.443-3.443,9.048-3.443,12.492,0 C21.517,9.026,21.517,14.63,18.073,18.074z"/></g></svg>
                </span>
            </div>
        </div>
        @if (! $isPrincipal)
            <div class="relative flex items-center lg:w-1/4 md:w-1/4 justify-end">
                <div class="flex items-center w-full justify-end">
                    <div class="flex items-center">
                        <a href="{{ url('/teacher/lessonplan/add') }}" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center whitespace-nowrap">
                            <span class="mx-1 text-sm font-semibold">Add Lesson Plan</span>
                            <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 409.6 409.6" xml:space="preserve" class="w-3 h-3 fill-current text-white"><g><g><path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path></g></g></svg>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <ul class="list-reset flex text-xs profile-tab flex-wrap">
        @if (! $isPrincipal)
            <li class="px-2 mx-1 py-1 {{ $status === 'draft' ? 'active' : '' }}">
                <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('draft')">Draft</a>
            </li>
        @endif
        <li class="px-2 mx-1 py-1 {{ $status === 'pending' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('pending')">{{ $isPrincipal ? 'Waiting For Review' : 'Pending' }}</a>
        </li>
        <li class="px-2 mx-1 py-1 {{ $status === 'approved' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('approved')">Approved</a>
        </li>
        <li class="px-2 mx-1 py-1 {{ $status === 'rejected' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('rejected')">Rejected</a>
        </li>
    </ul>

    <div class="flex flex-wrap custom-table overflow-auto my-3">
        <table class="w-full">
            <thead class="bg-grey-light">
                <tr class="border-b">
                    @if ($isPrincipal)
                        <th class="text-left text-sm px-2 py-2 text-grey-darker">Teacher</th>
                    @endif
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Class</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Subject</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Unit No.</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Unit Name</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Title</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Duration</th>
                    <th class="text-left text-sm px-2 py-2 text-grey-darker">Actions</th>
                </tr>
            </thead>
            @if ($lessonPlans->isNotEmpty())
                <tbody>
                    @foreach ($lessonPlans as $lessonPlan)
                        <tr class="border-b" wire:key="lessonplan-{{ $lessonPlan['id'] }}">
                            @if ($isPrincipal)
                                <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['teacher_fullname'] }}</p></td>
                            @endif
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['class'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['subject'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['unit_no'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['unit_name'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['title'] }}</p></td>
                            <td class="py-3 px-2"><p class="font-semibold text-xs">{{ $lessonPlan['duration'] }}</p></td>
                            <td class="py-3 px-2">
                                <div class="flex items-center">
                                    @if (! $isPrincipal && in_array($lessonPlan['status'], ['pending', 'draft']))
                                        <a href="{{ url('/teacher/lessonplan/edit/'.$lessonPlan['id']) }}" title="Edit" class="mx-1"><i class="fa-solid fa-pen"></i></a>
                                    @endif

                                    <a href="{{ url('/teacher/lessonplan/show/'.$lessonPlan['id']) }}" title="Show" class="mx-1"><i class="fa-solid fa-eye"></i></a>

                                    @if (! $isPrincipal && in_array($lessonPlan['status'], ['pending', 'draft']))
                                        <a href="#" wire:click.prevent="delete({{ $lessonPlan['id'] }})" wire:confirm="Do you want to delete this lesson plan?" title="Delete" class="mx-1"><i class="fa-solid fa-trash"></i></a>
                                    @endif

                                    @if ($isPrincipal && $lessonPlan['status'] === 'pending')
                                        <a href="{{ url('/teacher/lessonplan/show/'.$lessonPlan['id'].'?status=approve') }}" title="Approve" class="mx-1"><i class="fa-solid fa-check text-green-600"></i></a>
                                        <a href="{{ url('/teacher/lessonplan/show/'.$lessonPlan['id'].'?status=reject') }}" title="Reject" class="mx-1"><i class="fa-solid fa-xmark text-red-600"></i></a>
                                    @endif

                                    @if ($lessonPlan['status'] === 'approved')
                                        <a href="{{ url('/teacher/lessonplan/print/'.$lessonPlan['id']) }}" target="_blank" title="Print" class="mx-1"><i class="fa-solid fa-print"></i></a>
                                    @endif

                                    @if (! $isPrincipal && $lessonPlan['status'] === 'approved' && ! $lessonPlan['is_published'])
                                        <a href="#" wire:click.prevent="openPublishModal({{ $lessonPlan['id'] }}, '{{ $lessonPlan['start_date'] }}', '{{ $lessonPlan['end_date'] }}')" title="Publish" class="mx-1"><i class="fa-solid fa-upload text-green-600"></i></a>
                                    @endif

                                    @if (! $isPrincipal && $lessonPlan['status'] === 'approved' && $lessonPlan['is_published'])
                                        <span class="text-green-600 text-xs font-semibold mx-1">Published</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @else
                <tbody>
                    <tr class="border-b">
                        <td colspan="{{ $isPrincipal ? 8 : 7 }}">
                            <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
                        </td>
                    </tr>
                </tbody>
            @endif
        </table>
    </div>

    @if ($publishTargetId)
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded shadow-lg w-11/12 md:w-1/3 p-5">
                <h2 class="text-lg font-semibold mb-4">Publish Lesson Plan</h2>

                <div class="mb-3">
                    <label class="block text-sm font-semibold mb-1">Start Date</label>
                    <input type="date" wire:model="publishStartDate" min="{{ now()->format('Y-m-d') }}" class="border px-3 py-2 w-full rounded">
                    @error('publishStartDate') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold mb-1">End Date</label>
                    <input type="date" wire:model="publishEndDate" min="{{ $publishStartDate ?: now()->format('Y-m-d') }}" class="border px-3 py-2 w-full rounded">
                    @error('publishEndDate') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end mt-5">
                    <button type="button" class="px-4 py-2 bg-gray-400 text-white rounded mr-2" wire:click="closePublishModal">Cancel</button>
                    <button type="button" class="px-4 py-2 custom-green text-white rounded" wire:click="publish">Submit</button>
                </div>
            </div>
        </div>
    @endif
</div>
