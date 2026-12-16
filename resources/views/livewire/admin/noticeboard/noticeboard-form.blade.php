<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        <div class="flex flex-wrap">
            <div class="w-full lg:w-3/4">
                <div class="my-5">
                    <div class="tw-form-group w-full">
                        <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center w-full">
                            <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                                <label for="type" class="tw-form-label">Notice To</label>
                            </div>
                            <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                <select id="type" wire:model.live="type" class="tw-form-control w-full">
                                    <option value="" disabled>Select</option>
                                    <option value="school">School</option>
                                    <option value="class">Class</option>
                                    <option value="teacher">Teachers</option>
                                </select>
                                @error('type') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                @if ($type === 'class')
                    <div class="my-5">
                        <div class="tw-form-group w-full">
                            <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                                <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                                    <label for="standardLinkId" class="tw-form-label">Select Class</label>
                                </div>
                                <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                    <select id="standardLinkId" wire:model="standardLinkId" class="tw-form-control w-full">
                                        <option value="" disabled>Select Class</option>
                                        @foreach ($classOptions as $standard)
                                            <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('standardLinkId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="my-5">
                    <div class="tw-form-group w-full">
                        <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                            <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                                <label for="title" class="tw-form-label">Title</label>
                            </div>
                            <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                <input type="text" id="title" wire:model.live="title" class="tw-form-control w-full" placeholder="Enter Title" maxlength="20">
                                @error('title') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="my-5">
                    <div class="tw-form-group w-full">
                        <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                            <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                                <label class="tw-form-label">Publish Date</label>
                            </div>
                            <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                <input type="datetime-local" wire:model="publishDate" class="tw-form-control w-full">
                                @error('publishDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="my-5">
                    <div class="tw-form-group w-full">
                        <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                            <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                                <label class="tw-form-label">Expire Date</label>
                            </div>
                            <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                <input type="datetime-local" wire:model="expireDate" class="tw-form-control w-full">
                                @error('expireDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="my-5">
                    <div class="tw-form-group w-full">
                        <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                            <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                                <label for="description" class="tw-form-label">Description</label>
                            </div>
                            <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                <div wire:ignore x-data x-init="renderQuillEditor($refs.descriptionEditor, @js($description), (html) => $wire.set('description', html, false))">
                                    <div x-ref="descriptionEditor" style="min-height: 150px; background: #fff;"></div>
                                </div>
                                @error('description') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col lg:flex-row md:flex-row items-center my-3 justify-between">
                    <div class="noticeboard-option w-full">
                        <div class="py-2">
                            <label class="tw-form-label">Select Background style</label>
                            <ul class="list-reset py-3 flex flex-wrap">
                                @foreach ($backgroundOptions->take(5) as $image)
                                    <li class="m-1">
                                        <a href="#" wire:click.prevent="selectBackground({{ $image->id }}, '{{ $image->AttachmentPath }}')" class="w-full">
                                            <div class="w-full {{ $backgroundId == $image->id ? 'active' : '' }}">
                                                <img src="{{ $image->AttachmentPath }}" class="w-20 h-20 rounded">
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                                <li class="m-1">
                                    <div class="px-2 py-1 border rounded text-sm flex items-center justify-center w-20 h-20">
                                        <a href="#" wire:click.prevent="openGallery" class="text-blue-dark no-underline">See more</a>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="flex items-center mt-3">
                            <div class="my-1"><a href="#" wire:click.prevent="openAddImageModal" class="no-underline text-white px-4 my-3 mx-1 custom-green py-1">Add new image</a></div>
                        </div>
                    </div>
                </div>

                <div class="my-5">
                    <div class="tw-form-group w-full">
                        <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                            <div class="w-full lg:w-1/4 md:w-1/4">
                                <label for="attachmentFile" class="tw-form-label">Attachment</label>
                                <span class="font-semibold text-xs text-gray-700">(PDF only)</span>
                            </div>
                            <div class="mb-2 w-full lg:w-1/2 md:w-1/2">
                                <input type="file" wire:model="attachmentFile" id="attachmentFile" class="tw-form-control w-full">
                                @if ($existingAttachmentPath)
                                    <p class="text-xs"><a href="{{ $existingAttachmentPath }}" target="_blank">Click to Open (current attachment)</a></p>
                                @endif
                                @error('attachmentFile') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3 w-full lg:w-1/4 noticeborad-background relative" style="max-width: 300px;">
                <div class="mobile-frame"></div>
                <div class="">
                    <div class="noticeboard-content" style="background-image: url('{{ $backgroundImageUrl }}'); background-size: 100% 100%;"></div>
                    <div class="px-4 py-2" style="position: absolute; top: 68px; left: 38px;">
                        <p class="font-bold text-xl mb-2" style="max-width: 190px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $title !== '' ? $title : 'Title' }}</p>
                        @if ($description !== '')
                            <div class="text-gray-700 text-base" style="max-width: 190px; height: 4.5rem; overflow: hidden; text-overflow: ellipsis; font-size: 12px;">{!! \Purify::clean($description) !!}</div>
                        @else
                            <p class="text-gray-700 text-base">Description</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">{{ $noticeId ? 'Update' : 'Submit' }}</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>

    @if ($showAddImageModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Add new background image</h2>
                        <button type="button" class="modal-default-button text-xl" wire:click="closeAddImageModal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <label for="newBackgroundImage" class="tw-form-label">Background Image</label>
                        <input type="file" wire:model="newBackgroundImage" id="newBackgroundImage" class="tw-form-control w-full">
                        @error('newBackgroundImage') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                        <div class="flex items-center mt-3">
                            <button type="button" wire:click="addBackgroundImage" class="btn btn-submit blue-bg text-white rounded px-3 py-1 cursor-pointer text-sm font-medium">Update</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($showImageGallery)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33); max-height: 550px; overflow: auto;">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Background images</h2>
                        <button type="button" class="modal-default-button text-xl" wire:click="closeGallery">&times;</button>
                    </div>
                    <div class="modal-body">
                        <ul class="list-reset py-3 flex flex-wrap">
                            @foreach ($backgroundOptions as $image)
                                <li class="m-1">
                                    <a href="#" wire:click.prevent="selectBackground({{ $image->id }}, '{{ $image->AttachmentPath }}')" class="w-full">
                                        <div class="w-full {{ $backgroundId == $image->id ? 'active' : '' }}">
                                            <img src="{{ $image->AttachmentPath }}" class="w-20 h-20 rounded">
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
