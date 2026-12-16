<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Teacher;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\LeaveApproveRequest;
use App\Http\Resources\Teacher\Leave as LeaveResource;
use App\Models\TeacherLeaveApplication;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Log;

class LeaveController extends Controller
{
    use Common;
    use LogActivity;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function pendingCount()
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $pending_count = SiteHelper::getPendingLeaveCount($school_id, $academic_year->id, Auth::id());

        return $pending_count;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
        if (Auth::user()->hasRole('leave_applier')) {
            $user_type = 'apply';
        } elseif (Auth::user()->hasRole('leave_checker')) {
            $user_type = 'check';
        }

        return view('teacher/leave/index', ['user_type' => $user_type]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function myList(Request $request)
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $application = TeacherLeaveApplication::where([
            ['user_id', Auth::id()],
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
        ]);
        if ($request->status != null) {
            $application = $application->where('status', $request->status);
        }
        $application = $application->orderBy('id', 'DESC')->paginate(10);

        $application = LeaveResource::collection($application);

        return $application;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function myIndex()
    {
        //
        return view('teacher/leave/myleaves');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
        return view('teacher/leave/create');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function view($id)
    {
        //
        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/teacher/leave/show', ['leave' => $leave]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        //
        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/teacher/leave/edit', ['leave' => $leave]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        //
        // Only the applicant may cancel their own leave application.
        $leave = TeacherLeaveApplication::where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        try {

            $leave->status = 'cancelled';
            $leave->save();

            $leave->delete();

            $message = trans('messages.delete_success_msg', ['module' => 'Leave Application']);

            $data = [];

            $reportingTo = TeacherProfile::where('user_id', Auth::id())->value('reporting_to');
            $user = $reportingTo ? User::find($reportingTo) : null;
            if ($user && $user->id != Auth::id()) {
                $data['user'] = $user;
                $data['details'] = trans('notification.delete_success_msg', ['user' => Auth::user()->FullName, 'module' => 'Leave Application']);

                event(new SingleNotificationEvent($data));
            }

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $leave,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_DELETE_LEAVEAPPLICATION,
                $message
            );

            session()->flash('successmessage', $message);
            $res['success'] = $message;

            return $res;
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function approveList($id)
    {
        //
        $array = [];
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', $school_id)->firstOrFail();

        $array['teacher_name'] = $leave->teacher->FullName;
        $array['from_date'] = date('d-m-Y', strtotime($leave->from_date));
        $array['to_date'] = date('d-m-Y', strtotime($leave->to_date));
        $array['reason_id'] = $leave->absentReason->title;
        $array['remarks'] = $leave->remarks;
        $array['leave_type_id'] = $leave->leaveType->name;
        $array['session'] = ucfirst($leave->session);

        return $array;
    }

    public function approveCreate($id)
    {
        //
        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/teacher/leave/approvecreate', ['leave' => $leave]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     */
    public function approveStore(LeaveApproveRequest $request, $id)
    {
        //
        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {

            $leave->comments = $request->comments;
            $leave->approved_by = Auth::id();
            $leave->approved_on = date('Y-m-d');
            $leave->status = 'approved';

            $leave->save();

            $message = trans('messages.approve_success_msg', ['module' => 'Leave Application']);

            $this->LeaveNotification($leave->user_id, $leave->status);

            /* $data = [];

             $user = User::where('id',$leave->user_id)->first();
             $data['user'] = $user;
             $data['details'] = trans('notification.approve_success_msg',['user' => Auth::user()->FullName , 'module' => 'Leave Application']);

             event(new SingleNotificationEvent($data));*/

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $leave,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_APPROVE_LEAVEAPPLICATION,
                $message
            );
            $res['success'] = $message;

            return $res;
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    public function rejectCreate($id)
    {
        //
        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/teacher/leave/rejectcreate', ['leave' => $leave]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     */
    public function rejectStore(LeaveApproveRequest $request, $id)
    {
        //
        $leave = TeacherLeaveApplication::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {

            $leave->comments = $request->comments;
            $leave->approved_by = Auth::id();
            $leave->approved_on = date('Y-m-d');
            $leave->status = 'cancelled';

            $leave->save();

            $message = trans('messages.reject_success_msg', ['module' => 'Leave Application']);

            $this->LeaveNotification($leave->user_id, $leave->status);

            /*$data = [];

            $user = User::where('id',$leave->user_id)->first();
            $data['user'] = $user;
            $data['details'] = trans('notification.reject_success_msg',['user' => Auth::user()->FullName , 'module' => 'Leave Application']);

            event(new SingleNotificationEvent($data));*/

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $leave,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_REJECT_LEAVEAPPLICATION,
                $message
            );
            $res['success'] = $message;

            return $res;
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    public function LeaveNotification($teacher_id, $status)
    {
        $teacher = User::find($teacher_id);

        $array = [];
        $array['school_id'] = Auth::user()->school_id;
        $array['user_id'] = $teacher->id;
        $array['message'] = trans('notification.leave_status_msg', ['status' => ucfirst($status)]);
        $array['type'] = 'leave';

        event(new SinglePushEvent($array));

        $data = [];

        $data['user'] = $teacher;
        $data['details'] = trans('notification.leave_status_msg', ['status' => ucfirst($status)]);

        event(new SingleNotificationEvent($data));
    }
}
