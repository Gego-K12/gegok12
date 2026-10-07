<div>
    @if (! $limitReached)
        <div class="bulletin shadow px-4 py-1 bg-white">
            <form wire:submit.prevent="save">
                <div class="my-5">
                    <div class="w-full lg:w-1/4">
                        <label for="name" class="tw-form-label">Magazine Name</label>
                    </div>
                    <div class="w-full lg:w-2/5 my-2">
                        <input type="text" class="tw-form-control w-full" placeholder="Enter name of Magazine" maxlength="15" id="name" wire:model.live="name">
                        <div class="text-gray-700 text-xs my-1" style="text-align: right">{{ 15 - strlen($name) }}/15</div>
                    </div>
                    @error('name') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>

                <div class="my-5">
                    <div class="w-full lg:w-1/4">
                        <label for="year" class="tw-form-label">Select Year</label>
                    </div>
                    <div class="my-2 w-full lg:w-2/5">
                        <select name="year" wire:model.live="year" id="year" class="tw-form-control w-full">
                            <option value="" disabled>Select Year</option>
                            @foreach ($yearOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('year') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="my-5">
                    <div class="w-full lg:w-1/4">
                        <label for="cover_image" class="tw-form-label">Upload Cover Image</label>
                    </div>
                    <div class="w-full lg:w-2/5 my-2">
                        <input type="file" wire:model="cover_image" id="cover_image" class="tw-form-control w-full">
                        @if ($cover_image)
                            <img src="{{ $cover_image->temporaryUrl() }}" class="w-20 h-20 object-cover rounded my-2" alt="Cover image preview">
                        @endif
                    </div>
                    @error('cover_image') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>

                <div class="my-5">
                    <div class="w-full lg:w-1/4">
                        <label for="bulletin_file" class="tw-form-label">Upload Magazine File</label>
                    </div>
                    <div class="w-full lg:w-2/5 my-2">
                        <input type="file" wire:model="bulletin_file" id="bulletin_file" class="tw-form-control w-full">
                    </div>
                    @error('bulletin_file') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>

                <div class="my-6">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Upload</button>
                    <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
                </div>
            </form>
        </div>
    @else
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">
            <p class="font-semibold">Magazine limit reached</p>
            <p class="text-sm">Please contact your administrator to increase the magazine limit.</p>
        </div>
    @endif
</div>
