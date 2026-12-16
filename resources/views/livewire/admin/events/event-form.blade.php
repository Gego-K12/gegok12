<div>
    @if($showModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5);">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33); max-height: 90vh; overflow-y: auto;">
                    <div class="modal-header flex justify-between items-center">
                        <h2>{{ $this->isEdit() ? 'Edit Event' : 'Add Event' }}</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeModal">&times;</button>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Title<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <input type="text" wire:model="title" placeholder="Add A Short, Clear Name" class="tw-form-control w-full">
                                @error('title') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Description<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <textarea wire:model="description" maxlength="100" class="tw-form-control w-full" placeholder="Description"></textarea>
                                @error('description') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Repeats?<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4 flex items-center">
                                <label class="text-sm flex items-center mr-4"><input type="radio" wire:model.live="repeats" value="0"><span class="mx-1">No</span></label>
                                <label class="text-sm flex items-center"><input type="radio" wire:model.live="repeats" value="1"><span class="mx-1">Yes</span></label>
                                @error('repeats') <span class="text-red-500 text-xs font-semibold ml-2">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if($repeats === '1')
                            <div class="flex items-center my-2">
                                <div class="w-full lg:w-1/4"><label class="tw-form-label">Every</label></div>
                                <div class="w-full lg:w-3/4 flex">
                                    <div class="w-2/5">
                                        <input type="number" min="1" wire:model="freq" class="tw-form-control w-full">
                                        @error('freq') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="w-3/5 ml-3">
                                        <select wire:model="freq_term" class="tw-form-control w-full">
                                            <option value="" disabled>Select</option>
                                            @foreach(\App\Livewire\Admin\Events\EventForm::FREQ_TERMS as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('freq_term') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if($select_type === 'class')
                        <div class="modal-body">
                            <div class="flex items-center">
                                <div class="w-full lg:w-1/4"><label class="tw-form-label">Class<span class="text-red-500">*</span></label></div>
                                <div class="w-full lg:w-3/4">
                                    <select wire:model="standard_id" class="tw-form-control w-full">
                                        <option value="" disabled>Select Class</option>
                                        @foreach($standardlist as $standard)
                                            <option value="{{ $standard['id'] }}">{{ $standard['standard_section'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('standard_id') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($select_type === 'alumni')
                        <div class="modal-body">
                            <div class="flex items-center">
                                <div class="w-full lg:w-1/4"><label class="tw-form-label">Batch</label></div>
                                <div class="w-full lg:w-3/4">
                                    <input type="number" wire:model="batch" placeholder="e.g. {{ date('Y') }}" class="tw-form-control w-full">
                                    @error('batch') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Location<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <input type="text" wire:model="location" placeholder="Include A Place Or Address" class="tw-form-control w-full">
                                @error('location') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Event Category<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <select wire:model="category" class="tw-form-control w-full">
                                    <option value="" disabled>Select Event Category</option>
                                    @foreach(\App\Livewire\Admin\Events\EventForm::CATEGORIES as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Organised By<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <input type="text" wire:model="organised_by" class="tw-form-control w-full" placeholder="Organised By">
                                @error('organised_by') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">Start Date<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <input type="datetime-local" wire:model="start_date" class="tw-form-control w-full">
                                @error('start_date') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4"><label class="tw-form-label">End Date<span class="text-red-500">*</span></label></div>
                            <div class="w-full lg:w-3/4">
                                <input type="datetime-local" wire:model="end_date" class="tw-form-control w-full">
                                @error('end_date') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    @if(count($customFields))
                        <h2 class="text-sm font-bold text-gray-700 uppercase mt-4 mb-2">Additional Info</h2>
                        @foreach($customFields as $field)
                            @include('livewire.admin.student.partials.custom-field', ['field' => $field])
                        @endforeach
                    @endif

                    <div class="my-6">
                        <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary submit-btn">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
