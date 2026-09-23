<div class="bg-white shadow my-5">
    <ul class="list-reset flex text-xs profile-tab flex-wrap">
        <li class="px-2 mx-3 py-3 {{ $activeTab === 'description' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('description')">Description</a>
        </li>
        <li class="px-2 mx-3 py-3 {{ $activeTab === 'photos' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('photos')">Photos</a>
        </li>
        <li class="px-2 mx-3 py-3 {{ $activeTab === 'notes' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('notes')">Notes</a>
        </li>
        <li class="px-2 mx-3 py-3 {{ $activeTab === 'additional-info' ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium" wire:click.prevent="setTab('additional-info')">Additional Info</a>
        </li>
    </ul>

    @if($activeTab === 'description')
        <div class="px-3 overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <p class="text-sm text-gray-800 leading-loose">{{ $event->description ?: 'No description added.' }}</p>
        </div>
    @endif

    @if($activeTab === 'photos')
        <div class="px-3 overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <div class="max-w-3xl">
                <h2 class="text-lg font-semibold text-gray-700 mb-4 italic">Upload Event Photos</h2>

                <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
                    <input type="file" wire:model="newPhotos" multiple accept="image/*" class="tw-form-control w-full">
                    <div wire:loading wire:target="newPhotos" class="text-xs text-gray-500 mt-1">Uploading...</div>
                    @error('newPhotos') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    @error('newPhotos.*') <span class="text-red-500 text-xs font-semibold block">{{ $message }}</span> @enderror

                    @if(count($newPhotos))
                        <div class="flex flex-wrap gap-2 mt-3">
                            @foreach($newPhotos as $photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="w-16 h-16 object-cover border rounded">
                            @endforeach
                        </div>
                    @endif
                </div>

                <button type="button" wire:click="uploadPhotos" wire:loading.attr="disabled" wire:target="uploadPhotos" class="mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md transition disabled:opacity-50">
                    Submit
                </button>
            </div>

            <div class="mt-8">
                <h2 class="text-gray-700 text-lg font-semibold italic">Photos ({{ count($photos) }})</h2>

                @if(count($photos))
                    <div class="flex flex-wrap gap-3 mt-4">
                        @foreach($photos as $index => $photo)
                            <img
                                src="{{ $photo->FullPath }}"
                                wire:key="photo-{{ $photo->id }}"
                                wire:click="openLightbox({{ $index }})"
                                class="w-32 h-32 object-cover border border-gray-300 p-1 cursor-pointer hover:opacity-80 transition"
                            >
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-500 mt-2">No photos added</p>
                @endif
            </div>

            @if($showLightbox && count($photos))
                <div class="fixed inset-0 bg-black bg-opacity-90 z-50 flex items-center justify-center" wire:click.self="closeLightbox">
                    <button type="button" wire:click="closeLightbox" class="absolute top-6 right-8 text-white text-4xl z-50">&times;</button>

                    @if($lightboxIndex > 0)
                        <button type="button" wire:click="openLightbox({{ $lightboxIndex - 1 }})" class="absolute left-4 text-white text-4xl">&#8249;</button>
                    @endif

                    <img src="{{ $photos[$lightboxIndex]->FullPath }}" class="max-h-full max-w-full object-contain p-6">

                    @if($lightboxIndex < count($photos) - 1)
                        <button type="button" wire:click="openLightbox({{ $lightboxIndex + 1 }})" class="absolute right-4 text-white text-4xl">&#8250;</button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if($activeTab === 'notes')
        <div class="px-3 overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3">
            <div class="flex flex-col lg:flex-row md:flex-row py-4">
                <div class="w-full lg:w-1/2 md:w-1/2">
                    <div class="notes-content">
                        <ul>
                            @forelse($notes as $note)
                                <li class="task_item px-4 py-2 mb-2 bg-gray-200 border-b-1 flex" wire:key="note-{{ $note->id }}">
                                    <div class="flex w-full">
                                        <div class="flex-1 flex flex-col">
                                            <div class="task_item_title" style="cursor: pointer;" wire:click="editNote({{ $note->id }})">{{ $note->notes }}</div>
                                            <p class="date text-xs text-gray-500">{{ $note->created_at?->format('d M Y, H:i') }}</p>
                                        </div>
                                        <div class="delete" style="cursor: pointer;" wire:click="deleteNote({{ $note->id }})" wire:confirm="Are you sure to delete note?">&times;</div>
                                    </div>
                                </li>
                            @empty
                                <li class="emptyList text-sm text-gray-700">No notes added</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                <div class="w-full lg:w-1/2 md:w-1/2 lg:mx-4 md:mx-4 my-3 lg:my-0 md:my-0">
                    <div class="form-group">
                        <textarea rows="5" cols="50" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-0" wire:model="noteText" placeholder="Add a note"></textarea>
                        @error('noteText') <p class="text-red-500 text-xs my-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="saveNote" wire:loading.attr="disabled" wire:target="saveNote" class="btn btn-primary submit-btn">{{ $editingNoteId ? 'Update' : 'Submit' }}</button>
                        @if($editingNoteId)
                            <button type="button" wire:click="cancelEditNote" class="mx-2 text-sm text-gray-600">Cancel</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($activeTab === 'additional-info')
        @livewire('custom-fields.show-all-custom-fields', [
            'entityType' => 'event',
            'entityId' => $event->id,
            'schoolId' => $event->school_id,
        ], key('event-'.$event->id.'-custom-fields'))
    @endif
</div>
