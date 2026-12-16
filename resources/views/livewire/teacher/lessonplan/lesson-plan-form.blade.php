<div>
    <ul class="list-reset flex text-xs profile-tab flex-wrap">
        <li class="px-2 mx-1 lg:mx-3 py-2 {{ $currentStep === 1 ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium">Step 1</a>
        </li>
        <li class="px-2 mx-1 lg:mx-3 py-2 {{ $currentStep === 2 ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium">Step 2</a>
        </li>
        <li class="px-2 mx-1 lg:mx-3 py-2 {{ $currentStep === 3 ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium">Step 3</a>
        </li>
        <li class="px-2 mx-1 lg:mx-3 py-2 {{ $currentStep === 4 ? 'active' : '' }}">
            <a href="#" class="text-gray-700 font-medium">Step 4</a>
        </li>
    </ul>

    {{-- Step 1 --}}
    <div class="px-3 py-3 bg-white shadow {{ $currentStep === 1 ? 'block' : 'hidden' }}">
        @if ($lessonPlanId === null)
            <div class="flex flex-col lg:flex-row md:flex-row">
                <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2"><label class="tw-form-label">Class<span class="text-red-500">*</span></label></div>
                        <div class="mb-2">
                            <select wire:model.live="standardLinkId" class="tw-form-control w-full">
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
                        <div class="mb-2"><label class="tw-form-label">Subject<span class="text-red-500">*</span></label></div>
                        <div class="mb-2">
                            <select wire:model="subjectId" class="tw-form-control w-full">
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
            <div class="tw-form-group w-full lg:w-1/3 md:w-1/3">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Unit Number<span class="text-red-500">*</span></label></div>
                    <div class="mb-2"><input type="text" wire:model="unitNo" class="tw-form-control w-full" placeholder="Unit Number"></div>
                    @error('unitNo') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="tw-form-group w-full lg:w-1/3 md:w-1/3">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Unit Name<span class="text-red-500">*</span></label></div>
                    <div class="mb-2"><input type="text" wire:model="unitName" class="tw-form-control w-full" placeholder="Unit Name"></div>
                    @error('unitName') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="tw-form-group w-full lg:w-1/3 md:w-1/3">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Duration ( In Minutes )<span class="text-red-500">*</span></label></div>
                    <div class="mb-2"><input type="text" wire:model="durationMinutes" class="tw-form-control w-full" placeholder="Duration In Minutes"></div>
                    @error('durationMinutes') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Title<span class="text-red-500">*</span></label></div>
                    <div class="mb-2"><input type="text" wire:model="title" class="tw-form-control w-full" placeholder="Title"></div>
                    @error('title') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Unit Breakdown<span class="text-red-500">*</span></label></div>
                    <div class="mb-2"><textarea wire:model="description" rows="3" class="tw-form-control w-full" placeholder="Unit Breakdown"></textarea></div>
                    @error('description') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="button" wire:click="saveStep1" wire:loading.attr="disabled" wire:target="saveStep1" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Save &amp; Continue</button>
        </div>
    </div>

    {{-- Step 2 --}}
    <div class="px-3 py-3 bg-white shadow {{ $currentStep === 2 ? 'block' : 'hidden' }}">
        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Objective<span class="text-red-500">*</span></label></div>
                    <div class="mb-2" wire:ignore x-data x-init="renderQuillEditor($refs.objectiveEditor, @js($objective), (html) => $wire.set('objective', html, false))">
                        <div x-ref="objectiveEditor" style="min-height: 120px; background: #fff;"></div>
                    </div>
                    @error('objective') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Materials Required<span class="text-red-500">*</span></label></div>
                    <div class="mb-2" wire:ignore x-data x-init="renderQuillEditor($refs.materialsEditor, @js($materialsRequired), (html) => $wire.set('materialsRequired', html, false))">
                        <div x-ref="materialsEditor" style="min-height: 120px; background: #fff;"></div>
                    </div>
                    @error('materialsRequired') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Assessment<span class="text-red-500">*</span></label></div>
                    <div class="mb-2"><textarea wire:model="assessment" rows="3" class="tw-form-control w-full" placeholder="Enter Assessment"></textarea></div>
                    @error('assessment') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="button" wire:click="goToStep(1)" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Back</button>
            <button type="button" wire:click="saveStep2" wire:loading.attr="disabled" wire:target="saveStep2" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Save &amp; Continue</button>
            <button type="button" wire:click="goToStep(3)" class="btn btn-submit bg-yellow-500 text-white rounded px-3 py-1 mr-3 text-sm font-medium">Next</button>
        </div>
    </div>

    {{-- Step 3 --}}
    <div class="px-3 py-3 bg-white shadow {{ $currentStep === 3 ? 'block' : 'hidden' }}">
        <div class="tw-form-group w-full">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2"><label class="tw-form-label">Introduction<span class="text-red-500">*</span></label></div>
                <div class="mb-2" wire:ignore x-data x-init="renderQuillEditor($refs.introductionEditor, @js($introduction), (html) => $wire.set('introduction', html, false))">
                    <div x-ref="introductionEditor" style="min-height: 120px; background: #fff;"></div>
                </div>
                @error('introduction') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2"><label class="tw-form-label">Procedure<span class="text-red-500">*</span></label></div>
                <div class="mb-2" wire:ignore x-data x-init="renderQuillEditor($refs.procedureEditor, @js($procedure), (html) => $wire.set('procedure', html, false))">
                    <div x-ref="procedureEditor" style="min-height: 120px; background: #fff;"></div>
                </div>
                @error('procedure') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="tw-form-group w-full">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2"><label class="tw-form-label">Conclusion<span class="text-red-500">*</span></label></div>
                <div class="mb-2" wire:ignore x-data x-init="renderQuillEditor($refs.conclusionEditor, @js($conclusion), (html) => $wire.set('conclusion', html, false))">
                    <div x-ref="conclusionEditor" style="min-height: 120px; background: #fff;"></div>
                </div>
                @error('conclusion') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="my-6">
            <button type="button" wire:click="goToStep(2)" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Back</button>
            <button type="button" wire:click="saveStep3" wire:loading.attr="disabled" wire:target="saveStep3" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Save &amp; Continue</button>
            <button type="button" wire:click="goToStep(4)" class="btn btn-submit bg-yellow-500 text-white rounded px-3 py-1 mr-3 text-sm font-medium">Next</button>
        </div>
    </div>

    {{-- Step 4 --}}
    <div class="px-3 py-3 bg-white shadow {{ $currentStep === 4 ? 'block' : 'hidden' }}">
        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Modification</label></div>
                    <div class="mb-2"><textarea wire:model="modification" rows="3" class="tw-form-control w-full" placeholder="Enter Modification"></textarea></div>
                    @error('modification') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>
        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label class="tw-form-label">Notes</label></div>
                    <div class="mb-2"><textarea wire:model="notes" rows="3" class="tw-form-control w-full" placeholder="Enter Notes"></textarea></div>
                    @error('notes') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="button" wire:click="goToStep(3)" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Back</button>
            <button type="button" wire:click="saveStep4" wire:loading.attr="disabled" wire:target="saveStep4" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
        </div>
    </div>
</div>
