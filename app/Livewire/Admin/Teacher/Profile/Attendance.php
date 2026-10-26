<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Helpers\SiteHelper;
use App\Http\Resources\AttendanceUser as AttendanceUserResource;
use App\Models\Attendance as AttendanceModel;
use App\Models\Users\TeacherUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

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
    public string $name;

    public string $subTab = 'monthly';

    public array $monthly = [];

    public array $staffRecords = [];

    public function mount(string $name)
    {
        $this->name = $name;

        $teacher = TeacherUser::where('name', $name)->first();

        $this->staffRecords = AttendanceUserResource::collection($teacher->AttendanceUserAbsent)->toArray(request());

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

    public function setSubTab(string $tab): void
    {
        $this->subTab = $tab;
    }

    public function render()
    {
        return view('livewire.admin.teacher.profile.attendance');
    }
}
