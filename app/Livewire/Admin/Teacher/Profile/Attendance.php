<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Helpers\SiteHelper;
use App\Http\Resources\AttendanceUser as AttendanceUserResource;
use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use App\Models\Attendance as AttendanceModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Replaces attendance.vue + monthlyRecord.vue + staffRecord.vue. The Vue
 * version toggled these two via a separate "type" bus event (not the
 * "dataProfileTab" event the other tabs used); here it's just a local
 * sub-tab on the same component.
 *
 * Monthly Record ported from StaffAttendanceController@getStudentAttendance
 * (GET /admin/teacher/attendances/show/{name}); Staff Record ported from
 * StaffAttendanceController@showAttendance (GET /admin/teacher/show/attendance/{name}).
 */
class Attendance extends Component
{
    use ResolvesSchoolTeacher, WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Locked]
    public string $name;

    public string $subTab = 'monthly';

    public array $monthly = [];

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $statusFilter = '';

    public string $sessionFilter = '';

    public function mount(string $name)
    {
        $this->name = $name;

        $teacher = $this->resolveSchoolTeacherByName($name);

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $startDate = date('Y-m-d', strtotime($academicYear->start_date));
        $endDate = date('Y-m-d', strtotime($academicYear->end_date));

        $records = AttendanceModel::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['user_id', $teacher->id],
            ['status', 0],
            ['date', '>=', $startDate],
            ['date', '<=', $endDate],
        ])->orderBy('date', 'DESC')->get()
            ->groupBy(fn ($attendance) => Carbon::parse($attendance->date)->format('M Y'));

        foreach ($records as $month => $items) {
            $this->monthly[$month] = count($items) * 0.5;
        }
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSessionFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('dateFrom', 'dateTo', 'statusFilter', 'sessionFilter');
        $this->resetPage();
    }

    public function setSubTab(string $tab): void
    {
        $this->subTab = $tab;
    }

    /**
     * Unlike $teacher->AttendanceUserAbsent (status=0 only, an absence
     * log -- see Student\Profile\Attendance, which keeps that narrower
     * behavior), "Staff Record" here is meant to mirror the full
     * Present/Absent history shown on the Staff Attendance Register, so
     * it queries every recorded session instead of just the absences.
     */
    protected function staffRecordsQuery()
    {
        $teacher = $this->resolveSchoolTeacherByName($this->name);
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $query = AttendanceModel::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['user_id', $teacher->id],
        ]);

        if ($this->dateFrom !== '') {
            $query->whereDate('date', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('date', '<=', $this->dateTo);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->sessionFilter !== '') {
            $query->where('session', $this->sessionFilter);
        }

        return $query->orderBy('date', 'DESC');
    }

    public function exportUrl(): string
    {
        return url('/admin/teacher/show/attendance/'.$this->name.'/export').'?'.http_build_query([
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'status' => $this->statusFilter,
            'session' => $this->sessionFilter,
        ]);
    }

    public function render()
    {
        $staffRecords = $this->staffRecordsQuery()->paginate(10)
            ->through(fn ($attendance) => (new AttendanceUserResource($attendance))->toArray(request()));

        return view('livewire.admin.teacher.profile.attendance', [
            'staffRecords' => $staffRecords,
        ]);
    }
}
