<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Teacher\Approval;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\TeacherProfile;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Log;

class AssignmentController extends Controller
{
    use Common;
    use LogActivity;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
        return view('/teacher/assignment/index');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function list()
    {

        /*if(Auth::user()->hasRole('principal'))
        {
            $array['standardLinklist'] = SiteHelper::getStandardLinkList(Auth::user()->school_id);
        }
        else
        {*/
        $array = SiteHelper::getStandardSubjectList(Auth::user()->school_id, Auth::id());
        // }

        return $array;
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
        return view('/teacher/assignment/create');
    }

    public function view($id)
    {
        $assignment = Assignment::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        $viewers = $assignment->viewers()->latest()->paginate(10);

        return view('/teacher/assignment/view', ['assignment' => $assignment, 'viewers' => $viewers]);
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
        $assignment = Assignment::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        if ($assignment->status != 'completed') {
            return view('/teacher/assignment/edit', ['assignment' => $assignment]);
        }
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
        $assignment = Assignment::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {
            if (Gate::allows('assignment', $assignment)) {
                $assignment->status = 'cancel';
                $assignment->save();

                $assignment->delete();

                $academic_year = SiteHelper::getAcademicYear(Auth::user()->school_id);
                $principal = TeacherProfile::with('user')->where([['school_id', Auth::user()->school_id], ['academic_year_id', $academic_year->id], ['designation', 'principal']])->first();

                $data = [];

                $data['user'] = $principal->user;
                $data['details'] = trans('notification.teacher_assignment_delete_msg');

                event(new SingleNotificationEvent($data));

                $array = [];

                $array['school_id'] = Auth::user()->school_id;
                $array['message'] = 'Assignment Deleted';
                $array['type'] = 'assignment';

                event(new SinglePushEvent($array));

                $message = trans('messages.delete_success_msg', ['module' => 'Assignment']);

                $ip = $this->getRequestIP();
                $this->doActivityLog(
                    $assignment,
                    Auth::user(),
                    ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                    LOGNAME_DELETE_ASSIGNMENT,
                    $message
                );
                $res['success'] = $message;

                return $res;
            } else {
                abort(403);
            }
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
