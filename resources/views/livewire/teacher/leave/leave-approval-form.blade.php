<div>
    <div class="flex">
        <table class="w-3/4">
            <tbody>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">Teacher Name</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $teacherName }}</p></td>
                </tr>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">From Date</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $fromDate }}</p></td>
                </tr>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">To Date</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $toDate }}</p></td>
                </tr>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">Reason</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $reason }}</p></td>
                </tr>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">Remarks</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $remarks ?? '--' }}</p></td>
                </tr>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">Session</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $session }}</p></td>
                </tr>
                <tr class="border-b">
                    <td class="py-3 px-2"><p class="font-semibold text-xs">Leave Type</p></td>
                    <td class="py-3 px-10"><p class="text-xs">{{ $leaveType }}</p></td>
                </tr>
            </tbody>
        </table>
    </div>

    <form wire:submit.prevent="save">
        <div class="flex">
            <div class="tw-form-group w-1/2">
                <div class="lg:mr-8 md:mr-8">
                    <div class="mb-2">
                        <label for="comments" class="tw-form-label">Comments</label>
                    </div>
                    <div class="mb-2">
                        <textarea id="comments" wire:model="comments" class="tw-form-control w-full" rows="3" placeholder="Enter Comments"></textarea>
                    </div>
                    @error('comments') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="my-6">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn btn-submit blue-bg text-white rounded px-3 py-1 mr-3 text-sm font-medium">Submit</button>
            <a href="{{ url()->current() }}" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 mr-3 text-sm font-medium">Reset</a>
        </div>
    </form>
</div>
