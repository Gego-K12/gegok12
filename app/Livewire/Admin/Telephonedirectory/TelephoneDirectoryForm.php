<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Telephonedirectory;

use App\Models\TelephoneDirectory;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class TelephoneDirectoryForm
 *
 * Livewire port of the admin Telephone Directory Add
 * (`/admin/phonenumber/add`) and Edit (`/admin/phonenumber/edit/{id}`)
 * Vue forms -- both handled here, mirroring the Add/Edit Class
 * (StandardLinkForm) convention used elsewhere in this app.
 */
class TelephoneDirectoryForm extends Component
{
    use Common, LogActivity;

    #[Locked]
    public ?int $entryId = null;

    public string $name = '';

    public string $designation = '';

    public string $phoneNumber = '';

    public function mount($id = null): void
    {
        if ($id) {
            $entry = TelephoneDirectory::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

            $this->entryId = $entry->id;
            $this->name = $entry->name;
            $this->designation = $entry->designation;
            $this->phoneNumber = $entry->phone_number;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'regex:/^[A-Za-z0-9_~\-!@#\$%\^&*.,:(\)\s]+$/'],
            'designation' => ['required', 'regex:/^[A-Za-z0-9_~\-!@#\$%\^&*.,:(\)\s]+$/'],
            'phoneNumber' => ['required', 'numeric', 'digits:10'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Name Is Required',
            'name.regex' => 'Enter Valid Name',
            'designation.required' => 'Designation Is Required',
            'designation.regex' => 'Enter Valid Designation',
            'phoneNumber.required' => 'Phone Number Is Required',
            'phoneNumber.numeric' => 'Phone Number Should Be Numeric',
            'phoneNumber.digits' => 'Phone Number Should Be 10 Digits',
        ];
    }

    public function save()
    {
        $this->validate();

        return $this->entryId ? $this->updateEntry() : $this->storeEntry();
    }

    protected function storeEntry()
    {
        $entry = new TelephoneDirectory;
        $entry->school_id = Auth::user()->school_id;
        $entry->name = $this->name;
        $entry->designation = $this->designation;
        $entry->phone_number = $this->phoneNumber;
        $entry->save();

        $message = trans('messages.add_success_msg', ['module' => 'Phone Number']);
        $this->doActivityLog(
            $entry,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_telephonedirectory,
            $message
        );

        return redirect('/admin/phonenumbers')->with('successmessage', $message);
    }

    protected function updateEntry()
    {
        $entry = TelephoneDirectory::where('id', $this->entryId)->where('school_id', Auth::user()->school_id)->firstOrFail();

        $entry->name = $this->name;
        $entry->designation = $this->designation;
        $entry->phone_number = $this->phoneNumber;
        $entry->save();

        $message = trans('messages.update_success_msg', ['module' => 'Phone Number']);
        $this->doActivityLog(
            $entry,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_EDIT_telephonedirectory,
            $message
        );

        return redirect('/admin/phonenumbers')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.admin.telephonedirectory.telephonedirectory-form');
    }
}
