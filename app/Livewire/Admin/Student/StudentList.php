<?php

// SPDX-License-Identifier: MIT
// (c) 2026 GegoSoft Technologies and GegoK12 Contributors

namespace App\Livewire\Admin\Student;

use App\Events\SendMessageEvent;
use App\Events\SinglePushEvent;
use App\Helpers\CustomFieldHelper;
use App\Helpers\SiteHelper;
use App\Models\AcademicYear;
use App\Models\CustomField;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\SpatieTag;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Models\Userprofile;
use App\Models\Users\StudentUser;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\RegisterUser;
use Gegok12\Fee\Models\Fee;
use Gegok12\Fee\Models\FeePayment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Student list -- ports resources/assets/js/components/student/List.vue and
 * Filter.vue into a single Livewire component. Preserves the card-grid
 * layout, A-Z button row and "All Class" dropdown behavior of the original
 * page exactly (see class-level notes on alphabet()/setStandard()), while
 * replacing the old unpaginated full-page-reload filtering with reactive
 * Livewire state and adding real server pagination (select-all now means
 * "select everything matching the current filters", queried explicitly,
 * rather than "everything that happened to be loaded on one giant page").
 */
class StudentList extends Component
{
    use Common;
    use LogActivity;
    use RegisterUser;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    /**
     * "graduating/exit" sentinel standard-link id used by the legacy Shift
     * flow to decide whether a shift converts the student to an alumnus
     * instead of just moving them to a new class. Hard-coded in the
     * original App\Http\Controllers\Admin\SendMessageController@shift too.
     */
    protected const GRADUATING_STANDARD_LINK_ID = 42;

    public string $alphabet = '';

    public string $standard = '';

    public string $firstname = '';

    public string $lastname = '';

    public string $mobileNo = '';

    public string $email = '';

    public string $admissionNumber = '';

    public string $statusFilter = '';

    public string $tag = '';

    public string $gender = '';

    public string $bloodGroup = '';

    public string $transport = '';

    public string $caste = '';

    public string $dateOfBirthMonth = '';

    public bool $showFilters = false;

    protected array $filterProperties = [
        'firstname', 'lastname', 'mobileNo', 'email', 'admissionNumber', 'statusFilter',
        'tag', 'gender', 'bloodGroup', 'transport', 'caste', 'dateOfBirthMonth',
    ];

    public array $selected = [];

    // Send Message modal
    public bool $showMessageModal = false;

    public string $subject = '';

    public string $message = '';

    public bool $sendLater = false;

    public string $executedAt = '';

    // Add Tag modal
    public bool $showTagModal = false;

    public string $tagName = '';

    // Shift modal
    public bool $showShiftModal = false;

    public string $shiftStandard = '';

    public bool $shiftAckScope = false;

    public bool $shiftAckRecords = false;

    public bool $shiftAckIrreversible = false;

    // Add Group modal
    public bool $showGroupModal = false;

    public string $groupId = '';

    // Add Fees Details modal
    public bool $showFeesModal = false;

    public string $feeId = '';

    public string $paidOn = '';

    public bool $notifyParent = false;

    // Export modal
    public bool $showExportModal = false;

    public array $exportColumns = [];

    protected array $exportableColumns = [
        'name' => 'Name',
        'email' => 'Email',
        'mobile_no' => 'Mobile Number',
        'parent_name' => 'Parent Name',
        'standard' => 'Class',
        'gender' => 'Gender',
        'admission_number' => 'Admission Number',
        'EMIS' => 'EMIS',
        'Joining_date' => 'Joining Date',
        'caste' => 'Caste',
        'adhaar' => 'Aadhar Number',
        'blood_group' => 'Blood Group',
        'date_of_birth' => 'Date of Birth',
        'address' => 'Address',
        'city' => 'City',
        'state' => 'State',
        'country' => 'Country',
        'pincode' => 'Pincode',
        'notes' => 'Notes',
    ];

