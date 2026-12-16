<div>
    <div class="flex">
        <div class="tw-form-group w-1/2">
            <div class="lg:mr-8 md:mr-8">
                <div class="mb-2"><label class="tw-form-label">Status</label></div>
                <div class="mb-2"><input type="text" value="{{ $action }}" class="tw-form-control w-full" readonly></div>
            </div>
        </div>
    </div>

    <form wire:submit.prevent="save">
        <div class="flex">
            <div class="tw-form-group w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2"><label for="comments" class="tw-form-label">Comments</label></div>
                    <div class="mb-2">
                        <textarea id="comments" wire:model="comments" class="tw-form-control w-full" rows="3" placeholder="Enter Comments"></textarea>
                    </div>
                    @error('comments') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
        </div>
    </form>
</div>
