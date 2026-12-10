<div class="relative">
    @if (session()->has('success'))
        <div class="alert alert-success mt-2">{{ session('success') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger mt-2">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between my-3">
        <h1 class="admin-h1 mb-3 font-bold font-exo">Students ( {{ $totalStudentCount }} )</h1>

        <div class="relative flex items-center">
            <a href="{{ url('/admin/student/add') }}" class="no-underline text-white px-4 my-3 mx-1 flex items-center custom-green py-1 justify-center">
                <span class="mx-1 text-sm font-semibold">+ Add Student</span>
            </a>

            <div class="relative">
                <button type="button" class="action-menu-toggle bg-gray-100 hover:bg-gray-200 rounded-full w-9 h-9 flex items-center justify-center" aria-label="More actions">
                    <i class="fa-solid fa-ellipsis-vertical text-gray-600"></i>
                </button>
                <ul class="action-menu-dropdown hidden list-reset absolute right-0 top-full mt-1 w-44 bg-white shadow-lg rounded z-20 py-1">
                    <li>
                        <button type="button" wire:click="openExportModal" class="w-full text-left no-underline flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fa-solid fa-file-export w-4 text-center mr-2 text-gray-500"></i> Export
                        </button>
                    </li>
                    <li>
                        <a href="{{ url('/admin/import') }}" class="no-underline flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fa-solid fa-file-import w-4 text-center mr-2 text-gray-500"></i> Import
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 my-2">
        <button type="button" wire:click="$toggle('showFilters')" class="text-sm font-semibold border rounded px-3 py-2 flex items-center gap-2 {{ $showFilters ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-50' }}">
            <i class="fa-solid fa-filter"></i> Filter
        </button>

        <select wire:model.live="standard" class="tw-form-control">
            <option value="">All Class</option>
            @foreach ($standardLinks as $standardLink)
                <option value="{{ $standardLink->id }}">{{ $standardLink->standard_section }}</option>
            @endforeach
        </select>
    </div>

    @if ($showFilters)
    <div class="bg-white shadow px-4 py-3 my-3">
        <div class="flex justify-between items-center mb-2">
            <h3 class="text-sm font-semibold text-gray-700">Filter</h3>
            <button type="button" wire:click="$toggle('showFilters')" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Hide filter">&times;</button>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="tw-form-label text-xs">First Name</label>
                <input type="text" wire:model.live.debounce.400ms="firstname" class="tw-form-control" placeholder="First Name">
            </div>
            <div>
                <label class="tw-form-label text-xs">Last Name</label>
                <input type="text" wire:model.live.debounce.400ms="lastname" class="tw-form-control" placeholder="Last Name">
            </div>
            <div>
                <label class="tw-form-label text-xs">Mobile No</label>
                <input type="text" wire:model.live.debounce.400ms="mobileNo" class="tw-form-control" placeholder="Mobile No">
            </div>
            <div>
                <label class="tw-form-label text-xs">Email</label>
                <input type="text" wire:model.live.debounce.400ms="email" class="tw-form-control" placeholder="Email">
            </div>
            <div>
                <label class="tw-form-label text-xs">Admission Number</label>
                <input type="text" wire:model.live.debounce.400ms="admissionNumber" class="tw-form-control" placeholder="Admission Number">
            </div>
            <div>
                <label class="tw-form-label text-xs">Status</label>
                <select wire:model.live="statusFilter" class="tw-form-control">
                    <option value="">All</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div>
                <label class="tw-form-label text-xs">Tag</label>
                <select wire:model.live="tag" class="tw-form-control">
                    <option value="">All</option>
                    @foreach ($tags as $tagOption)
                        <option value="{{ $tagOption->tag_name }}">{{ $tagOption->tag_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="tw-form-label text-xs">Gender</label>
                <select wire:model.live="gender" class="tw-form-control">
                    <option value="">All</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
            </div>
            <div>
                <label class="tw-form-label text-xs">Blood Group</label>
                <select wire:model.live="bloodGroup" class="tw-form-control">
                    <option value="">All</option>
                    @foreach ($bloodGroups as $bloodGroupOption)
                        <option value="{{ $bloodGroupOption['num'] }}">{{ $bloodGroupOption['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="tw-form-label text-xs">Transport</label>
                <select wire:model.live="transport" class="tw-form-control">
                    <option value="">All</option>
                    @foreach ($transports as $transportOption)
                        <option value="{{ $transportOption['id'] }}">{{ $transportOption['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="tw-form-label text-xs">Caste</label>
                <select wire:model.live="caste" class="tw-form-control">
                    <option value="">All</option>
                    @foreach ($castes as $casteOption)
                        <option value="{{ $casteOption['id'] }}">{{ $casteOption['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="tw-form-label text-xs">Birthday</label>
                <select wire:model.live="dateOfBirthMonth" class="tw-form-control">
                    <option value="">Month</option>
                    @foreach (['01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April', '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August', '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'] as $monthId => $monthName)
                        <option value="{{ $monthId }}">{{ $monthName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="button" wire:click="resetFilters" class="text-sm border bg-gray-100 text-grey-darkest py-2 px-4">Reset</button>
            </div>
        </div>
    </div>
    @endif

    <div class="flex flex-wrap items-center gap-2 my-3">
        @foreach (range('A', 'Z') as $letter)
            <button
                type="button"
                wire:click="setAlphabet('{{ $letter }}')"
                class="w-8 h-8 text-sm font-semibold rounded {{ $alphabet === $letter ? 'bg-red-600 text-white' : 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50' }}"
            >{{ $letter }}</button>
        @endforeach
        <button type="button" wire:click="clearAll" class="ml-2 text-sm border rounded px-3 py-1 bg-white text-gray-700 hover:bg-gray-50">CLEAR ALL</button>
    </div>

    <div class="flex flex-wrap items-center gap-3 my-3 text-sm">
        <span>{{ count($selected) }} students selected</span>
        <span class="text-gray-300">|</span>
        <button type="button" wire:click="selectAll" class="text-blue-600 font-semibold hover:underline">Select All</button>
        <span class="text-gray-300">|</span>
        <button type="button" wire:click="selectNone" class="text-blue-600 font-semibold hover:underline">Select None</button>
    </div>

    @if (count($selected) > 0)
        <div class="flex flex-wrap gap-2 my-3">
            <button type="button" wire:click="openTagModal" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded">Add Tag</button>
            <button type="button" wire:click="openMessageModal" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded">Send Message</button>
            <button type="button" wire:click="openShiftModal" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded">Shift</button>
            <button type="button" wire:click="openGroupModal" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded">Add Group</button>
            @if ($feesEnabled)
                <button type="button" wire:click="openFeesModal" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded">Add Fees Details</button>
            @endif
        </div>
    @endif

    <div class="flex flex-wrap -mx-1">
        @forelse ($students as $student)
            @php
                $profile = $student->userprofile;
                $standardLink = optional($student->studentAcademicLatest)->standardLink;
                $isSelected = in_array((string) $student->id, $selected, true);
            @endphp
            <div class="w-full lg:w-1/4 md:w-1/2 my-2 relative px-1">
                <div class="flex justify-between member-list {{ $isSelected ? 'student_selected' : '' }}">
                    @if ($student->status === 'active')
                        <div class="flex items-center student_select">
                            <input type="checkbox" wire:model.live="selected" value="{{ $student->id }}" id="student-check-{{ $student->id }}">
                            <label for="student-check-{{ $student->id }}"></label>
                        </div>
                    @endif
                    <a class="flex p-2 w-full no-underline {{ $student->status === 'active' ? 'active' : 'bg-red-300' }}" href="{{ url('/admin/student/show/'.$student->name) }}">
                        <img src="{{ optional($profile)->AvatarPath }}" class="w-16 h-16">
                        <div class="px-2">
                            <h2 class="font-bold text-base text-gray-700">{{ $student->FullName }}</h2>
                            <p class="text-gray-700">{{ optional($standardLink)->standard_section }}</p>
                            @if ($dateOfBirthMonth && optional($profile)->date_of_birth)
                                <p class="text-gray-700">{{ \Carbon\Carbon::parse($profile->date_of_birth)->format('d M Y') }}</p>
                            @endif
                        </div>
                    </a>
                </div>
            </div>
        @empty
            <div class="w-full my-6">
                <p class="font-semibold text-s" style="text-align: center">No Records Found</p>
            </div>
        @endforelse
    </div>

    <div class="mt-3">
        {{ $students->links() }}
    </div>

    {{-- Add Tag modal --}}
    @if ($showTagModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Add Tag</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeTagModal">&times;</button>
                    </div>
                    <div class="modal-body my-3">
                        <label class="tw-form-label"><h6 class="text-sm font-bold mb-2">Tag Name</h6></label>
                        <input type="text" wire:model="tagName" list="student-tag-options" placeholder="Pick an existing tag or type a new one" class="tw-form-control w-full my-1 py-2">
                        <datalist id="student-tag-options">
                            @foreach ($tags as $tagOption)
                                <option value="{{ $tagOption->tag_name }}"></option>
                            @endforeach
                        </datalist>
                        @error('tagName') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="submitTag" class="btn btn-primary submit-btn">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Send Message modal --}}
    @if ($showMessageModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-2xl px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <i class="fa-solid fa-paper-plane text-blue-600 text-lg"></i>
                            </div>
                            <div>
                                <h2 class="text-2xl font-bold text-gray-800">Send Message</h2>
                                <p class="text-sm text-gray-600">To {{ count($selected) }} selected student(s)' parents</p>
                            </div>
                        </div>
                        <button type="button" class="text-gray-400 hover:text-gray-600 text-3xl leading-none" wire:click="closeMessageModal">&times;</button>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 uppercase">Subject</label>
                            <input type="text" wire:model="subject" placeholder="Enter subject" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                            @error('subject') <span class="text-red-500 text-xs font-semibold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 uppercase">Message</label>
                            <textarea wire:model="message" placeholder="Type your message..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500" rows="8"></textarea>
                            @error('message') <span class="text-red-500 text-xs font-semibold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="border border-gray-200 rounded-lg p-4">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" wire:model.live="sendLater" class="mt-1">
                                <div>
                                    <span class="text-sm font-semibold text-gray-700">Send later</span>
                                    <p class="text-xs text-gray-600 mt-1">Schedule delivery for a specific date and time instead of sending now.</p>
                                </div>
                            </label>
                        </div>

                        @if ($sendLater)
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2 uppercase">Date & Time</label>
                                <input type="datetime-local" wire:model="executedAt" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                @error('executedAt') <span class="text-red-500 text-xs font-semibold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="flex gap-3 pt-4">
                            <button type="button" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition" wire:click="closeMessageModal">
                                Cancel
                            </button>
                            <button type="button" class="px-6 py-2 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition flex items-center gap-2" wire:click="sendMessage" wire:loading.attr="disabled" wire:target="sendMessage">
                                <i class="fa-solid fa-paper-plane"></i> Send Message
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Shift modal --}}
    @if ($showShiftModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Shift Students</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeShiftModal">&times;</button>
                    </div>
                    <div class="modal-body my-3">
                        <p class="text-sm text-gray-600 mb-3">Shifting {{ count($selected) }} student(s) to:</p>
                        <select wire:model="shiftStandard" class="tw-form-control w-full">
                            <option value="">Select Class</option>
                            @foreach ($standardLinks as $standardLink)
                                <option value="{{ $standardLink->id }}">{{ $standardLink->standard_section }}</option>
                            @endforeach
                        </select>
                        @error('shiftStandard') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror

                        <div class="mt-4 space-y-2 text-sm text-gray-700">
                            <label class="flex items-start gap-2">
                                <input type="checkbox" wire:model="shiftAckScope" class="mt-1">
                                <span>I understand this will shift every currently selected student.</span>
                            </label>
                            <label class="flex items-start gap-2">
                                <input type="checkbox" wire:model="shiftAckRecords" class="mt-1">
                                <span>I understand academic records will be updated for the current academic year.</span>
                            </label>
                            <label class="flex items-start gap-2">
                                <input type="checkbox" wire:model="shiftAckIrreversible" class="mt-1">
                                <span>I understand this action cannot be undone from this screen.</span>
                            </label>
                        </div>
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="submitShift" wire:loading.attr="disabled" wire:target="submitShift" class="btn btn-primary submit-btn">Shift</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Add Group modal --}}
    @if ($showGroupModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33);">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Add to Group</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeGroupModal">&times;</button>
                    </div>
                    <div class="modal-body my-3">
                        <select wire:model="groupId" class="tw-form-control w-full">
                            <option value="">Select Group</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}">{{ $group->group_name }}</option>
                            @endforeach
                        </select>
                        @error('groupId') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="submitGroup" class="btn btn-primary submit-btn">Add</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Add Fees Details modal --}}
    @if ($showFeesModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-xl px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33); max-height: 600px; overflow: auto;">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Add Fees Details</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeFeesModal">&times;</button>
                    </div>
                    <div class="modal-body my-3">
                        @error('feeId') <span class="text-red-500 text-xs font-semibold block mb-2">{{ $message }}</span> @enderror
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left px-2 py-2"></th>
                                    <th class="text-left px-2 py-2">Fee Name</th>
                                    <th class="text-left px-2 py-2">Class</th>
                                    <th class="text-left px-2 py-2">Term</th>
                                    <th class="text-left px-2 py-2">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($fees as $fee)
                                    <tr class="border-b">
                                        <td class="px-2 py-2"><input type="radio" wire:model="feeId" value="{{ $fee->id }}"></td>
                                        <td class="px-2 py-2">{{ $fee->name }}</td>
                                        <td class="px-2 py-2">{{ $fee->standardLink_id === null ? 'All Classes' : optional($fee->standardLink)->StandardSection }}</td>
                                        <td class="px-2 py-2">{{ $fee->term ?: '-' }}</td>
                                        <td class="px-2 py-2">{{ $fee->amount }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-2 py-3 text-center text-gray-500">No fees found for this class</td></tr>
                                @endforelse
                            </tbody>
                        </table>

                        <div class="mt-4">
                            <label class="tw-form-label text-xs">Paid On</label>
                            <input type="date" wire:model="paidOn" class="tw-form-control w-full">
                            @error('paidOn') <span class="text-red-500 text-xs font-semibold">{{ $message }}</span> @enderror
                        </div>
                        <label class="flex items-center gap-2 mt-3 text-sm">
                            <input type="checkbox" wire:model="notifyParent">
                            <span>Notify Parent</span>
                        </label>
                    </div>
                    <div class="my-6">
                        <button type="button" wire:click="submitFees" wire:loading.attr="disabled" wire:target="submitFees" class="btn btn-primary submit-btn">Submit</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Export modal --}}
    @if ($showExportModal)
        <div class="modal modal-mask" style="position: fixed; z-index: 9998; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,.5); display: table;">
            <div class="modal-wrapper px-4" style="display: table-cell; vertical-align: middle;">
                <div class="modal-container w-full max-w-md px-8 mx-auto" style="margin: 0 auto; padding: 20px 30px; background-color: #fff; border-radius: 2px; box-shadow: 0 2px 8px rgba(0,0,0,.33); max-height: 550px; overflow: auto;">
                    <div class="modal-header flex justify-between items-center">
                        <h2>Custom Export</h2>
                        <button type="button" class="modal-default-button text-2xl py-1" wire:click="closeExportModal">&times;</button>
                    </div>
                    <div class="modal-body my-3">
                        <label class="flex items-center gap-2 mb-2">
                            <input type="checkbox" wire:click="toggleAllExportColumns($event.target.checked)" @checked(count($exportColumns) === count($exportableColumns) + count($exportableCustomFieldColumns))>
                            <span class="font-semibold">Check All</span>
                        </label>
                        @foreach ($exportableColumns as $columnKey => $columnLabel)
                            <label class="flex items-center gap-2 py-1">
                                <input type="checkbox" wire:model="exportColumns" value="{{ $columnKey }}">
                                <span>{{ $columnLabel }}</span>
                            </label>
                        @endforeach

                        @if (count($exportableCustomFieldColumns) > 0)
                            <p class="font-semibold text-sm text-gray-700 mt-3 pt-3 border-t border-gray-200">Additional Info</p>
                            @foreach ($exportableCustomFieldColumns as $columnKey => $columnLabel)
                                <label class="flex items-center gap-2 py-1">
                                    <input type="checkbox" wire:model="exportColumns" value="{{ $columnKey }}">
                                    <span>{{ $columnLabel }}</span>
                                </label>
                            @endforeach
                        @endif
                    </div>
                    <div class="my-6 flex gap-2">
                        <button type="button" wire:click="submitExport" class="btn btn-submit blue-bg text-white rounded px-3 py-1 text-sm font-medium">Submit</button>
                        <button type="button" wire:click="closeExportModal" class="btn btn-reset bg-gray-100 text-gray-700 border rounded px-3 py-1 text-sm font-medium">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
