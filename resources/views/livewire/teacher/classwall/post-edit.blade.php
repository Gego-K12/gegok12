<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        <div class="flex flex-col lg:flex-row w-full lg:w-3/5">
            <div class="tw-form-group w-full lg:w-3/4">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label class="tw-form-label">Description</label>
                    </div>
                    <div class="mb-2">
                        <div wire:ignore x-data x-init="renderQuillEditor($refs.descriptionEditor, @js($description), (html) => $wire.set('description', html, false))">
                            <div x-ref="descriptionEditor" style="min-height: 150px; background: #fff;"></div>
                        </div>
                    </div>
                    @error('description') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        @if (count($existingAttachments) > 0)
            <div class="my-4">
                <div class="w-full lg:w-3/4 flex flex-wrap gap-3">
                    @foreach ($existingAttachments as $attachment)
                        <div class="relative" wire:key="existing-attachment-{{ $attachment['id'] }}">
                            <img src="{{ $attachment['path'] }}" class="w-20 h-20 object-cover rounded border border-gray-200">
                            <button type="button" wire:click="removeAttachment({{ $attachment['id'] }})" wire:confirm="Remove this attachment?" class="absolute -top-2 -right-2 w-5 h-5 rounded-full bg-gray-700 text-white text-xs flex items-center justify-center hover:bg-red-600">&times;</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-col lg:flex-row w-full lg:w-3/5">
            <div class="tw-form-group w-full lg:w-3/4">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="newAttachments" class="tw-form-label">Add Attachment <span class="text-gray-400 font-normal text-xs">(up to 6 images, max 500KB each)</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="file" id="newAttachments" wire:model="newAttachments" multiple accept=".jpg,.jpeg,.png" class="tw-form-control w-full">
                        <div wire:loading wire:target="newAttachments" class="text-xs text-gray-400 mt-1">Uploading...</div>
                        @if (count($newAttachments) > 0)
                            <div class="flex flex-wrap gap-2 mt-2">
                                @foreach ($newAttachments as $file)
                                    <img src="{{ $file->temporaryUrl() }}" class="w-20 h-20 object-cover rounded border border-gray-200">
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @error('newAttachments') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    @error('newAttachments.*') <span class="text-red-500 text-xs font-semibold block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row w-full lg:w-3/5">
            <div class="tw-form-group w-full lg:w-3/4">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="visibility" class="tw-form-label">Visibility<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <select id="visibility" wire:model.live="visibility" class="tw-form-control w-full">
                            <option value="" disabled>Select Visibility</option>
                            <option value="all_class">All Classes</option>
                            <option value="select_class">Class</option>
                        </select>
                    </div>
                    @error('visibility') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            @if ($visibility === 'select_class')
                <div class="tw-form-group w-full lg:w-1/2">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2">
                            <label for="visibleFor" class="tw-form-label">Select Class<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2">
                            <select id="visibleFor" wire:model="visibleFor" class="tw-form-control w-full">
                                <option value="" disabled>Select Class</option>
                                @foreach ($classOptions as $standard)
                                    <option value="{{ $standard->id }}">{{ $standard->standard_section }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('visibleFor') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-col w-full lg:w-3/5">
            <div class="tw-form-group w-full lg:w-1/2 py-3">
                <div class="flex items-center">
                    <div class="w-6">
                        <input type="checkbox" wire:model.live="postLater" id="post_later" class="tw-form-control w-full">
                    </div>
                    <div class="mx-1">
                        <label for="post_later" class="tw-form-label">Post Later</label>
                    </div>
                </div>
            </div>

            @if ($postLater)
                <div class="tw-form-group w-full lg:w-3/4">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2">
                            <label for="postedAt" class="tw-form-label">Date Time<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2">
                            <input type="datetime-local" id="postedAt" wire:model="postedAt" class="tw-form-control w-full">
                        </div>
                        @error('postedAt') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url('/teacher/classwall/posts') }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Cancel</a>
        </div>
    </form>
</div>
