<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\StandardLink;

use App\Helpers\SiteHelper;
use App\Models\Attendance;
use App\Models\Events;
use App\Models\ExamSchedule;
use App\Models\Homework;
use App\Models\Notes as NotesModel;
use App\Models\StandardLink;
use App\Models\Teacherlink;
use App\Models\Timetable;
use App\Models\Users\StudentUser;
use App\Services\NoticeBoardReaderService;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\NotesProcess;
use Carbon\Carbon;
use Gegok12\Videoroom\Models\VideoConference;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class ClassQuickTabs
 *
 * Livewire port of the admin Class Details page's tabs. Fees, WallBoard,
 * and Groups stay on the legacy <class-tab> Vue component for now (Groups
 * in particular has several overlapping half-built implementations that
 * need reconciling before it's worth porting).
 */
class ClassQuickTabs extends Component
{
    use Common, LogActivity, NotesProcess, WithPagination;

    public string $paginationTheme = 'tailwind';

    #[Locked]
    public int $standardLinkId;

    public string $activeTab = 'notice';

    public string $attendanceView = 'monthly';

    public string $selectedMonth = '';

    public ?string $absenteesFor = null;

    public string $notes = '';

    #[Locked]
    public ?int $editingNoteId = null;

    public function mount(int $standardLinkId): void
    {
        $this->standardLinkId = $standardLinkId;
        $this->selectedMonth = Carbon::now()->format('m-Y');
    }

    protected function standardLink(): StandardLink
    {
        $standardLink = StandardLink::where('id', $this->standardLinkId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
        abort_unless(Gate::allows('standardlink', $standardLink), 403);

        return $standardLink;
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function setAttendanceView(string $view): void
    {
        $this->attendanceView = $view;
        $this->absenteesFor = null;
    }

    public function updatedSelectedMonth(): void
    {
        $this->absenteesFor = null;
        $this->dispatch('attendance-chart-updated', chart: $this->loadChartData());
    }

    public function showAbsentees(string $idDate): void
    {
        $this->absenteesFor = $idDate;
    }

    public function closeAbsentees(): void
    {
        $this->absenteesFor = null;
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
     * Load a note attached to this class in the current user's school.
     */
    protected function findClassNote($id): NotesModel
    {
        $standardLink = $this->standardLink();

        $note = NotesModel::where('id', $id)
            ->where('school_id', $standardLink->school_id)
            ->where('entity_id', $standardLink->id)
            ->where('entity_name', StandardLink::class)
            ->firstOrFail();
        abort_unless(Gate::allows('note', $note), 403);

        return $note;
    }

    public function editNote(int $id): void
    {
        $note = $this->findClassNote($id);

        $this->notes = $note->notes;
        $this->editingNoteId = $id;
    }

    public function cancelEditNote(): void
    {
        $this->reset('notes', 'editingNoteId');
    }

    public function saveNote(): void
    {
        $standardLink = $this->standardLink();
        $this->validate();

        $userId = Auth::id();

        if ($this->editingNoteId === null) {
            $note = $this->createNotes($this->notes, $standardLink->school_id, $this->standardLinkId, StandardLink::class, $userId, $userId);
        } else {
            $note = $this->findClassNote($this->editingNoteId);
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

        $this->reset('notes', 'editingNoteId');
    }

    public function deleteNote(int $id): void
    {
        $note = $this->findClassNote($id);
        $note->delete();

        $this->doActivityLog(
            $note,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_NOTE,
            'Notes Deleted Successfully'
        );

        if ($this->editingNoteId === $id) {
            $this->reset('notes', 'editingNoteId');
        }
    }

    protected function loadTeachers()
    {
        $this->standardLink();
        $academicYear = SiteHelper::getAcademicYear(Auth::user()->school_id);

        return Teacherlink::with(['teacher.userprofile', 'subject'])
            ->where([
                ['school_id', Auth::user()->school_id],
                ['academic_year_id', $academicYear->id],
                ['standardLink_id', $this->standardLinkId],
            ])->get()->map(fn ($link) => [
                'teacher_avatar' => optional($link->teacher->userprofile)->AvatarPath,
                'teacher_name' => $link->teacher->name,
                'teacher_fullname' => $link->teacher->FullName,
                'subject_name' => optional($link->subject)->name,
            ]);
    }

    protected function loadStudents()
    {
        $this->standardLink();
        $academicYear = SiteHelper::getAcademicYear(Auth::user()->school_id);

        return StudentUser::with('userprofile')
            ->where([['school_id', Auth::user()->school_id], ['status', '!=', 'exit']])
            ->whereHas('studentAcademic', function ($query) use ($academicYear) {
                $query->where('academic_year_id', $academicYear->id);
            })->ByRole(6)->ByStandard($this->standardLinkId)->get()
            ->sortBy('userprofile.firstname')
            ->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'fullname' => $user->FullName,
                'avatar' => optional($user->userprofile)->AvatarPath,
                'class' => optional(optional($user->studentAcademicLatest)->standardLink)->StandardSection,
            ]);
    }

    protected function loadTimetable(): array
    {
        $this->standardLink();
        $academicYear = SiteHelper::getAcademicYear(Auth::user()->school_id);

        $rows = Timetable::where([
            ['school_id', Auth::user()->school_id],
            ['academic_year_id', $academicYear->id],
            ['standardLink_id', $this->standardLinkId],
        ])->get();

        return [
            'rows' => $rows,
            'periodCount' => $rows->isNotEmpty() ? count($rows->first()->schedule ?? []) : 0,
        ];
    }

    protected function loadEvents()
    {
        $standardLink = $this->standardLink();

        $events = Events::where('standard_id', $standardLink->id)
            ->where('school_id', $standardLink->school_id);
        if (! config('gexam.enabled', false)) {
            $events->where('category', '!=', 'exam');
        }

        return $events->orderBy('start_date', 'DESC')->get()->map(fn ($event) => [
            'id' => $event->id,
            'title' => $event->title,
            'organised_by' => $event->organised_by ? ucfirst(trim($event->organised_by)) : null,
            'image' => $event->ImagePath,
            'start_date' => date('d M Y h:i:s a', strtotime($event->start_date)),
            'end_date' => date('d M Y h:i:s a', strtotime($event->end_date)),
        ]);
    }

    protected function loadMonthOptions(): array
    {
        $academicYear = SiteHelper::getAcademicYear(Auth::user()->school_id);
        $months = [];
        $start = strtotime('last month', strtotime($academicYear->start_date));
        $end = strtotime($academicYear->end_date);

        while (($start = strtotime('next month', $start)) <= $end) {
            $months[] = ['id' => date('m-Y', $start), 'name' => date('M Y', $start)];
        }

        return $months;
    }

    protected function selectedMonthRange(): array
    {
        $date = Carbon::createFromFormat('m-Y', $this->selectedMonth);

        return [$date->copy()->firstOfMonth()->format('Y-m-d'), $date->copy()->lastOfMonth()->format('Y-m-d')];
    }

    protected function loadMonthlyAttendance()
    {
        $this->standardLink();
        [$startDate, $endDate] = $this->selectedMonthRange();
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $records = Attendance::with(['user', 'absentReason', 'recordedby'])
            ->where([
                ['school_id', $schoolId],
                ['academic_year_id', $academicYear->id],
                ['standardLink_id', $this->standardLinkId],
                ['status', 0],
                ['date', '>=', $startDate],
                ['date', '<=', $endDate],
            ])->orderBy('date', 'DESC')->get();

        return $records
            ->groupBy(fn ($record) => Carbon::parse($record->date)->format('d M Y').'|'.$record->session)
            ->map(function ($group) {
                $first = $group->first();
                $recordedBy = $first->recordedby;

                return [
                    'id_date' => Carbon::parse($first->date)->format('d_m_y').'_'.$first->session,
                    'date' => Carbon::parse($first->date)->format('d M Y'),
                    'session' => ucfirst($first->session),
                    'count' => $group->count(),
                    'recorded_by' => $recordedBy
                        ? ($recordedBy->FullName ?: ucfirst($recordedBy->name))
                        : null,
                    'created_at' => date('d M Y', strtotime($first->created_at)),
                    'students' => $group->map(fn ($record) => [
                        'user_name' => $record->user->name,
                        'user_fullname' => $record->user->FullName,
                        'reason' => optional($record->absentReason)->title,
                        'remarks' => $record->remarks,
                    ])->values()->all(),
                ];
            })->values();
    }

    protected function loadChartData(): array
    {
        $this->standardLink();
        [$startDate, $endDate] = $this->selectedMonthRange();
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $records = Attendance::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['standardLink_id', $this->standardLinkId],
            ['date', '>=', $startDate],
            ['date', '<=', $endDate],
        ])->orderBy('date', 'DESC')->get();

        $dates = [];
        $forenoonPresent = $forenoonAbsent = $afternoonPresent = $afternoonAbsent = [];

        foreach ($records->groupBy(fn ($record) => Carbon::parse($record->date)->format('d M Y')) as $date => $dayRecords) {
            $dates[] = $date;
            $bySession = $dayRecords->groupBy('session');

            $forenoon = $bySession->get('forenoon', collect())->groupBy('status');
            $afternoon = $bySession->get('afternoon', collect())->groupBy('status');

            $forenoonPresent[] = $forenoon->get(1, collect())->count();
            $forenoonAbsent[] = $forenoon->get(0, collect())->count();
            $afternoonPresent[] = $afternoon->get(1, collect())->count();
            $afternoonAbsent[] = $afternoon->get(0, collect())->count();
        }

        return [
            'dates' => $dates,
            'forenoon_present' => $forenoonPresent,
            'forenoon_absent' => $forenoonAbsent,
            'afternoon_present' => $afternoonPresent,
            'afternoon_absent' => $afternoonAbsent,
        ];
    }

    protected function loadStudentAttendance(): array
    {
        $this->standardLink();
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $startDate = date('Y-m-d', strtotime($academicYear->start_date));
        $endDate = date('Y-m-d', strtotime($academicYear->end_date));

        $records = Attendance::with('user')->where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['standardLink_id', $this->standardLinkId],
            ['status', 0],
            ['date', '>=', $startDate],
            ['date', '<=', $endDate],
        ])->orderBy('date', 'DESC')->get()->groupBy([
            fn ($record) => Carbon::parse($record->date)->format('M Y'),
            'user_id',
        ]);

        $months = [];
        $students = [];

        foreach ($records as $month => $byUser) {
            $months[] = $month;
            foreach ($byUser as $sessions) {
                $user = $sessions->first()->user;
                $students[$user->name] ??= ['fullname' => $user->FullName, 'months' => []];
                $students[$user->name]['months'][$month] = $sessions->count() * 0.5;
            }
        }

        return ['months' => $months, 'students' => $students];
    }

    protected function loadAttendanceViewData(): array
    {
        $data = ['monthOptions' => $this->loadMonthOptions()];

        if ($this->attendanceView === 'student') {
            $data['studentAttendance'] = $this->loadStudentAttendance();

            return $data;
        }

        $monthlyAttendance = $this->loadMonthlyAttendance();

        $data['chartData'] = $this->loadChartData();
        $data['monthlyAttendance'] = $monthlyAttendance;
        $data['absentees'] = $this->absenteesFor
            ? $monthlyAttendance->firstWhere('id_date', $this->absenteesFor)
            : null;

        return $data;
    }

    protected function loadNotices()
    {
        $standardLink = $this->standardLink();
        $academicYear = SiteHelper::getAcademicYear($standardLink->school_id);

        $notices = app(NoticeBoardReaderService::class)->paginatedList(
            schoolId: $standardLink->school_id,
            academicYearId: $academicYear->id,
            standardLinkIds: null,
            includeNullScope: false,
            excludeTeacherType: false,
            standardLinkFilter: $this->standardLinkId,
        );

        return $notices->through(fn ($notice) => [
            'title' => $notice->title,
            'description' => $notice->description,
            'publish_date' => date('d-m-Y H:i:s', strtotime($notice->publish_date)),
            'expire_date' => date('d-m-Y H:i:s', strtotime($notice->expire_date)),
            'attachment_file' => $notice->attachment_file ? $notice->AttachmentPath : null,
        ]);
    }

    protected function loadHomeworks()
    {
        $standardLink = $this->standardLink();
        $academicYear = SiteHelper::getAcademicYear($standardLink->school_id);

        return Homework::where([
            ['school_id', $standardLink->school_id],
            ['academic_year_id', $academicYear->id],
            ['standardLink_id', $this->standardLinkId],
            ['status', 'approved'],
        ])->orderBy('id', 'DESC')->get()->map(fn ($homework) => [
            'id' => $homework->id,
            'description' => $homework->description,
            'date' => date('d-m-Y', strtotime($homework->date)),
            'submission_date' => $homework->submission_date ? date('d-m-Y', strtotime($homework->submission_date)) : '',
            'attachment' => $homework->attachment ? $homework->AttachmentPath : null,
            'pending_count' => $homework->PendingCount,
        ]);
    }

    protected function examScheduleClass(): ?string
    {
        if (class_exists('Gegok12\Exam\Models\ExamSchedule')) {
            return \Gegok12\Exam\Models\ExamSchedule::class;
        }

        return class_exists(ExamSchedule::class) ? ExamSchedule::class : null;
    }

    protected function examsGroupedByExam($exams)
    {
        return $exams->map(fn ($exam) => [
            'exam_id' => $exam->exam_id,
            'exam_name' => $exam->exam->name,
            'subject_name' => $exam->subject->name,
            'start_time' => date('d M Y h:i:s a', strtotime($exam->start_time)),
        ])->groupBy('exam_id');
    }

    protected function loadUpcomingExams()
    {
        $standardLink = $this->standardLink();
        $examScheduleClass = $this->examScheduleClass();

        if ($examScheduleClass === null) {
            return collect();
        }

        $academicYear = SiteHelper::getAcademicYear($standardLink->school_id);

        $exams = $examScheduleClass::whereHas('exam', fn ($q) => $q->where('academic_year_id', $academicYear->id))
            ->where('standard_id', $standardLink->id)
            ->where('start_time', '>=', date('Y-m-d H:i:s'))
            ->orderBy('start_time', 'ASC')->get();

        return $this->examsGroupedByExam($exams);
    }

    protected function loadPastExams()
    {
        $standardLink = $this->standardLink();
        $examScheduleClass = $this->examScheduleClass();

        if ($examScheduleClass === null) {
            return collect();
        }

        $academicYear = SiteHelper::getAcademicYear($standardLink->school_id);
        $startDate = date('Y-m-d H:i:s', strtotime($academicYear->start_date));

        $exams = $examScheduleClass::whereHas('exam', fn ($q) => $q->where('academic_year_id', $academicYear->id))
            ->where('standard_id', $standardLink->id)
            ->whereBetween('start_time', [$startDate, date('Y-m-d H:i:s')])
            ->orderBy('start_time', 'ASC')->get();

        return $this->examsGroupedByExam($exams);
    }

    protected function loadNotes()
    {
        $standardLink = $this->standardLink();

        return NotesModel::where([
            ['school_id', $standardLink->school_id],
            ['entity_id', $standardLink->id],
            ['entity_name', StandardLink::class],
        ])->orderByDesc('id')->get();
    }

    protected function loadOnlineClasses()
    {
        $standardLink = $this->standardLink();

        if (! class_exists('Gegok12\Videoroom\Models\VideoConference')) {
            return null;
        }

        $academicYear = SiteHelper::getAcademicYear($standardLink->school_id);

        $conferences = VideoConference::where([
            ['school_id', $standardLink->school_id],
            ['academic_year_id', $academicYear->id],
            ['standard', $standardLink->id],
        ])->orderBy('created_at', 'DESC')->paginate(10, pageName: 'conferencePage');

        return $conferences->through(fn ($conference) => [
            'id' => $conference->id,
            'title' => $conference->name,
            'description' => $conference->description,
            'created_by' => optional($conference->userInfo)->FullName,
            'subject' => $conference->subject_id ? optional($conference->subject)->name : '',
            'joining_date' => $conference->joining_date ? date('d-m-Y', strtotime($conference->joining_date)) : '',
            'start_time' => $conference->joining_date ? date('h:i A', strtotime($conference->joining_date)) : '',
            'status' => $conference->status,
            'compose_status' => $conference->compose_status,
        ]);
    }

    public function render()
    {
        $data = match ($this->activeTab) {
            'teachers' => ['teachers' => $this->loadTeachers()],
            'students' => ['students' => $this->loadStudents()],
            'timetable' => ['timetable' => $this->loadTimetable()],
            'events' => ['events' => $this->loadEvents()],
            'attendance' => $this->loadAttendanceViewData(),
            'notice' => ['notices' => $this->loadNotices()],
            'homework' => ['homeworks' => $this->loadHomeworks()],
            'upcomingExams' => ['exams' => $this->loadUpcomingExams()],
            'pastExams' => ['exams' => $this->loadPastExams()],
            'notes' => ['tasks' => $this->loadNotes()],
            'onlineClass' => ['conferences' => $this->loadOnlineClasses()],
            default => [],
        };

        return view('livewire.admin.standard-link.class-quick-tabs', $data);
    }
}
