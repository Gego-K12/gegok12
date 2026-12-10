<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin;

use App\Exports\StaffAttendanceExport;
use App\Helpers\SiteHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\StaffAttendanceRequest;
use App\Http\Resources\AttendanceUser as AttendanceUserResource;
use App\Http\Resources\StaffAttendanceResource;
use App\Http\Resources\Teacherlist as TeacherlistResource;
use App\Models\AbsentReason;
use App\Models\Attendance;
use App\Models\TeacherLeaveApplication;
use App\Models\User;
use App\Models\Users\TeacherUser;
use App\Traits\AcademicProcess;
use App\Traits\Common;
use App\Traits\LogActivity;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Log;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Class StaffAttendanceController
 *
 * Handles staff attendance operations including
 * attendance creation, listing absentees, and
 * staff attendance reports for the admin module.
 */
class StaffAttendanceController extends Controller
{
    use AcademicProcess;
    use Common;
    use LogActivity;

    /**
     * Display a listing of the resource.
     *
     * Currently unused.
     *
     * @return Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the staff attendance list page.
     *
     * Returns active staff members for attendance
     * along with configured absent reasons.
     *
     * @return Response
     */
    public function list()
    {
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $staff = User::whereIn('usergroup_id', [5, 8, 10, 11, 12, 13])
            ->where([
                ['school_id', Auth::user()->school_id],
                ['status', 'active'],
            ])
            ->get()
            ->sortBy('userprofile.firstname')
            ->values();

        $stafflistResource = TeacherlistResource::collection($staff);
        // Convert Resource collection to array for JSON encoding in blade view
        $stafflist = $stafflistResource->toArray(request());

        $absentReasonlist = AbsentReason::where('status', 1)->get();

        if (request()->wantsJson()) {
            return response()->json([
                'stafflist' => $stafflist,
                'absentReasonlist' => $absentReasonlist,
            ]);
        }

        return view('/admin/staff_attendance/list', [
            'stafflist' => $stafflist,
            'absentReasonlist' => $absentReasonlist,
        ]);
    }

    /**
     * Show the staff attendance creation form.
     *
     * @return Response
     */
    public function create()
    {
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $staff = User::whereIn('usergroup_id', [5, 8, 10, 11, 12, 13])
            ->where([
                ['school_id', Auth::user()->school_id],
                ['status', 'active'],
            ])
            ->get()
            ->sortBy('userprofile.firstname')
            ->values();

        $stafflistResource = TeacherlistResource::collection($staff);
        // Convert Resource collection to array for JSON encoding in blade view
        $stafflist = $stafflistResource->toArray(request());

        $absentReasonlist = AbsentReason::where('status', 1)->get();

        return view('/admin/staff_attendance/create', [
            'stafflist' => $stafflist,
            'absentReasonlist' => $absentReasonlist,
        ]);
    }

