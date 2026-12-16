<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Helpers\CustomFieldHelper;
use App\Livewire\Admin\Parent\ParentForm;
use App\Livewire\Admin\Staff\StaffForm;
use App\Livewire\Admin\Student\StudentForm;
use App\Livewire\Admin\Teacher\TeacherForm;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Editing a record and emptying an optional custom field (clearing the text,
 * unticking every checkbox) must remove the stored value, not silently keep
 * it while reporting a successful save.
 */
class CustomFieldClearOnEditTest extends TestCase
{
    use RefreshDatabase;

    public static function forms(): array
    {
        return [
            'student' => [StudentForm::class, 'student'],
            'parent' => [ParentForm::class, 'parent'],
            'staff' => [StaffForm::class, 'staff'],
            'teacher' => [TeacherForm::class, 'teacher'],
        ];
    }

    private function makeField(int $schoolId, string $entityType, string $type, string $name): CustomField
    {
        $field = CustomField::create([
            'school_id' => $schoolId,
            'field_name' => $name,
            'label' => ucfirst($name),
            'field_type' => $type,
            'status' => true,
            'order_no' => 1,
        ]);

        $field->entityConfigs()->create([
            'entity_type' => $entityType,
            'is_enabled' => true,
            'is_required' => false,
            'order_no' => 1,
        ]);

        return $field;
    }

    private function persist(string $formClass, array $customFields, int $entityId, int $schoolId): void
    {
        $form = app($formClass);
        $form->custom_fields = $customFields;

        (fn () => $this->persistCustomFields($entityId, $schoolId))->call($form);
    }

    #[DataProvider('forms')]
    public function test_emptied_fields_are_cleared_and_filled_fields_are_saved(string $formClass, string $entityType)
    {
        $schoolId = School::factory()->create()->id;
        $text = $this->makeField($schoolId, $entityType, 'text', 'nickname');
        $checkbox = $this->makeField($schoolId, $entityType, 'checkbox', 'hobbies');
        $kept = $this->makeField($schoolId, $entityType, 'text', 'house');
        $entityId = 4242;

        foreach ([$text, $checkbox, $kept] as $field) {
            CustomFieldHelper::setValue($field->id, $entityType, $entityId, $schoolId, 'old');
        }

        $this->persist($formClass, [
            $text->id => '',
            $checkbox->id => [],
            $kept->id => 'Blue',
        ], $entityId, $schoolId);

        $values = CustomFieldHelper::getValues($entityType, $entityId);
        $this->assertFalse($values->has($text->id), 'cleared text field kept its old value');
        $this->assertFalse($values->has($checkbox->id), 'unticked checkbox field kept its old value');
        $this->assertSame('Blue', $values->get($kept->id)->value);
    }

    public function test_clearing_on_create_is_a_no_op()
    {
        $schoolId = School::factory()->create()->id;
        $field = $this->makeField($schoolId, 'student', 'text', 'nickname');

        $this->persist(StudentForm::class, [$field->id => ''], 777, $schoolId);

        $this->assertSame(0, CustomFieldValue::count());
    }
}
