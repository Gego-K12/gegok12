<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="fromDate" class="tw-form-label">From Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="date" id="fromDate" wire:model="fromDate" class="tw-form-control w-full">
                    </div>
                    @error('fromDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="toDate" class="tw-form-label">To Date<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <input type="date" id="toDate" wire:model="toDate" min="{{ $fromDate }}" class="tw-form-control w-full">
                    </div>
                    @error('toDate') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-col lg:flex-row md:flex-col">
            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="leaveTypeId" class="tw-form-label">Leave Type<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <select id="leaveTypeId" wire:model="leaveTypeId" class="tw-form-control w-full">
                            <option value="" disabled>Select Leave Type</option>
                            @foreach ($leaveTypeOptions as $leaveType)
                                <option value="{{ $leaveType['id'] }}">{{ $leaveType['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('leaveTypeId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            @if ($leaveId === null)
                <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2">
                            <label for="session" class="tw-form-label">Session<span class="text-red-500">*</span></label>
                        </div>
                        <div class="mb-2">
                            <select id="session" wire:model="session" class="tw-form-control w-full">
                                <option value="" disabled>Select Session</option>
                                <option value="day">Day</option>
                                <option value="forenoon">Forenoon</option>
                                <option value="afternoon">Afternoon</option>
                            </select>
                        </div>
                        @error('session') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-col lg:flex-row md:flex-row">
            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="reasonId" class="tw-form-label">Reason<span class="text-red-500">*</span></label>
                    </div>
                    <div class="mb-2">
                        <select id="reasonId" wire:model="reasonId" class="tw-form-control w-full">
                            <option value="" disabled>Select Reason</option>
                            @foreach ($reasonOptions as $reason)
                                <option value="{{ $reason['id'] }}">{{ $reason['title'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('reasonId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="tw-form-group w-full lg:w-1/2 md:w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="remarks" class="tw-form-label">Remarks</label>
                    </div>
                    <div class="mb-2">
                        <textarea id="remarks" wire:model="remarks" class="tw-form-control w-full" rows="3" placeholder="Enter Remarks"></textarea>
                    </div>
                    @error('remarks') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>
</div>