    /**
     * Get staff with an approved leave covering the given date and session,
     * so the attendance form can show it as a reference alongside the
     * present/absent lists.
     *
     * @param  string  $date
     * @param  string  $session
     * @return \Illuminate\Support\Collection
     */
    public function approvedLeaves($date, $session)
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            abort(422, 'Invalid date');
        }

        $school_id = Auth::user()->school_id;

        $leaves = TeacherLeaveApplication::with(['teacher', 'absentReason', 'leaveType'])
            ->where('school_id', $school_id)
            ->whereNull('standardLink_id')
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $date)
            ->whereDate('to_date', '>=', $date)
            ->where(function ($query) use ($session) {
                $query->where('session', 'day')->orWhere('session', $session);
            })
            ->get();

        return $leaves->map(function ($leave) {
            return [
                'user_id' => $leave->user_id,
                'name' => $leave->teacher->FullName,
                'session' => ucfirst($leave->session),
                'leave_type' => optional($leave->leaveType)->name,
                'reason' => optional($leave->absentReason)->title,
                'remarks' => $leave->remarks,
            ];
        })->values();
    }

    /**
     * Show the staff register page (calendar + daily present/absent list).
     *
     * @return Response
     */
    public function register()
    {
        $academic_year = SiteHelper::getAcademicYear(Auth::user()->school_id);

        return view('/admin/staff_attendance/register', [
            'academicYearStart' => date('Y-m-d', strtotime($academic_year->start_date)),
            'today' => date('Y-m-d'),
        ]);
    }

    /**
     * Get the dates within a month that have staff attendance recorded, so
     * the register calendar can distinguish recorded from unrecorded days.
     *
     * @param  string  $month  Y-m
     * @return array
     */
    public function registerMonthSummary($month)
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            abort(422, 'Invalid month');
        }

        $school_id = Auth::user()->school_id;
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $recordedDates = Attendance::where('school_id', $school_id)
            ->whereNull('standardLink_id')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DATE(date) as recorded_date')
            ->distinct()
            ->pluck('recorded_date');

        return ['recordedDates' => $recordedDates];
    }

    /**
     * Get the present/absent status of every staff member for a given date.
     *
     * @param  string  $date
     * @return array
     */
    public function registerByDate($date)
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            abort(422, 'Invalid date');
        }

        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $staff = User::with(['userprofile', 'usergroup'])
            ->whereIn('usergroup_id', [5, 8, 10, 11, 12, 13])
            ->where([
                ['school_id', $school_id],
                ['status', 'active'],
            ])
            ->get()
            ->sortBy('userprofile.firstname');

        $attendanceByUser = Attendance::with('absentReason')
            ->where([
                ['school_id', $school_id],
                ['academic_year_id', $academic_year->id],
                ['date', $date],
                ['standardLink_id', null],
            ])
            ->get()
            ->groupBy('user_id');

        $sessionsRecorded = [
            'forenoon' => Attendance::where([['school_id', $school_id], ['date', $date], ['session', 'forenoon'], ['standardLink_id', null]])->exists(),
            'afternoon' => Attendance::where([['school_id', $school_id], ['date', $date], ['session', 'afternoon'], ['standardLink_id', null]])->exists(),
        ];

        $list = $staff->map(function ($member) use ($attendanceByUser) {
            $records = $attendanceByUser->get($member->id, collect());

            $sessions = [];
            foreach (['forenoon', 'afternoon'] as $session) {
                $record = $records->firstWhere('session', $session);

                $sessions[$session] = $record ? [
                    'status' => (bool) $record->status,
                    'reason' => $record->status ? null : optional($record->absentReason)->title,
                    'remarks' => $record->remarks,
                ] : null;
            }

            $recorded = array_filter($sessions);
            $overall = empty($recorded)
                ? 'not_recorded'
                : (collect($recorded)->every(fn ($s) => $s['status']) ? 'present' : 'absent');

            $profileRoute = (int) $member->usergroup_id === User::TEACHER_USERGROUP_ID
                ? '/admin/teacher/show/'
                : '/admin/staff/show/';

            return [
                'user_id' => $member->id,
                'name' => $member->FullName,
                'profile_url' => url($profileRoute.$member->name),
                'designation' => optional($member->usergroup)->name,
                'sessions' => $sessions,
                'overall' => $overall,
            ];
        })->values();

        return [
            'date' => $date,
            'sessionsRecorded' => $sessionsRecorded,
            'staff' => $list,
            'summary' => [
                'present' => $list->where('overall', 'present')->count(),
                'absent' => $list->where('overall', 'absent')->count(),
                'not_recorded' => $list->where('overall', 'not_recorded')->count(),
            ],
        ];
    }

    /**
     * Store staff attendance records.
     *
     * Creates attendance entries for staff,
     * logs the activity, and returns success response.
     *
     * @return array
     */
    public function store(StaffAttendanceRequest $request)
    {
        //
        try {
            $school_id = Auth::user()->school_id;
            $academic_year = SiteHelper::getAcademicYear($school_id);
            $admin = Auth::id();

            $attendance = $this->createStaffAttendance(
                $school_id,
                $academic_year->id,
                $admin,
                $request
            );

            $message = trans('messages.add_success_msg', ['module' => 'Attendance']);

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $attendance,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_ADD_ATTENDANCE,
                $message
            );

            $res['success'] = $message;

            return $res;
        } catch (Exception $e) {
            // Log::info($e->getMessage());
        }
    }

    /**
     * Get today absent staff count.
     *
     * @return array
     */
    public function staff()
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $absentees = Attendance::ByRole(5)->where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['date', date('Y-m-d')],
            ['status', 0],
        ])->count();

        return ['studentAbsentees' => $absentees];
    }

    /**
     * Get today absent staff list.
     *
     * @return AnonymousResourceCollection
     */
    public function stafflist()
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $absentees = Attendance::ByRole(5)->where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['date', date('Y-m-d')],
            ['status', 0],
        ])->get();

        $attendance = StaffAttendanceResource::collection($absentees);

        return $attendance;
    }

    /**
     * Get monthly attendance summary for a staff member.
     *
     * Calculates total absent days grouped by month
     * within the academic year.
     *
     * @param  string  $name
     * @return array
     */
    public function getStudentAttendance($name)
    {
        //
        $staff = User::where('name', $name)->first();

        $array = [];
        $academic_year = SiteHelper::getAcademicYear(Auth::user()->school_id);
        $startDate = date('Y-m-d', strtotime($academic_year->start_date));
        $endDate = date('Y-m-d', strtotime($academic_year->end_date));

        $attendances = Attendance::with('user')->where([
            ['school_id', Auth::user()->school_id],
            ['academic_year_id', $academic_year->id],
            ['user_id', $staff->id],
            ['status', 0],
            ['date', '>=', $startDate],
            ['date', '<=', $endDate],
        ])
            ->orderBy('date', 'DESC')
            ->get()
            ->groupBy([
                function ($attendance) {
                    return Carbon::parse($attendance->date)->format('M Y');
                },
                'user_id',
            ]);

        $i = 0;

        foreach ($attendances as $key => $attendance) {
            foreach ($attendance as $user_id => $value) {
                if ($attendance[$user_id] != null) {
                    $array['staff'][$key] = count($value) * 0.5;
                } else {
                    $array['staff'][$key] = 0;
                }
            }
            $i++;
        }

        return $array;
    }

    /**
     * Show detailed attendance records for a staff member.
     *
     * @param  string  $name
     * @return AnonymousResourceCollection
     */
    public function showAttendance($name)
    {
        //
        $staff = TeacherUser::where('name', $name)->first();

        $attendances = AttendanceUserResource::collection(
            $staff->AttendanceUserAbsent
        );

        return $attendances;
    }

    public function exportAttendance(Request $request, $name)
    {
        $staff = TeacherUser::where('name', $name)->firstOrFail();
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $filters = $request->only(['date_from', 'date_to', 'status', 'session']);

        return Excel::download(
            new StaffAttendanceExport($schoolId, $academicYear->id, $staff->id, $filters),
            'staff-attendance-'.$staff->name.'.xlsx'
        );
    }
}
