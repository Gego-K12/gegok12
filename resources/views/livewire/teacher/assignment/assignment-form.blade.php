<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        @if ($assignmentId === null)
            <div class="flex flex-col lg:flex-row md:flex-row">
                <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2">
                            <label for="standardLinkId" class="tw-form-label">Select Class<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2">
                            <select id="standardLinkId" wire:model.live="standardLinkId" class="tw-form-control w-full">
                                <option value="" disabled>Select Class</option>
                                @foreach ($classOptions as $standard)
                                    <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('standardLinkId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2">
                            <label for="subjectId" class="tw-form-label">Select Subject<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2">
                            <select id="subjectId" wire:model="subjectId" class="tw-form-control w-full">
                                <option value="" disabled>Select Subject</option>
                                @foreach ($subjectOptions as $subject)
                                    <option value="{{ $subject['id'] }}">{{ $subject['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('subjectId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        @endif

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="title" class="tw-form-label">Title<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="text" id="title" wire:model="title" class="tw-form-control w-full" placeholder="Enter Title">
                    </div>
                    @error('title') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="description" class="tw-form-label">Description<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <textarea id="description" wire:model="description" class="tw-form-control w-full" rows="3" placeholder="Enter Description"></textarea>
                    </div>
                    @error('description') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="attachment" class="tw-form-label">Attachment</label>
                    </div>
                    <div class="mb-2">
                        <input type="file" id="attachment" wire:model="attachment" class="tw-form-control w-full">
                        <div wire:loading wire:target="attachment" class="text-xs text-gray-500 mt-1">Uploading...</div>
                    </div>
                    @if ($attachment && in_array(strtolower($attachment->getClientOriginalExtension()), ['jpg', 'jpeg', 'png']))
                        <img src="{{ $attachment->temporaryUrl() }}" class="w-20 h-20 object-cover rounded my-2" alt="Attachment preview">
                    @endif
                    @if ($existingAttachmentPath)
                        <p class="text-xs"><a href="{{ $existingAttachmentPath }}" target="_blank">Click to Open (current attachment)</a></p>
                    @endif
                    @error('attachment') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="marks" class="tw-form-label">Mark</label>
                    </div>
                    <div class="mb-2">
                        <input type="text" id="marks" wire:model="marks" class="tw-form-control w-full" placeholder="Enter Mark">
                    </div>
                    @error('marks') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="assignedDate" class="tw-form-label">Assigned Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="date" id="assignedDate" wire:model="assignedDate" class="tw-form-control w-full">
                    </div>
                    @error('assignedDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="submissionDate" class="tw-form-label">Submission Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="date" id="submissionDate" wire:model="submissionDate" min="{{ $assignedDate }}" class="tw-form-control w-full">
                    </div>
                    @error('submissionDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2">
                    <label for="status" class="tw-form-label">Status<span class="text-red-500">*</span></label>
                </div>
                <div class="mb-2">
                    <select id="status" wire:model="status" class="tw-form-control w-full">
                        <option value="" disabled>Select Status</option>
                        <option value="pending">Draft</option>
                        <option value="ongoing">Publish</option>
                    </select>
                </div>
                @error('status') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>
</div>
