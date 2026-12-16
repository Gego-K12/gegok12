<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use App\Models\Notes as NotesModel;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\NotesProcess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Notes extends Component
{
    use Common, LogActivity, NotesProcess, ResolvesSchoolStudent;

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

        $student = $this->resolveSchoolStudentByName($name);
        $this->entityId = $student->id;
        $this->schoolId = $student->school_id;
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
     * A note on THIS student in the signed-in admin's school, or 404.
     */
    protected function studentNote($id): NotesModel
    {
        return NotesModel::where('id', $id)
            ->where('entity_id', $this->entityId)
            ->where('entity_name', User::class)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    public function edit(int $id): void
    {
        $note = $this->studentNote($id);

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
        $student = $this->resolveSchoolStudentById($this->entityId);
        $existing = $this->editingId !== null ? $this->studentNote($this->editingId) : null;

        $this->validate();

        $userId = Auth::id();

        if ($existing === null) {
            $note = $this->createNotes($this->notes, $student->school_id, $student->id, User::class, $userId, $userId);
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
        $note = $this->studentNote($id);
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

        return view('livewire.admin.student.profile.notes', ['tasks' => $tasks]);
    }
}
