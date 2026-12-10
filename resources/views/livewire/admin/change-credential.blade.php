<div>
    <div class="flex flex-wrap lg:flex-row justify-between">
        <div class="flex items-center">
            <a href="#" wire:click.prevent="openModal" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center">
                <span class="mx-1 text-sm font-semibold">Credentials</span>
            </a>
        </div>
    </div>

    @if($showModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5);">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Change Credentials</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeModal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4">
                                <label for="email" class="tw-form-label">Email</label>
                            </div>
                            <div class="my-2 w-full lg:w-3/4">
                                <input type="text" wire:model="email" id="email" class="tw-form-control w-full">
                                @error('email') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-body">
                        <div class="flex items-center">
                            <div class="w-full lg:w-1/4">
                                <label for="mobile_no" class="tw-form-label">Mobile Number</label>
                            </div>
                            <div class="my-2 w-full lg:w-3/4">
                                <input type="text" wire:model="mobile_no" id="mobile_no" class="tw-form-control w-full" placeholder="Mobile Number">
                                @error('mobile_no') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="my-6">
                        <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
