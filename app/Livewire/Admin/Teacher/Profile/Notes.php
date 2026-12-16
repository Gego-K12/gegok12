<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use App\Models\Notes as NotesModel;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\NotesProcess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Replaces notes.vue (the shared, generic notes widget), mirrors
 * App\Livewire\Admin\Student\Profile\Notes.
 */
class Notes extends Component
{
    use Common, LogActivity, NotesProcess, ResolvesSchoolTeacher;

    #[Locked]
    public string $name;

    #[Locked]
    public $entityId;

    #[Locked]
    public $schoolId;

    public string $notes = '';

    #[Locked]
    public $editingId = null;

    public function mount(string $name)
    {
        $this->name = $name;

        $teacher = $this->resolveSchoolTeacherByName($name);
        $this->entityId = $teacher->id;
        $this->schoolId = $teacher->school_id;
    }

    protected function rules(): array
    {
        return [
            'notes' => ['required', 'regex:/^\p{L}[\p{L} A-Za-z0-9_~\-!,@#\$%\^&*.:(\)((?:\'|").*(?:\'|"))\s]+$/u'],
        ];
    }

    protected function messages(): array
    {
        return [
            'notes.required' => __('notes.notes_required'),
            'notes.regex' => __('notes.notes_checknotes'),
        ];
    }

    /**
     * A note on THIS member in the signed-in admin's school, or 404.
     */
    protected function memberNote($id): NotesModel
    {
        return NotesModel::where('id', $id)
            ->where('entity_id', $this->entityId)
            ->where('entity_name', User::class)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    public function edit(int $id): void
    {
        $note = $this->memberNote($id);

        abort_unless(Gate::allows('note', $note), 403);

        $this->notes = $note->notes;
        $this->editingId = $id;
    }

    public function cancelEdit(): void
    {
        $this->reset('notes', 'editingId');
    }

    public function save(): void
    {
        $teacher = $this->resolveSchoolTeacherById($this->entityId);
        $existing = $this->editingId !== null ? $this->memberNote($this->editingId) : null;

        $this->validate();

        $userId = Auth::id();

        if ($existing === null) {
            $note = $this->createNotes($this->notes, $teacher->school_id, $teacher->id, User::class, $userId, $userId);
        } else {
            $note = $existing;
            $note->notes = $this->notes;
            $note->save();
        }

        $this->doActivityLog(
            $note,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_NOTE,
            __('notes.notes_message')
        );

        $this->reset('notes', 'editingId');
    }

    public function delete(int $id): void
    {
        $note = $this->memberNote($id);
        $note->delete();

        $this->doActivityLog(
            $note,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_NOTE,
            'Notes Deleted Successfully'
        );

        if ($this->editingId === $id) {
            $this->reset('notes', 'editingId');
        }
    }

    public function render()
    {
        $tasks = NotesModel::where([
            ['entity_id', $this->entityId],
            ['entity_name', User::class],
            ['school_id', Auth::user()->school_id],
        ])->orderByDesc('id')->get();

        return view('livewire.admin.teacher.profile.notes', ['tasks' => $tasks]);
    }
}
