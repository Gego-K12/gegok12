<div class="bg-white shadow px-3 py-4">
    <form wire:submit.prevent="save">
        <div class="flex flex-col lg:flex-row">
            <div class="tw-form-group w-full lg:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="incident_date" class="tw-form-label">Incident Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="datetime-local" id="incident_date" wire:model="incidentDate" class="tw-form-control w-full">
                    </div>
                    @error('incidentDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="teacher_id" class="tw-form-label">Select Teacher<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <select class="tw-form-control w-full" wire:model="teacherId" name="teacher_id" id="teacher_id">
                            <option value="" disabled>Select Teacher</option>
                            @foreach ($teacherlist as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->FullName }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('teacherId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row">
            <div class="tw-form-group w-full lg:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="action_taken" class="tw-form-label">Action Taken<span class="text-red-500">*</span></label>
                    </div>
                    <div class="flex">
                        <div class="w-1/2 flex items-center tw-form-control mr-2 lg:mr-8 md:mr-8">
                            <input type="radio" wire:model="actionTaken" name="action_taken" id="action_taken_yes" value="1">
                            <span class="text-sm mx-1">Yes</span>
                        </div>
                        <div class="w-1/2 flex items-center tw-form-control lg:mr-8 md:mr-8">
                            <input type="radio" wire:model="actionTaken" name="action_taken" id="action_taken_no" value="0">
                            <span class="text-sm mx-1">No</span>
                        </div>
                    </div>
                    @error('actionTaken') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="notify_parents" class="tw-form-label">Notify Parents<span class="text-red-500">*</span></label>
                    </div>
                    <div class="flex">
                        <div class="w-1/2 flex items-center tw-form-control mr-2 lg:mr-8 md:mr-8">
                            <input type="radio" wire:model="notifyParents" name="notify_parents" id="notify_parents_yes" value="1">
                            <span class="text-sm mx-1">Yes</span>
                        </div>
                        <div class="w-1/2 flex items-center tw-form-control lg:mr-8 md:mr-8">
                            <input type="radio" wire:model="notifyParents" name="notify_parents" id="notify_parents_no" value="0">
                            <span class="text-sm mx-1">No</span>
                        </div>
                    </div>
                    @error('notifyParents') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row">
            <div class="tw-form-group w-full lg:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="incident_detail" class="tw-form-label">Incident Detail<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <textarea class="tw-form-control w-full" wire:model="incidentDetail" id="incident_detail" name="incident_detail" rows="3"></textarea>
                    </div>
                    @error('incidentDetail') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/3">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="attachments" class="tw-form-label">Attachments</label>
                    </div>
                    <div class="mb-2">
                        <input type="file" wire:model="attachments" id="attachments" class="tw-form-control w-full">
                        <div wire:loading wire:target="attachments" class="text-xs text-gray-500 mt-1">Uploading...</div>
                    </div>
                    @if ($existingAttachmentPath && ! $attachments)
                        <a href="{{ $existingAttachmentPath }}" target="_blank" class="text-blue-600 text-xs underline">View Current Attachment</a>
                    @endif
                    @error('attachments') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary submit-btn">{{ $disciplineId ? 'Update' : 'Submit' }}</button>
            <a href="{{ url()->current() }}" class="btn btn-reset reset-btn">Reset</a>
        </div>
    </form>
</div>
