<div class="bg-white shadow px-4 py-4">
    @if (session()->has('success'))
        <div class="alert alert-success mt-2">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger mt-2">{{ session('error') }}</div>
    @endif

    <div class="flex flex-col lg:flex-row gap-4">
        <div class="tw-form-group w-full lg:w-1/3">
            <label class="tw-form-label">Standard<span class="text-red-500">*</span></label>
            @if ($isEdit)
                <input type="text" value="{{ $standardDisplayName }}" class="tw-form-control w-full" readonly>
            @else
                <select wire:model.live="standardId" class="tw-form-control w-full">
                    <option value="">Select Standard</option>
                    @foreach ($standards as $standard)
                        <option value="{{ $standard->id }}">{{ $standard->standard_name }}</option>
                    @endforeach
                </select>
                @error('standardId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            @endif
        </div>

        <div class="tw-form-group w-full lg:w-1/3">
            <label class="tw-form-label">Section<span class="text-red-500">*</span></label>
            @if ($isEdit)
                <input type="text" value="{{ $sectionDisplayName }}" class="tw-form-control w-full" readonly>
            @else
                <div class="flex items-end gap-2">
                    <select wire:model.live="sectionId" class="tw-form-control w-full">
                        <option value="">Select Section</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}">{{ $section->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="openSectionModal" class="bg-blue-500 hover:bg-blue-600 rounded text-sm text-white px-2 py-2 whitespace-nowrap">Add New Section</button>
                </div>
                @error('sectionId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            @endif
        </div>
    </div>

    @if ($isSeniorStandard)
        <div class="flex flex-col lg:flex-row gap-4 mt-4">
            <div class="tw-form-group w-full lg:w-1/3">
                <label class="tw-form-label">Stream<span class="text-red-500">*</span></label>
                <select wire:model.live="stream" class="tw-form-control w-full">
                    <option value="">Select Stream</option>
                    <option value="science">Science</option>
                    <option value="arts">Arts</option>
                    <option value="others">Others</option>
                </select>
                @error('stream') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
            @if ($stream === 'others')
                <div class="tw-form-group w-full lg:w-1/3">
                    <label class="tw-form-label">Stream Name<span class="text-red-500">*</span></label>
                    <input type="text" wire:model="otherStream" class="tw-form-control w-full" placeholder="Enter Stream Name">
                    @error('otherStream') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            @endif
        </div>
    @endif

    <div class="tw-form-group mt-4 w-full lg:w-1/3">
        <label class="tw-form-label">Class Teacher<span class="text-red-500">*</span></label>
        <select wire:model="classTeacherId" class="tw-form-control w-full">
            <option value="">Select Class Teacher</option>
            @foreach ($teachers as $teacher)
                <option value="{{ $teacher->id }}">{{ $teacher->fullname }}</option>
            @endforeach
        </select>
        @error('classTeacherId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
    </div>

    <div class="tw-form-group mt-6">
        <div class="flex items-center gap-3">
            <label class="tw-form-label">Subjects<span class="text-red-500">*</span></label>
            @if (! $isEdit)
                <button type="button" wire:click="openSubjectModal" class="bg-blue-500 hover:bg-blue-600 rounded text-sm text-white px-2 py-1 whitespace-nowrap">Add New Subject</button>
            @endif
        </div>

        @if (count($subjectRows) > 0)
            <table class="w-full lg:w-3/4 border mt-2">
                <thead class="bg-gray-400">
                    <tr class="border-b">
                        <th class="tw-form-label text-left px-3 py-2">Subject<span class="text-red-500">*</span></th>
                        <th class="tw-form-label text-left px-3 py-2">Teacher<span class="text-red-500">*</span></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subjectRows as $index => $row)
                        <tr class="border-b" wire:key="subject-row-{{ $index }}">
                            <td class="py-3 px-2">
                                <select wire:model="subjectRows.{{ $index }}.subject_id" class="tw-form-control w-full">
                                    <option value="">Select Subject</option>
                                    @foreach ($subjectOptions as $subject)
                                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                    @endforeach
                                </select>
                                @error("subjectRows.$index.subject_id") <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </td>
                            <td class="py-3 px-2">
                                <select wire:model="subjectRows.{{ $index }}.teacher_id" class="tw-form-control w-full">
                                    <option value="">Select Teacher</option>
                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}">{{ $teacher->fullname }}</option>
                                    @endforeach
                                </select>
                                @error("subjectRows.$index.teacher_id") <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </td>
                            <td class="px-2">
                                <button type="button" wire:click="removeSubjectRow({{ $index }})" title="Delete" class="text-gray-500 hover:text-red-600 px-2">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($isEdit)
            <button type="button" wire:click="addSubjectRow" class="border rounded text-sm p-2 bg-gray-200 mt-3">+ Add Another</button>
        @endif
    </div>

    <div class="py-3">
        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary submit-btn">Submit</button>
    </div>

    {{-- Add New Section modal --}}
    @if ($showSectionModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 12px 22px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Add Section</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeSectionModal">&times;</button>
                    </div>
                    <div class="modal-body my-3">
                        <label class="tw-form-label">Section Name<span class="text-red-500">*</span></label>
                        <input type="text" wire:model="newSectionName" class="tw-form-control w-full my-1" placeholder="Section">
                        @error('newSectionName') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="submitSection" class="btn btn-primary submit-btn">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Add New Subject modal --}}
    @if ($showSubjectModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 12px 22px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33); max-height: 550px; overflow: auto;">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Add Subject</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeSubjectModal">&times;</button>
                    </div>

                    <div class="modal-body">
                        <label class="tw-form-label">Standard<span class="text-red-500">*</span></label>
                        <select wire:model="subjectStandardId" class="tw-form-control w-full">
                            <option value="">Select Standard</option>
                            @foreach ($standards as $standard)
                                <option value="{{ $standard->id }}">{{ $standard->standard_name }}</option>
                            @endforeach
                        </select>
                        @error('subjectStandardId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div class="modal-body">
                        <label class="tw-form-label">Section<span class="text-red-500">*</span></label>
                        <select wire:model="subjectSectionId" class="tw-form-control w-full">
                            <option value="">Select Section</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->name }}</option>
                            @endforeach
                        </select>
                        @error('subjectSectionId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div class="modal-body">
                        <table class="w-full border">
                            <thead class="bg-gray-400">
                                <tr class="border-b">
                                    <th class="tw-form-label text-left px-3 py-2">Subject<span class="text-red-500">*</span></th>
                                    <th class="tw-form-label text-left px-3 py-2">Code<span class="text-red-500">*</span></th>
                                    <th class="tw-form-label text-left px-3 py-2">Type<span class="text-red-500">*</span></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($newSubjectRows as $index => $row)
                                    <tr class="border-b" wire:key="new-subject-row-{{ $index }}">
                                        <td class="py-3 px-2">
                                            <input type="text" wire:model="newSubjectRows.{{ $index }}.name" class="tw-form-control w-full">
                                            @error("newSubjectRows.$index.name") <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="py-3 px-2">
                                            <input type="text" wire:model="newSubjectRows.{{ $index }}.code" class="tw-form-control w-full">
                                            @error("newSubjectRows.$index.code") <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="py-3 px-2">
                                            <select wire:model="newSubjectRows.{{ $index }}.type" class="tw-form-control w-full">
                                                <option value="">Select Type</option>
                                                <option value="core">Core</option>
                                                <option value="elective">Elective</option>
                                                <option value="exam">Exam</option>
                                            </select>
                                            @error("newSubjectRows.$index.type") <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                        </td>
                                        <td class="px-2">
                                            <div class="flex items-center">
                                                @if ($index > 0 || count($newSubjectRows) > 1)
                                                    <button type="button" wire:click="removeNewSubjectRow({{ $index }})" title="Delete" class="text-gray-500 hover:text-red-600 px-2">&times;</button>
                                                @endif
                                                @if ($index === count($newSubjectRows) - 1)
                                                    <button type="button" wire:click="addNewSubjectRow" class="px-2 text-xl">+</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="my-6">
                        <button type="button" wire:click="submitSubject" class="btn btn-primary submit-btn">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
