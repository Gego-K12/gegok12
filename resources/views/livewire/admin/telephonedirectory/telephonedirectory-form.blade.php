<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="name" class="tw-form-label">Name<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <input type="text" id="name" wire:model="name" class="tw-form-control w-full">
                        @error('name') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="designation" class="tw-form-label">Designation<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <input type="text" id="designation" wire:model="designation" class="tw-form-control w-full">
                        @error('designation') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-5">
            <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                <div class="lg:mr-8 md:mr-8 flex flex-col lg:flex-row md:flex-row lg:items-center md:items-center w-full">
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <label for="phoneNumber" class="tw-form-label">Phone Number<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2 w-full lg:w-1/4 md:w-1/4">
                        <input type="text" id="phoneNumber" wire:model="phoneNumber" class="tw-form-control w-full">
                        @error('phoneNumber') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">{{ $entryId ? 'Update' : 'Submit' }}</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>
</div>
