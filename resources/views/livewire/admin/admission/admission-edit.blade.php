<div class="bg-white shadow px-4 py-3">
    <form wire:submit.prevent="save">
        <div class="flex flex-col lg:flex-row md:flex-row items-end">
            <div class="w-full lg:w-1/3 md:w-1/3">
                <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                    <div class="lg:mr-8 md:mr-8">
                        <div class="mb-2">
                            <label for="applicationStatus" class="tw-form-label">Application Status</label>
                        </div>
                        <div class="mb-2">
                            <select id="applicationStatus" wire:model.live="applicationStatus" class="tw-form-control w-full">
                                <option value="" disabled>Application Status</option>
                                <option value="Draft">Draft</option>
                                <option value="Pending">Pending</option>
                                <option value="Rejected">Rejected</option>
                                <option value="Approved">Approved</option>
                            </select>
                        </div>
                        @error('applicationStatus') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                @if ($applicationStatus === 'Approved')
                    <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                        <div class="lg:mr-8 md:mr-8">
                            <div class="mb-2">
                                <label for="sectionId" class="tw-form-label">Section</label>
                            </div>
                            <div class="mb-2">
                                <select id="sectionId" wire:model="sectionId" class="tw-form-control w-full">
                                    <option value="" disabled>Select Section</option>
                                    @foreach ($sectionOptions as $section)
                                        <option value="{{ $section['id'] }}">{{ $section['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('sectionId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    @if ($gfeeEnabled)
                        <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                            <div class="lg:mr-8 md:mr-8">
                                <div class="mb-2">
                                    <label for="feeGroupId" class="tw-form-label">Fee Type</label>
                                </div>
                                <div class="mb-2">
                                    <select id="feeGroupId" wire:model="feeGroupId" class="tw-form-control w-full">
                                        <option value="" disabled>Select Fee Type</option>
                                        @foreach ($feeOptions as $fee)
                                            <option value="{{ $fee->id }}">{{ $fee->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('feeGroupId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="tw-form-group w-full lg:w-3/4 md:w-3/4">
                            <div class="lg:mr-8 md:mr-8">
                                <div class="mb-2">
                                    <label for="paymentStatus" class="tw-form-label">Admission Fee</label>
                                </div>
                                <div class="mb-2">
                                    <select id="paymentStatus" wire:model="paymentStatus" class="tw-form-control w-full">
                                        <option value="" disabled>Payment Status</option>
                                        <option value="paid">Paid</option>
                                        <option value="not_paid">Not Paid</option>
                                    </select>
                                </div>
                                @error('paymentStatus') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>
</div>
