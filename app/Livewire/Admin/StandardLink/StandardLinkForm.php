<?php

// SPDX-License-Identifier: MIT
// (c) 2026 GegoSoft Technologies and GegoK12 Contributors

namespace App\Livewire\Admin\StandardLink;

use App\Helpers\SiteHelper;
use App\Http\Resources\Teacher as TeacherResource;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\User;
use App\Models\Users\TeacherUser;
use App\Traits\AcademicProcess;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Add/Edit Class (StandardLink) -- ports resources/assets/js/components/academic/Create1.vue
 * and Edit.vue into a single Livewire component (mode switches on whether an
 * id was passed to mount()). Reuses the existing App\Traits\AcademicProcess
 * business logic (createStandardLink/editStandardLink/createSection) exactly
 * as the old controller did, so the underlying DB writes/role side-effects
 * are unchanged -- only the request/response plumbing moved to Livewire.
 *
 * Deliberate fixes made while porting (flagged, not silent):
 *  - The "is this an 11th/12th grade class" check now compares the
 *    Standard's actual name (e.g. "11"), not the raw standard_id foreign
 *    key -- the edit path compared the FK id directly, which only ever
 *    happened to work by coincidence of primary-key numbering.
 *  - Class Teacher uniqueness is now scoped to the current school +
 *    academic year (create path previously checked across ALL schools),
 *    and the edit path's exclusion of the current record now uses a valid
 *    `!=` comparison (it was the literal string '=!', not a real operator).
 * Preserved as-is (not fixed, since it's the existing, live behavior):
 *  - Removing a subject/teacher row is now local-only in both modes. On
 *    Create it previously deleted the school's Subject master record (and
 *    every Teacherlink using it, in any class); on Edit the removed row's
 *    Teacherlink is dropped by editStandardLink() on save.
 *  - Section names must be exactly one letter (A-Za-z) -- the original
 *    regex was a broken POSIX-lookalike pattern that, empirically, only
 *    ever accepted single letters; that's also the only kind of section
 *    name used anywhere in this school's existing data, so it's kept.
 */
class StandardLinkForm extends Component
{
    use AcademicProcess;
    use Common;
    use LogActivity;

    #[Locked]
    public ?int $standardLinkId = null;

    #[Locked]
    public bool $isEdit = false;

    // Create-only: user-selected; Edit-only: populated read-only from the
    // existing record and never changed by the user again.
    public string $standardId = '';

    public string $sectionId = '';

    #[Locked]
    public string $standardName = '';

    // Edit-only: precomputed display labels, read directly off the loaded
    // model rather than the render()-scoped, active()-filtered $standards
    // list, since an existing class's standard could since have been
    // deactivated and would then no longer show up in that list.
    public string $standardDisplayName = '';

    public string $sectionDisplayName = '';

    public string $stream = '';

    public string $otherStream = '';

    public string $classTeacherId = '';

    public array $subjectRows = [];

    // Add New Section modal (create only)
    public bool $showSectionModal = false;

    public string $newSectionName = '';

    // Add New Subject modal (create only)
    public bool $showSubjectModal = false;

    public string $subjectStandardId = '';

    public string $subjectSectionId = '';

    public array $newSubjectRows = [];

    public function mount(?int $id = null): void
    {
        $this->newSubjectRows = [['name' => '', 'code' => '', 'type' => '']];

        if (! $id) {
            return;
        }

        $this->isEdit = true;
        $this->standardLinkId = $id;

        $standardLink = StandardLink::with('teacherlink')
            ->where('id', $id)
            ->where('school_id', $this->schoolId())
            ->firstOrFail();

        $this->standardId = (string) $standardLink->standard_id;
        $this->sectionId = (string) $standardLink->section_id;
        $this->standardName = (string) optional($standardLink->standard)->name;
        $this->standardDisplayName = (string) $standardLink->StandardName;
        $this->sectionDisplayName = (string) optional($standardLink->section)->name;
        $this->stream = (string) $standardLink->stream;
        $this->classTeacherId = (string) $standardLink->class_teacher_id;

        $existingRows = $standardLink->teacherlink->map(fn ($link) => [
            'subject_id' => (string) $link->subject_id,
            'teacher_id' => (string) $link->teacher_id,
            'subject_type' => (string) $link->subject_type,
            'no_of_periods' => (string) $link->no_of_periods,
        ])->all();

        $this->subjectRows = $existingRows ?: $this->defaultRowsForClass();
    }

