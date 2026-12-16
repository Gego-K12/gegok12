<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace Tests\Feature;

use App\Livewire\Admin\CustomFields\CustomFieldForm;
use App\Livewire\Admin\CustomFields\CustomFieldManager;
use App\Livewire\Admin\Events\EventDetails;
use App\Livewire\Admin\Homework\HomeworkShow;
use App\Livewire\Admin\StandardLink\StandardLinkForm;
use App\Models\CustomField;
use App\Models\Events;
use App\Models\Homework;
use App\Models\Notes;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNoticeBoardFixtures;
use Tests\TestCase;

/**
 * Cross-tenant / tampering coverage for the admin portal's class content
 * Livewire components (custom fields, events, class form, homework).
 */
class AdminClassContentSecurityTest extends TestCase
{
    use BuildsNoticeBoardFixtures;
    use RefreshDatabase;

    private function customField(School $school, string $label = 'Blood Type'): CustomField
    {
        return CustomField::create([
            'school_id' => $school->id,
            'field_name' => str_replace(' ', '_', strtolower($label)),
            'label' => $label,
            'field_type' => 'text',
            'status' => true,
        ]);
    }

    private function event(School $school): Events
    {
        $year = $this->createActiveAcademicYear($school);
        $event = new Events([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'select_type' => 'school',
            'title' => 'Sports Day',
            'description' => 'x',
            'category' => 'culturals',
            'start_date' => now()->addWeek(),
            'end_date' => now()->addWeek()->addHour(),
            'status' => 'active',
        ]);
        $event->batch = 'default';
        $event->color = 'green';
        $event->save();

        return $event;
    }

    private function note(School $school, Events $event, User $author): Notes
    {
        $note = new Notes;
        $note->school_id = $school->id;
        $note->notes = 'Original note';
        $note->entity_id = $event->id;
        $note->entity_name = Events::class;
        $note->created_by = $author->id;
        $note->updated_by = $author->id;
        $note->save();

        return $note;
    }

    public function test_custom_field_form_cannot_load_another_schools_field(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        $victim = $this->customField($schoolB);

        $this->actingAs($adminA);

        // ModelNotFoundException renders as a 404 over HTTP.
        $this->assertThrows(
            fn () => Livewire::test(CustomFieldForm::class, ['id' => $victim->id]),
            ModelNotFoundException::class
        );
    }

    public function test_custom_field_form_cannot_save_onto_another_schools_field(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        $own = $this->customField($schoolA, 'Own Field');
        $victim = $this->customField($schoolB, 'Victim Field');

        $this->actingAs($adminA);

        // The id is locked, so it cannot be swapped to the victim's id ...
        $this->expectException(CannotUpdateLockedPropertyException::class);

        try {
            Livewire::test(CustomFieldForm::class, ['id' => $own->id])
                ->set('field_id', $victim->id);
        } finally {
            $victim->refresh();
            $this->assertSame($schoolB->id, (int) $victim->school_id);
            $this->assertSame('Victim Field', $victim->label);
        }
    }

    public function test_custom_field_form_still_saves_own_field(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $own = $this->customField($school, 'Own Field');

        $this->actingAs($admin);

        Livewire::test(CustomFieldForm::class, ['id' => $own->id])
            ->set('label', 'Renamed Field')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Renamed Field', $own->fresh()->label);
    }

    public function test_custom_field_manager_toggle_status_rejects_foreign_id(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        $victim = $this->customField($schoolB);

        $this->actingAs($adminA);

        $this->assertThrows(
            fn () => Livewire::test(CustomFieldManager::class)->call('toggleStatus', $victim->id),
            ModelNotFoundException::class
        );

        $this->assertTrue((bool) $victim->fresh()->status);
    }

    public function test_standard_link_form_remove_subject_row_on_create_keeps_subject_master(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $teacher = User::factory()->teacher()->for($school)->create();
        $year = $this->createActiveAcademicYear($school);
        $link = $this->createStandardLink($school, $year, $teacher);
        $teacherlink = $this->linkTeacherToSubject($teacher, $link, $school, $year);
        $subject = Subject::findOrFail($teacherlink->subject_id);

        $this->actingAs($admin);

        $component = Livewire::test(StandardLinkForm::class)
            ->set('subjectRows', [['subject_id' => (string) $subject->id, 'teacher_id' => '']])
            ->call('removeSubjectRow', 0);

        $this->assertSame([], $component->get('subjectRows'));
        $this->assertNotNull(Subject::find($subject->id));
        $this->assertNotNull($teacherlink->fresh());
    }

    public function test_standard_link_form_cannot_load_another_schools_class(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        $teacherB = User::factory()->teacher()->for($schoolB)->create();
        $linkB = $this->createStandardLink($schoolB, $this->createActiveAcademicYear($schoolB), $teacherB);

        $this->actingAs($adminA);

        $this->assertThrows(
            fn () => Livewire::test(StandardLinkForm::class, ['id' => $linkB->id]),
            ModelNotFoundException::class
        );
    }

    public function test_event_details_delete_note_rejects_foreign_id(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $adminA = User::factory()->schoolAdmin()->for($schoolA)->create();
        $adminB = User::factory()->schoolAdmin()->for($schoolB)->create();
        $eventA = $this->event($schoolA);
        $eventB = $this->event($schoolB);
        $victimNote = $this->note($schoolB, $eventB, $adminB);

        $this->actingAs($adminA);

        $component = Livewire::test(EventDetails::class, ['eventId' => $eventA->id]);

        $this->assertThrows(
            fn () => $component->call('deleteNote', $victimNote->id),
            ModelNotFoundException::class
        );

        $this->assertNotNull(Notes::find($victimNote->id));
    }

    public function test_event_details_editing_note_id_is_locked(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $event = $this->event($school);

        $this->actingAs($admin);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(EventDetails::class, ['eventId' => $event->id])
            ->set('editingNoteId', 999);
    }

    public function test_homework_show_strips_script_from_description(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $teacher = User::factory()->teacher()->for($school)->create();
        $year = $this->createActiveAcademicYear($school);
        $link = $this->createStandardLink($school, $year, $teacher);
        $teacherlink = $this->linkTeacherToSubject($teacher, $link, $school, $year);

        $homework = Homework::factory()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'standardLink_id' => $link->id,
            'subject_id' => $teacherlink->subject_id,
            'teacher_id' => $teacher->id,
            'description' => '<p>Read chapter 4</p><script>alert("xss")</script>',
            'status' => 'publish',
        ]);

        $this->actingAs($admin);

        Livewire::test(HomeworkShow::class, ['id' => $homework->id])
            ->assertSee('Read chapter 4')
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('alert("xss")', false);
    }

    public function test_homework_show_view_files_rejects_foreign_submission(): void
    {
        $school = School::factory()->create();
        $admin = User::factory()->schoolAdmin()->for($school)->create();
        $teacher = User::factory()->teacher()->for($school)->create();
        $year = $this->createActiveAcademicYear($school);
        $link = $this->createStandardLink($school, $year, $teacher);
        $teacherlink = $this->linkTeacherToSubject($teacher, $link, $school, $year);

        $homework = Homework::factory()->create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'standardLink_id' => $link->id,
            'subject_id' => $teacherlink->subject_id,
            'teacher_id' => $teacher->id,
            'status' => 'publish',
        ]);

        $this->actingAs($admin);

        $component = Livewire::test(HomeworkShow::class, ['id' => $homework->id]);

        $this->assertThrows(
            fn () => $component->call('viewFiles', 987654),
            ModelNotFoundException::class
        );
    }
}