    public function updated(string $property): void
    {
        if (in_array($property, $this->filterProperties, true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public function resetFilters(): void
    {
        $this->reset($this->filterProperties);
        $this->resetPage();
        $this->selected = [];
    }

    /**
     * A-Z row: selecting a letter behaves exactly like the old
     * `?alphabet=X` navigation -- it's a simple prefix filter, independent
     * of the class filter.
     */
    public function setAlphabet(string $letter): void
    {
        $this->alphabet = $letter;
        $this->standard = '';
        $this->resetPage();
        $this->selected = [];
    }

    /**
     * Picking a specific class drops the letter filter -- a chosen class
     * already bounds the result set, so the letter filter is redundant and
     * would only hide students.
     */
    public function updatedStandard(): void
    {
        $this->alphabet = '';
        $this->resetPage();
        $this->selected = [];
    }

    /**
     * CLEAR ALL: a hard reset to the default landing state -- every filter
     * cleared, showing every student (paginated), not just "no letter".
     */
    public function clearAll(): void
    {
        $this->reset($this->filterProperties);
        $this->standard = '';
        $this->alphabet = '';
        $this->resetPage();
        $this->selected = [];
    }

    protected function baseQuery()
    {
        $schoolId = Auth::user()->school_id;

        $query = StudentUser::where('school_id', $schoolId)
            ->ByRole(User::STUDENT_USERGROUP_ID)
            ->with([
                'userprofile',
                'studentAcademicLatest.standardLink',
            ]);

        if ($this->statusFilter !== '') {
            $query->ByStatus($this->statusFilter);
        } else {
            $query->where('status', '!=', 'exit');
        }

        if ($this->alphabet) {
            $query->ByFirstName($this->alphabet);
        }

        if ($this->standard) {
            $query->ByStandard($this->standard);
        }

        if ($this->firstname) {
            $query->ByFirstName($this->firstname);
        }

        if ($this->lastname) {
            $query->ByLastName($this->lastname);
        }

        if ($this->mobileNo) {
            $query->ByMobileNo($this->mobileNo);
        }

        if ($this->email) {
            $query->ByEmailId($this->email);
        }

        if ($this->admissionNumber) {
            $query->ByAdmissionNumber($this->admissionNumber);
        }

        if ($this->tag) {
            $query->ByStudentTag($this->tag);
        }

        if ($this->gender) {
            $query->ByGender($this->gender);
        }

        if ($this->bloodGroup) {
            $query->ByBloodGroup($this->bloodGroup);
        }

        if ($this->transport) {
            $query->ByTransport($this->transport);
        }

        if ($this->caste) {
            $query->ByCaste($this->caste);
        }

        if ($this->dateOfBirthMonth) {
            $query->ByDateOfBirth($this->dateOfBirthMonth);
        }

        return $query->orderBy(
            Userprofile::select('firstname')->whereColumn('userprofiles.user_id', 'users.id')
        );
    }

    public function selectAll(): void
    {
        $this->selected = $this->baseQuery()->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    public function selectNone(): void
    {
        $this->selected = [];
    }

    /**
     * $selected round-trips through the browser; intersect it with this
     * school's students so a bulk action can never touch foreign users.
     *
     * @return array<int, int>
     */
    protected function scopedSelectedIds(): array
    {
        $ids = array_values(array_filter(array_map('intval', $this->selected)));

        if ($ids === []) {
            return [];
        }

        $allowed = StudentUser::where('school_id', Auth::user()->school_id)
            ->ByRole(User::STUDENT_USERGROUP_ID)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->all();

        // Preserve the caller's selection order.
        return array_values(array_intersect($ids, $allowed));
    }

    /**
     * Groups visible to this school: class groups for one of its own
     * standard links, plus global (no standard link) groups.
     */
    protected function schoolGroupsQuery()
    {
        $schoolId = Auth::user()->school_id;

        return Group::where(function ($q) use ($schoolId) {
            $q->whereNull('standardLink_id')
                ->orWhereIn('standardLink_id', StandardLink::where('school_id', $schoolId)->select('id'));
        });
    }

    protected function requireSelection(): bool
    {
        if (empty($this->selected)) {
            session()->flash('error', 'Please select at least one student.');

            return false;
        }

        return true;
    }

    // ------------------------------------------------------------------
    // Add Tag
    // ------------------------------------------------------------------

    public function openTagModal(): void
    {
        if (! $this->requireSelection()) {
            return;
        }

        $this->tagName = '';
        $this->showTagModal = true;
    }

    public function closeTagModal(): void
    {
        $this->reset('showTagModal', 'tagName');
    }

    public function submitTag(): void
    {
        $this->validate([
            'tagName' => ['required', 'string', 'max:255'],
        ], [
            'tagName.required' => 'Please enter a tag name.',
        ], ['tagName' => 'Tag name']);

        $selectedIds = $this->scopedSelectedIds();

        if ($selectedIds === []) {
            session()->flash('error', 'Please select at least one student.');

            return;
        }

        $tag = SpatieTag::findOrCreate(trim($this->tagName), 'student');

        foreach ($selectedIds as $studentId) {
            $student = StudentUser::where('school_id', Auth::user()->school_id)->find($studentId);

            if ($student && ! $student->tags()->where('tags.id', $tag->id)->exists()) {
                $student->attachTag($tag);
            }
        }

        session()->flash('success', 'Tag assigned successfully');
        $this->closeTagModal();
    }

    // ------------------------------------------------------------------
    // Send Message
    // ------------------------------------------------------------------

    public function openMessageModal(): void
    {
        if (! $this->requireSelection()) {
            return;
        }

        $this->reset('subject', 'message', 'sendLater', 'executedAt');
        $this->showMessageModal = true;
    }

    public function closeMessageModal(): void
    {
        $this->reset('showMessageModal', 'subject', 'message', 'sendLater', 'executedAt');
    }

    public function sendMessage(): void
    {
        $this->validate([
            'subject' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:1000'],
            'executedAt' => [$this->sendLater ? 'required' : 'nullable'],
        ], [], ['subject' => 'Subject', 'message' => 'Message', 'executedAt' => 'Date and Time']);

        // SendMessageEventListener expects `selected` shaped as one array of
        // parent ids PER selected student (`foreach ($selected as $ids) { foreach ($ids as $parentId) ... }`),
        // matching the old List.vue, which pushed each student's `parent_id`
        // array (App\Http\Resources\User -- itself an array of parent ids for
        // that one student) as a single entry -- not a flattened/deduped list.
        $selectedIds = $this->scopedSelectedIds();

        if ($selectedIds === []) {
            session()->flash('error', 'Please select at least one student.');

            return;
        }

        $selectedStudents = StudentUser::where('school_id', Auth::user()->school_id)
            ->whereIn('id', $selectedIds)
            ->get()
            ->keyBy('id');
        $parentIdGroups = collect($selectedIds)->map(function ($studentId) use ($selectedStudents) {
            $student = $selectedStudents->get($studentId);

            return $student ? $student->parents->pluck('parent_id')->all() : [];
        })->all();

        $payload = (object) [
            'selected' => $parentIdGroups,
            'selectedUsers' => array_map('strval', $selectedIds),
            'subject' => $this->subject,
            'message' => $this->message,
            'send_later' => $this->sendLater,
            'executed_at' => $this->executedAt,
        ];

        event(new SendMessageEvent($payload, Auth::user()->school_id, Auth::user()->email, Auth::user()));

        session()->flash('success', trans('messages.message_success_msg'));
        $this->closeMessageModal();
        $this->selected = [];
    }

    // ------------------------------------------------------------------
    // Shift
    // ------------------------------------------------------------------

    public function openShiftModal(): void
    {
        if (! $this->requireSelection()) {
            return;
        }

        $this->reset('shiftStandard', 'shiftAckScope', 'shiftAckRecords', 'shiftAckIrreversible');
        $this->showShiftModal = true;
    }

    public function closeShiftModal(): void
    {
        $this->reset('showShiftModal', 'shiftStandard', 'shiftAckScope', 'shiftAckRecords', 'shiftAckIrreversible');
    }

    public function submitShift(): void
    {
        $this->validate([
            'shiftStandard' => ['required', Rule::exists('standards_link', 'id')->where('school_id', Auth::user()->school_id)],
        ], [
            'shiftStandard.required' => 'Please select a class to shift to.',
            'shiftStandard.exists' => 'Please select a valid class to shift to.',
        ]);

        if (! ($this->shiftAckScope && $this->shiftAckRecords && $this->shiftAckIrreversible)) {
            session()->flash('error', 'Please confirm all three acknowledgements before shifting.');

            return;
        }

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $selectedIds = $this->scopedSelectedIds();

        foreach ($selectedIds as $studentId) {
            $studentAcademic = StudentAcademic::where('user_id', $studentId)
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $academicYear->id)
                ->latest()
                ->first();

            if (! $studentAcademic) {
                continue;
            }

            if ($studentAcademic->standardLink_id != self::GRADUATING_STANDARD_LINK_ID) {
                $studentAcademic->standardLink_id = $this->shiftStandard;
                $studentAcademic->update();

                continue;
            }

            $user = User::where('id', $studentId)->where('school_id', $schoolId)->firstOrFail();
            $user->usergroup_id = 9;
            $user->save();

            $userprofile = Userprofile::where('user_id', $studentId)->first();
            $userprofile->usergroup_id = 9;
            $userprofile->save();

            $academicYearData = AcademicYear::where('id', $academicYear->id)->first();
            $passingSessionYear = explode('-', $academicYearData->name);

            $data = $user;
            $data['name'] = $user->userprofile->firstname;
            $data['passing_session'] = $passingSessionYear[1] ?? null;
            $data['current_studying'] = $academicYear->id;

            $this->CreateAlumni($data, '', 9, $schoolId, $user);
        }

        session()->flash('success', count($selectedIds).' students shifted successfully');
        $this->closeShiftModal();
        $this->selected = [];
    }

    // ------------------------------------------------------------------
    // Add Group
    // ------------------------------------------------------------------

    public function openGroupModal(): void
    {
        if (! $this->requireSelection()) {
            return;
        }

        $this->reset('groupId');
        $this->showGroupModal = true;
    }

    public function closeGroupModal(): void
    {
        $this->reset('showGroupModal', 'groupId');
    }

    public function submitGroup(): void
    {
        $this->validate([
            'groupId' => ['required', function ($attribute, $value, $fail) {
                if (! $this->schoolGroupsQuery()->whereKey($value)->exists()) {
                    $fail('Selected group invalid');
                }
            }],
        ], [
            'groupId.required' => 'Please select group',
        ]);

        $selectedIds = $this->scopedSelectedIds();

        if ($selectedIds === []) {
            session()->flash('error', 'Please select at least one student.');

            return;
        }

        $existingMembers = GroupMember::where('group_id', $this->groupId)
            ->whereIn('member_id', $selectedIds)
            ->pluck('member_id')
            ->toArray();

        if (count($existingMembers) > 0) {
            $studentNames = Userprofile::whereIn('user_id', $existingMembers)
                ->get(['firstname', 'lastname'])
                ->map(fn ($u) => $u->firstname.' '.$u->lastname)
                ->implode(', ');

            $this->addError('groupId', $studentNames.' already exist in this group.');

            return;
        }

        foreach ($selectedIds as $studentId) {
            GroupMember::create([
                'group_id' => $this->groupId,
                'member_id' => $studentId,
                'member_type' => 'student',
            ]);
        }

        session()->flash('success', 'Students added to group successfully');
        $this->closeGroupModal();
        $this->selected = [];
    }

    // ------------------------------------------------------------------
    // Add Fees Details (only when the optional gfee package is enabled)
    // ------------------------------------------------------------------

    public function feesEnabled(): bool
    {
        return SiteHelper::gfeeEnabled();
    }

    public function openFeesModal(): void
    {
        if (! $this->feesEnabled()) {
            return;
        }

        if (! $this->requireSelection()) {
            return;
        }

        $this->reset('feeId', 'paidOn', 'notifyParent');
        $this->showFeesModal = true;
    }

    public function closeFeesModal(): void
    {
        $this->reset('showFeesModal', 'feeId', 'paidOn', 'notifyParent');
    }

    protected function feeOptions()
    {
        if (! $this->feesEnabled()) {
            return collect();
        }

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $fees = Fee::where('school_id', $schoolId)
            ->where('academic_year_id', $academicYear->id)
            ->with('standardLink');

        if ($this->standard !== '') {
            $fees->where(function ($q) {
                $q->where('standardLink_id', $this->standard)->orWhereNull('standardLink_id');
            });
        }

        return $fees->get();
    }

    /**
     * Faithfully replicates the legacy FeePaymentAddRequest custom rules,
     * which (due to an unconditional return inside their foreach) only ever
     * validate the FIRST selected student, not every selected student.
     */
    public function submitFees(): void
    {
        if (! $this->feesEnabled()) {
            return;
        }

        $this->validate([
            'feeId' => ['required'],
            'paidOn' => ['required', 'date'],
        ], [
            'feeId.required' => 'Select Any One Fee',
            'paidOn.required' => 'Paid On is required',
        ]);

        if ($this->paidOn > date('Y-m-d')) {
            $this->addError('paidOn', 'Enter Valid Paid On');

            return;
        }

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $selectedIds = $this->scopedSelectedIds();

        if ($selectedIds === []) {
            session()->flash('error', 'Please select at least one student.');

            return;
        }

        $firstUserId = $selectedIds[0];
        $firstUser = User::where('id', $firstUserId)->where('school_id', $schoolId)->firstOrFail();
        $firstStandardLink = optional(optional($firstUser->studentAcademicLatest)->standardLink)->StandardSection;

        $fee = Fee::where('id', $this->feeId)->where('school_id', $schoolId)->first();

        if (! $fee) {
            $this->addError('feeId', 'Select Any One Fee');

            return;
        }
        $feeStandardLabel = $fee->standardLink_id === null ? '--' : optional($fee->standardLink)->StandardSection;

        if ($feeStandardLabel !== '--' && $feeStandardLabel !== $firstStandardLink) {
            $this->addError('feeId', 'Selected Fee is for class '.$feeStandardLabel);

            return;
        }

        $alreadyPaid = FeePayment::whereHas('fee', function ($q) use ($schoolId, $academicYear) {
            $q->where('school_id', $schoolId)->where('academic_year_id', $academicYear->id);
        })->where('fee_id', $this->feeId)->where('user_id', $firstUserId)->where('status', 1)->exists();

        if ($alreadyPaid) {
            $this->addError('feeId', 'Fee Payment Detail Already Exists');

            return;
        }

        $applicable = FeePayment::whereHas('fee', function ($q) use ($schoolId, $academicYear) {
            $q->where('school_id', $schoolId)->where('academic_year_id', $academicYear->id);
        })->where('fee_id', $this->feeId)->where('user_id', $firstUserId)->where('status', 0)->exists();

        if (! $applicable) {
            $this->addError('feeId', 'Fee Payment Not Applicable');

            return;
        }

        $count = 0;
        $feepayment = null;

        foreach ($selectedIds as $userId) {
            $user = User::where('id', $userId)->where('school_id', $schoolId)->first();

            if (! $user) {
                continue;
            }

            $standardLink = optional(optional($user->studentAcademicLatest)->standardLink)->StandardSection;

            $alreadyPaidForUser = FeePayment::whereHas('fee', function ($q) use ($schoolId, $academicYear) {
                $q->where('school_id', $schoolId)->where('academic_year_id', $academicYear->id);
            })->where('fee_id', $this->feeId)->where('user_id', $userId)->where('status', 1)->exists();

            if ($alreadyPaidForUser) {
                continue;
            }

            if ($feeStandardLabel !== $standardLink && $feeStandardLabel !== '--') {
                continue;
            }

            $existingUnpaid = FeePayment::whereHas('fee', function ($q) use ($schoolId, $academicYear) {
                $q->where('school_id', $schoolId)->where('academic_year_id', $academicYear->id);
            })->where('fee_id', $this->feeId)->where('user_id', $userId)->where('status', 0)->first();

            $feepayment = $existingUnpaid ?: new FeePayment;
            $feepayment->fee_id = $this->feeId;
            $feepayment->user_id = $userId;
            $feepayment->paid_amount = $fee->amount;
            $feepayment->paid_on = date('Y-m-d', strtotime($this->paidOn));
            $feepayment->status = 1;

            if ($this->notifyParent) {
                foreach ($user->parents as $parent) {
                    event(new SinglePushEvent([
                        'school_id' => $schoolId,
                        'user_id' => $parent->userParent->id,
                        'message' => 'Fee Payment Detail Added',
                        'type' => 'fee details',
                    ]));
                }
            }

            $feepayment->notify_parent = $this->notifyParent;
            $feepayment->created_by = Auth::id();
            $feepayment->updated_by = Auth::id();
            $feepayment->save();
            $count++;
        }

        $message = trans('messages.add_fee_success_msg', ['module' => 'Fee Payment Detail', 'count' => $count]);

        if ($feepayment) {
            $this->doActivityLog(
                $feepayment,
                Auth::user(),
                ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
                LOGNAME_ADD_FEEPAYMENTDETAIL,
                $message
            );
        }

        session()->flash('success', $message);
        $this->closeFeesModal();
        $this->selected = [];
    }

    // ------------------------------------------------------------------
    // Export
    // ------------------------------------------------------------------

    public function openExportModal(): void
    {
        $this->exportColumns = [];
        $this->showExportModal = true;
    }

    public function closeExportModal(): void
    {
        $this->reset('showExportModal', 'exportColumns');
    }

    /**
     * The school's configured "Additional Info" custom fields, offered as
     * their own export-modal section (keyed "custom_{id}" so
     * ExportMemberController can tell them apart from the fixed columns)
     * rather than merged into $exportableColumns -- this school already has
     * a legacy "Notes" profile field in that list, and a custom field can
     * easily share that same label, so they're kept visually separate
     * instead of showing two identically-labeled checkboxes.
     */
    protected function exportableCustomFieldColumns(): array
    {
        return CustomFieldHelper::getFieldsForEntity('student', Auth::user()->school_id)
            ->reject(fn (CustomField $field) => $field->field_type === 'file')
            ->mapWithKeys(fn (CustomField $field) => ["custom_{$field->id}" => $field->label])
            ->all();
    }

    public function toggleAllExportColumns(bool $checkAll): void
    {
        $allKeys = array_merge(array_keys($this->exportableColumns), array_keys($this->exportableCustomFieldColumns()));

        $this->exportColumns = $checkAll ? $allKeys : [];
    }

    public function submitExport()
    {
        session(['headings' => array_values($this->exportColumns)]);
        $this->closeExportModal();

        return redirect()->to(url('/admin/student/export').'?'.$this->filterQueryString());
    }

    protected function filterQueryString(): string
    {
        return http_build_query(array_filter([
            'alphabet' => $this->alphabet,
            'standard' => $this->standard,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'gender' => $this->gender,
            'date_of_birth' => $this->dateOfBirthMonth,
            'mobile_no' => $this->mobileNo,
            'email' => $this->email,
            'blood_group' => $this->bloodGroup,
            'transport' => $this->transport,
            'caste' => $this->caste,
            'admission_number' => $this->admissionNumber,
            'status' => $this->statusFilter,
            'tag' => $this->tag,
        ]));
    }

    public function render()
    {
        $students = $this->baseQuery()->paginate(24);

        $totalStudentCount = StudentUser::where('school_id', Auth::user()->school_id)
            ->ByRole(User::STUDENT_USERGROUP_ID)
            ->count();

        $schoolId = Auth::user()->school_id;

        return view('livewire.admin.student.student-list', [
            'students' => $students,
            'totalStudentCount' => $totalStudentCount,
            'standardLinks' => SiteHelper::getStandardLinkList($schoolId),
            'bloodGroups' => SiteHelper::getBloodGroups(),
            'transports' => SiteHelper::getTransportList(),
            'castes' => SiteHelper::getCasteList(),
            'tags' => SpatieTag::where('type', 'student')->orderBy('order_column')->get(),
            'groups' => $this->schoolGroupsQuery()->get(),
            'feesEnabled' => $this->feesEnabled(),
            'fees' => $this->showFeesModal ? $this->feeOptions() : collect(),
            'exportableColumns' => $this->exportableColumns,
            'exportableCustomFieldColumns' => $this->exportableCustomFieldColumns(),
        ]);
    }
}
