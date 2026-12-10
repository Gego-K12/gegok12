<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/5">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/3">
                        <label for="standardLinkId" class="tw-form-label">Class<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                        <select class="tw-form-control w-full" id="standardLinkId" wire:model.live="standardLinkId">
                            <option value="" disabled>Select Class</option>
                            @foreach ($classOptions as $standard)
                                <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                            @endforeach
                        </select>
                        @error('standardLinkId') <p class="text-red-500 text-xs font-semibold">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        @if ($standardLinkId !== '')
            <div class="my-5">
                <div class="tw-form-group w-full lg:w-3/5">
                    <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                        <div class="mb-2 w-full lg:w-1/4 md:w-1/3">
                            <label for="subjectId" class="tw-form-label">Subject</label>
                        </div>
                        <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                            <select class="tw-form-control w-full" id="subjectId" wire:model.live="subjectId">
                                <option value="" disabled>Select Subject</option>
                                @foreach ($subjectOptions as $subject)
                                    <option value="{{ $subject['id'] }}">{{ $subject['name'] }}</option>
                                @endforeach
                            </select>
                            @error('subjectId') <p class="text-red-500 text-xs font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($standardLinkId !== '' && $subjectId !== '')
            <div class="my-5">
                <div class="tw-form-group w-full lg:w-3/5">
                    <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                        <div class="mb-2 w-full lg:w-1/4 md:w-1/3">
                            <label for="teacherId" class="tw-form-label">Teacher</label>
                        </div>
                        <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                            <select class="tw-form-control w-full" id="teacherId" wire:model="teacherId">
                                <option value="" disabled>Select Teacher</option>
                                @foreach ($teacherOptions as $teacher)
                                    <option value="{{ $teacher['id'] }}">{{ $teacher['fullname'] }}</option>
                                @endforeach
                            </select>
                            @error('teacherId') <p class="text-red-500 text-xs font-semibold">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/5">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/3">
                        <label for="description" class="tw-form-label">Description<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                        <div wire:ignore x-data x-init="renderQuillEditor($refs.descriptionEditor, @js($description), (html) => $wire.set('description', html, false))">
                            <div x-ref="descriptionEditor" style="min-height: 150px; background: #fff;"></div>
                        </div>
                        @error('description') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/5">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="w-full lg:w-1/4 md:w-1/3">
                        <label for="attachment" class="tw-form-label">Attachment</label>
                    </div>
                    <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                        <input type="file" wire:model="attachment" id="attachment" class="tw-form-control w-full">
                        <span>Note: Pdf or jpg only</span>
                        @if ($attachment && in_array(strtolower($attachment->getClientOriginalExtension()), ['jpg', 'jpeg', 'png']))
                            <img src="{{ $attachment->temporaryUrl() }}" class="w-20 h-20 object-cover rounded my-2" alt="Attachment preview">
                        @endif
                        @if ($existingAttachmentPath)
                            <p class="text-xs"><a href="{{ $existingAttachmentPath }}" target="_blank">Click to Open (current attachment)</a></p>
                        @endif
                        @error('attachment') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/5">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="w-full lg:w-1/4 md:w-1/3">
                        <label for="date" class="tw-form-label">Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                        <input type="date" wire:model="date" class="tw-form-control w-full" id="date">
                        @error('date') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/5">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="w-full lg:w-1/4 md:w-1/3">
                        <label for="submissionDate" class="tw-form-label">Submission Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                        <input type="date" wire:model="submissionDate" min="{{ $date }}" class="tw-form-control w-full" id="submissionDate">
                        @error('submissionDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/5">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="w-full lg:w-1/4 md:w-1/3">
                        <label for="status" class="tw-form-label">Status <span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-3/4 md:w-2/3">
                        <select class="tw-form-control w-full" id="status" wire:model="status">
                            <option value="" disabled>Select Status</option>
                            <option value="draft">Draft</option>
                            <option value="publish">Publish</option>
                        </select>
                        @error('status') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>
</div>