    protected function schoolId(): int
    {
        return Auth::user()->school_id;
    }

    protected function academicYearId(): int
    {
        return SiteHelper::getAcademicYear($this->schoolId())->id;
    }

    /**
     * Builds one row per Subject that already exists for the given
     * standard+section (matching Create1.vue's addRow()); empty when no
     * Subject rows exist yet for that combination.
     */
    protected function defaultRowsForClass(): array
    {
        if ($this->standardId === '' || $this->sectionId === '') {
            return [];
        }

        return Subject::where('school_id', $this->schoolId())
            ->where('academic_year_id', $this->academicYearId())
            ->where('standard_id', $this->standardId)
            ->where('section_id', $this->sectionId)
            ->where('type', '!=', 'exam')
            ->get()
            ->map(fn ($subject) => ['subject_id' => (string) $subject->id, 'teacher_id' => ''])
            ->all();
    }

    /**
     * Create-only: Standard/Section changing re-derives the Subjects grid
     * and the 11th/12th "Stream" field, mirroring Create1.vue's addRow().
     */
    public function updatedStandardId(): void
    {
        $this->standardName = (string) optional(
            Standard::where('id', $this->standardId)->where('school_id', $this->schoolId())->first()
        )->name;
        $this->refreshRowsForClass();
    }

    public function updatedSectionId(): void
    {
        $this->refreshRowsForClass();
    }

    protected function refreshRowsForClass(bool $preserveTeacherAssignments = false): void
    {
        // Switching Standard/Section to a genuinely different class: a full
        // reset is correct, the old rows belonged to a different class.
        // Adding a subject to the SAME class the operator is already
        // filling in, though, must keep whatever teachers were already
        // picked on the existing rows -- rebuilding from scratch wiped them.
        $existingTeachers = $preserveTeacherAssignments
            ? collect($this->subjectRows)->pluck('teacher_id', 'subject_id')
            : collect();

        $this->subjectRows = collect($this->defaultRowsForClass())
            ->map(fn ($row) => [...$row, 'teacher_id' => $existingTeachers->get($row['subject_id'], '')])
            ->all();

        if ($this->standardId !== '' && $this->sectionId !== '' && empty($this->subjectRows)) {
            session()->flash('error', 'Add a Subject for this Class first (use "Add New Subject" below).');
        }
    }

    public function addSubjectRow(): void
    {
        $this->subjectRows[] = ['subject_id' => '', 'teacher_id' => '', 'subject_type' => '', 'no_of_periods' => ''];
    }

    /**
     * Removes the row from the form only. Never deletes the Subject master
     * record; on Edit, editStandardLink() rebuilds this class's Teacherlinks
     * from the remaining rows when the form is saved.
     */
    public function removeSubjectRow(int $index): void
    {
        unset($this->subjectRows[$index]);
        $this->subjectRows = array_values($this->subjectRows);
    }

    // ------------------------------------------------------------------
    // Add New Section
    // ------------------------------------------------------------------

    public function openSectionModal(): void
    {
        $this->newSectionName = '';
        $this->showSectionModal = true;
    }

    public function closeSectionModal(): void
    {
        $this->reset('showSectionModal', 'newSectionName');
    }

    public function submitSection(): void
    {
        $this->validate([
            'newSectionName' => ['required', 'regex:/^[A-Za-z]$/'],
        ], [
            'newSectionName.required' => 'Section is required',
            'newSectionName.regex' => 'Enter a Valid Section Name',
        ]);

        $exists = Section::where('school_id', $this->schoolId())
            ->where('name', $this->newSectionName)
            ->exists();

        if ($exists) {
            $this->addError('newSectionName', 'Section Name already Exists');

            return;
        }

        $this->createSection($this->schoolId(), (object) ['section' => $this->newSectionName]);

        $this->closeSectionModal();
    }

    // ------------------------------------------------------------------
    // Add New Subject (create-only -- creates master Subject rows for a
    // standard+section, matching SubjectController@create/addSubject)
    // ------------------------------------------------------------------

    public function openSubjectModal(): void
    {
        $this->subjectStandardId = $this->standardId;
        $this->subjectSectionId = $this->sectionId;
        $this->newSubjectRows = [['name' => '', 'code' => '', 'type' => '']];
        $this->showSubjectModal = true;
    }

