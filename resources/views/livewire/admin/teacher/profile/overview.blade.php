<div class="px-3">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-x-6 gap-y-4 text-xs">
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Age</p>
            <p class="font-semibold text-gray-700">{{ $details['age'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Marital Status</p>
            <p class="font-semibold text-gray-700 capitalize">{{ $details['marital_status'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Joining Date</p>
            <p class="font-semibold text-gray-700">{{ $details['joining_date'] ?? '' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Designation</p>
            <p class="font-semibold text-gray-700">{{ $details['details']['designation_name'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Sub Designation</p>
            <p class="font-semibold text-gray-700">{{ $details['details']['sub_designation'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Employee ID</p>
            <p class="font-semibold text-gray-700">{{ $details['details']['employee_id'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Library Card Number</p>
            <p class="font-semibold text-gray-700">{{ $details['librarycard_number'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Job Type</p>
            <p class="font-semibold text-gray-700">{{ $details['details']['job_type'] ?? '--' }}</p>
        </div>
        <div>
            <p class="uppercase text-gray-400" style="font-size:10px;">Interested In</p>
            <p class="font-semibold text-gray-700">{{ $details['details']['interested_in'] ?? '--' }}</p>
        </div>
    </div>
</div>
