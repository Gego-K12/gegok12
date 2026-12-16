<?php

// SPDX-License-Identifier: MIT
// (c) 2025 GegoSoft Technologies and GegoK12 Contributors

namespace App\Livewire\CustomFields;

use App\Helpers\CustomFieldHelper;
use App\Models\CustomField;
use App\Models\CustomFieldEntityConfig;
use App\Models\CustomFieldValue;
use App\Traits\Common;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class CustomFieldInput extends Component
{
    use Common;
    use WithFileUploads;

    #[Locked]
    public CustomField $customField;

    #[Locked]
    public string $entityType;

    #[Locked]
    public int $entityId;

    #[Locked]
    public int $schoolId;

    #[Locked]
    public ?CustomFieldEntityConfig $entityConfig = null;

    public string $value = '';

    public array $checkboxValues = [];

    public $file = null;

    #[Locked]
    public ?string $existingFilePath = null;

    public bool $saved = false;

    public function mount(int $customFieldId, string $entityType, int $entityId, int $schoolId)
    {
        // The field must belong to the school being written to, and that
        // school must be the current user's own.
        abort_unless((int) $schoolId === (int) Auth::user()?->school_id, 403);

        $this->customField = CustomField::with('options')
            ->where('id', $customFieldId)
            ->where('school_id', $schoolId)
            ->firstOrFail();
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->schoolId = $schoolId;

        $this->entityConfig = CustomFieldEntityConfig::where('custom_field_id', $customFieldId)
            ->where('entity_type', $entityType)
            ->first();

        $existing = CustomFieldValue::where('custom_field_id', $customFieldId)
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->first();

        if ($this->customField->field_type === 'checkbox') {
            $this->checkboxValues = $existing && $existing->value ? explode(',', $existing->value) : [];
        } else {
            $this->value = $existing->value ?? '';
        }

        $this->existingFilePath = $existing->file_path ?? null;
    }

    protected function rules(): array
    {
        // Built as arrays (never pipe-joined strings) so an admin-supplied
        // regex containing '|' can't split into bogus extra rules.
        $rule = $this->entityConfig?->is_required ? 'required' : 'nullable';

        $rules = match ($this->customField->field_type) {
            'email' => ['value' => [$rule, 'email']],
            'number' => ['value' => [$rule, 'numeric']],
            'date' => ['value' => [$rule, 'date']],
            'file' => ['file' => [$rule, 'file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:5120']],
            'checkbox' => ['checkboxValues' => [$rule, 'array']],
            default => ['value' => [$rule, 'string', 'max:1000']],
        };

        if (! in_array($this->customField->field_type, ['file', 'checkbox', 'date'])) {
            $additional = CustomFieldHelper::resolveAdditionalRule($this->customField, $this->entityConfig);

            if ($additional) {
                $rules['value'][] = $additional;
            }
        }

        return $rules;
    }

    public function updatedValue()
    {
        $this->validateOnly('value');

        CustomFieldHelper::setValue(
            $this->customField->id,
            $this->entityType,
            $this->entityId,
            $this->schoolId,
            $this->value
        );

        $this->flashSaved();
    }

    public function updatedCheckboxValues()
    {
        $this->validateOnly('checkboxValues');

        CustomFieldHelper::setValue(
            $this->customField->id,
            $this->entityType,
            $this->entityId,
            $this->schoolId,
            implode(',', $this->checkboxValues)
        );

        $this->flashSaved();
    }

    public function updatedFile()
    {
        $this->validateOnly('file');

        $path = $this->uploadFile($this->schoolId.'/custom-fields', $this->file);

        CustomFieldHelper::setValue(
            $this->customField->id,
            $this->entityType,
            $this->entityId,
            $this->schoolId,
            null,
            $path
        );

        $this->existingFilePath = $path;
        $this->file = null;
        $this->flashSaved();
    }

    protected function flashSaved()
    {
        $this->saved = true;
        $this->dispatch('custom-field-saved');
    }

    public function render()
    {
        return view('livewire.custom-fields.custom-field-input');
    }
}