    public function closeSubjectModal(): void
    {
        $this->reset('showSubjectModal', 'subjectStandardId', 'subjectSectionId', 'newSubjectRows');
    }

    public function addNewSubjectRow(): void
    {
        $this->newSubjectRows[] = ['name' => '', 'code' => '', 'type' => ''];
    }

    public function removeNewSubjectRow(int $index): void
    {
        unset($this->newSubjectRows[$index]);
        $this->newSubjectRows = array_values($this->newSubjectRows);
    }

    public function submitSubject(): void
    {
        $rules = [
            'subjectStandardId' => ['required', Rule::exists('standards', 'id')->where('school_id', $this->schoolId())],
            'subjectSectionId' => ['required', Rule::exists('sections', 'id')->where('school_id', $this->schoolId())],
        ];

        $attributes = [];

        foreach ($this->newSubjectRows as $i => $row) {
            $rules["newSubjectRows.$i.name"] = ['required'];
            $rules["newSubjectRows.$i.code"] = ['required'];
            $rules["newSubjectRows.$i.type"] = ['required'];

            $attributes["newSubjectRows.$i.name"] = 'Subject name';
            $attributes["newSubjectRows.$i.code"] = 'Subject code';
            $attributes["newSubjectRows.$i.type"] = 'Subject type';
        }

        $this->validate($rules, [
            'subjectStandardId.required' => 'Standard is required',
            'subjectSectionId.required' => 'Section is required',
        ], $attributes);

        foreach ($this->newSubjectRows as $row) {
            Subject::create([
                'school_id' => $this->schoolId(),
                'academic_year_id' => $this->academicYearId(),
                'standard_id' => $this->subjectStandardId,
                'section_id' => $this->subjectSectionId,
                'name' => ucfirst($row['name']),
                'code' => $row['code'],
                'type' => $row['type'],
                'status' => 1,
            ]);
        }

        // Same standard+section currently selected on the main form -- pull
        // the newly created subjects straight into the grid, no reload.
        // Must run BEFORE closeSubjectModal(), which resets subjectStandardId/
        // subjectSectionId back to '' -- checking after always saw them empty,
        // so this refresh never actually fired (only a page reload showed it).
        if ($this->subjectStandardId === $this->standardId && $this->subjectSectionId === $this->sectionId) {
            $this->refreshRowsForClass(preserveTeacherAssignments: true);
        }

        $this->closeSubjectModal();
    }

    // ------------------------------------------------------------------
    // Main submit
    // ------------------------------------------------------------------

    protected function isSeniorStandard(): bool
    {
        return in_array($this->standardName, ['11', '12'], true);
    }

    protected function classTeacherAlreadyAssignedElsewhere(): bool
    {
        if ($this->classTeacherId === '') {
            return false;
        }

        return StandardLink::where('school_id', $this->schoolId())
            ->where('academic_year_id', $this->academicYearId())
            ->where('class_teacher_id', $this->classTeacherId)
            ->when($this->standardLinkId, fn ($q) => $q->where('id', '!=', $this->standardLinkId))
            ->exists();
    }

