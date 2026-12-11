<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use App\Models\TransactionAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Replaces bankdetails.vue, which hit /admin/bankdetails/* (BankDetailController)
 * -- same underlying App\Models\TransactionAccount as
 * App\Livewire\Admin\Student\Profile\BankDetails.
 */
class BankDetails extends Component
{
    use ResolvesSchoolTeacher;

    #[Locked]
    public string $name;

    #[Locked]
    public $teacherId;

    #[Locked]
    public $schoolId;

    public bool $showModal = false;

    #[Locked]
    public $editingId = null;

    public string $bank_name = '';

    public string $key = '';

    public string $account_number = '';

    public string $ifsc_code = '';

    public function mount(string $name)
    {
        $this->name = $name;
        $teacher = $this->resolveSchoolTeacherByName($name);
        $this->teacherId = $teacher->id;
        $this->schoolId = $teacher->school_id;
    }

    protected function rules(): array
    {
        return [
            'bank_name' => 'required',
            'key' => 'required',
            'account_number' => 'required|numeric',
            'ifsc_code' => 'required',
        ];
    }

    protected function messages(): array
    {
        return [
            'bank_name.required' => 'Enter Bank Name',
            'key.required' => 'Enter key',
            'account_number.required' => 'Enter Account number',
            'account_number.numeric' => 'Enter Account number',
            'ifsc_code.required' => 'Enter valid IFSC code',
        ];
    }

    public function openAddModal(): void
    {
        $this->reset('bank_name', 'key', 'account_number', 'ifsc_code', 'editingId');
        $this->resetErrorBag();
        $this->showModal = true;
    }

    /**
     * A bank account of THIS member in the signed-in admin's school, or 404.
     */
    protected function memberAccount($id): TransactionAccount
    {
        return TransactionAccount::where('id', $id)
            ->where('user_id', $this->teacherId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    public function openEditModal(int $id): void
    {
        $account = $this->memberAccount($id);
        $this->bank_name = $account->name;
        $this->key = $account->key;
        $this->account_number = $account->account_number;
        $this->ifsc_code = $account->ifsc_code;
        $this->editingId = $id;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $teacher = $this->resolveSchoolTeacherById($this->teacherId);
        $account = $this->editingId !== null ? $this->memberAccount($this->editingId) : new TransactionAccount;

        $this->validate();

        if ($this->editingId === null) {
            $account->school_id = $teacher->school_id;
            $account->user_id = $teacher->id;
        }

        $account->name = $this->bank_name;
        $account->key = $this->key;
        $account->account_number = $this->account_number;
        $account->ifsc_code = $this->ifsc_code;
        $account->save();

        $this->closeModal();
        $this->reset('bank_name', 'key', 'account_number', 'ifsc_code', 'editingId');
    }

    public function render()
    {
        $account = TransactionAccount::where('user_id', $this->teacherId)
            ->where('school_id', Auth::user()->school_id)
            ->first();

        return view('livewire.admin.teacher.profile.bank-details', ['account' => $account]);
    }
}