    public function save(): void
    {
        $schoolId = $this->schoolId();

        if ($this->isEdit) {
            // Standard/Section are read-only on Edit: re-derive them from the
            // stored record rather than trusting client-side values.
            $existing = StandardLink::with('standard')
                ->where('id', $this->standardLinkId)
                ->where('school_id', $schoolId)
                ->firstOrFail();

            $this->standardId = (string) $existing->standard_id;
            $this->sectionId = (string) $existing->section_id;
            $this->standardName = (string) optional($existing->standard)->name;
        }
        $schoolTeacher = Rule::exists('users', 'id')
            ->where('school_id', $schoolId)
            ->where('usergroup_id', User::TEACHER_USERGROUP_ID);

        $rules = [
            'classTeacherId' => [$this->isEdit ? 'required' : 'nullable', $schoolTeacher],
        ];

        if (! $this->isEdit) {
            $rules['standardId'] = ['required', Rule::exists('standards', 'id')->where('school_id', $schoolId)];
            $rules['sectionId'] = ['required', Rule::exists('sections', 'id')->where('school_id', $schoolId)];
        }

        if ($this->isSeniorStandard()) {
            $rules['stream'] = ['required'];

            if ($this->stream === 'others') {
                $rules['otherStream'] = ['required', 'regex:/^[A-Za-z\s]+$/', 'max:25'];
            }
        }

        foreach ($this->subjectRows as $i => $row) {
            $rules["subjectRows.$i.subject_id"] = ['required', Rule::exists('subjects', 'id')->where('school_id', $schoolId)];
            $rules["subjectRows.$i.teacher_id"] = [$this->isEdit ? 'required' : 'nullable', $schoolTeacher];
        }

        $this->validate($rules, [
            'standardId.required' => 'Standard is required',
            'sectionId.required' => 'Section is required',
            'classTeacherId.required' => 'Class Teacher is required',
            'classTeacherId.exists' => 'Select a valid Class Teacher',
            'standardId.exists' => 'Select a valid Standard',
            'sectionId.exists' => 'Select a valid Section',
            'stream.required' => 'Select Stream',
            'otherStream.required' => 'Enter Stream Name',
            'otherStream.regex' => 'Enter Valid Stream Name',
            'otherStream.max' => 'Stream Name cannot be more than 25 characters',
        ]);

        if (! $this->isEdit && StandardLink::where('school_id', $this->schoolId())
            ->where('academic_year_id', $this->academicYearId())
            ->where('standard_id', $this->standardId)
            ->where('section_id', $this->sectionId)
            ->exists()
        ) {
            $this->addError('standardId', 'Class Already Exists');

            return;
        }

        if ($this->classTeacherAlreadyAssignedElsewhere()) {
            $this->addError('classTeacherId', 'Class Teacher already selected');

            return;
        }

        $data = (object) [
            'standard_id' => $this->standardId,
            'standard_name' => $this->standardName,
            'standard' => $this->standardName,
            'section_id' => $this->sectionId,
            'class_teacher_id' => $this->classTeacherId,
            'no_of_students' => null,
            'stream' => $this->stream,
            'other_stream' => $this->otherStream,
            'count' => count($this->subjectRows),
        ];

        foreach (array_values($this->subjectRows) as $i => $row) {
            $data->{'subject_id'.$i} = $row['subject_id'];
            $data->{'teacher_id'.$i} = $row['teacher_id'] ?: null;
            $data->{'subject_type'.$i} = $row['subject_type'] ?? null;
            $data->{'no_of_periods'.$i} = $row['no_of_periods'] ?? null;
        }

        if ($this->isEdit) {
            $standardLink = $this->editStandardLink($this->schoolId(), $this->academicYearId(), $this->standardLinkId, $data);
            $message = trans('messages.update_success_msg', ['module' => 'Standard Details']);
            $logName = LOGNAME_EDIT_STANDARD_DETAIL;
        } else {
            $standardLink = $this->createStandardLink($this->schoolId(), $this->academicYearId(), $data);
            $message = trans('messages.add_success_msg', ['module' => 'Standard Details']);
            $logName = LOGNAME_ADD_STANDARD_DETAIL;
        }

        $this->doActivityLog(
            $standardLink,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            $logName,
            $message
        );

        session()->flash('success', $message);

        $this->redirect(url('/admin/standardlinks'), navigate: false);
    }

    public function render()
    {
        $schoolId = $this->schoolId();
        $academicYearId = $this->academicYearId();

        $standards = Standard::active()->where('school_id', $schoolId)->orderBy('id')->get();
        $sections = Section::where('school_id', $schoolId)->orderBy('name')->get();

        $subjectOptions = $this->standardId !== '' && $this->sectionId !== ''
            ? Subject::where('school_id', $schoolId)
                ->where('academic_year_id', $academicYearId)
                ->where('standard_id', $this->standardId)
                ->where('section_id', $this->sectionId)
                ->where('type', '!=', 'exam')
                ->get()
            : collect();

        $teachers = TeacherResource::collection(
            TeacherUser::with('userprofile')
                ->where('school_id', $schoolId)
                ->where('usergroup_id', 5)
                ->where('status', 'active')
                ->get()
                ->sortBy('userprofile.firstname')
        );

        return view('livewire.admin.standard-link.standard-link-form', [
            'standards' => $standards,
            'sections' => $sections,
            'subjectOptions' => $subjectOptions,
            'teachers' => $teachers,
            'isSeniorStandard' => $this->isSeniorStandard(),
        ]);
    }
}
