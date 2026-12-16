<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin\Approval;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\Approval\HomeworkTeacher as TeacherResource;
use App\Http\Resources\Homework as HomeworkResource;
use App\Http\Resources\Subject as SubjectResource;
use App\Models\Homework;
use App\Models\Teacherlink;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Log;

/**
 * Class HomeWorkController
 *
 * Controller for managing homework approvals and related actions
 * within the admin approval area.
 */
class HomeWorkController extends Controller
{
    use Common;
    use LogActivity;

    public function showList(Request $request, $status)
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $homeworks = Homework::where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
        ])
            ->where('status', $status);

        if (count((array) \Request::getQueryString()) > 0) {
            if ($request->standardLink_id != '') {
                $homeworks = $homeworks->where('standardLink_id', $request->standardLink_id);
            }

            if ($request->search != '') {
                $homeworks = $homeworks->where('description', 'LIKE', '%'.$request->search.'%')->orWhereHas('subject', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%'.$request->search.'%');
                });
            }
        }
        $homeworks = $homeworks->orderBy('id', 'DESC')->paginate(10);
        $homeworks = HomeworkResource::collection($homeworks);

        return $homeworks;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('/admin/homework/index');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function create()
    {
        $standard = \Request::get('standardLink_id') ? \Request::get('standardLink_id') : '';

        return view('/admin/homework/create', ['standard' => $standard]);
    }

    public function list()
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $standardLink = SiteHelper::getStandardLinkList($school_id);

        $teacherlink = Teacherlink::where([['school_id', $school_id], ['academic_year_id', $academic_year->id]])->get();

        $subjectlist = SubjectResource::collection($teacherlink)->groupby('standardLink_id');

        $teacherlist = TeacherResource::collection($teacherlink)->groupby(['standardLink_id', 'subject_id']);

        $array = [];

        $array['standardlist'] = $standardLink;
        $array['subjectlist'] = $subjectlist;
        $array['teacherlist'] = $teacherlist;

        return $array;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function show($id)
    {
        $homework = Homework::where('id', $id)->first();

        return view('/admin/homework/show', ['homework' => $homework]);
    }

    public function view($id)
    {
        $homework = Homework::where('id', $id)->first();
        $viewers = $homework->viewers()->latest()->paginate(10);

        return view('/admin/homework/view', ['homework' => $homework, 'viewers' => $viewers]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $homework = Homework::where('id', $id)->first();

        return view('/admin/homework/edit', ['homework' => $homework]);
    }

    public function editList($id)
    {
        //
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);
        $standardLink = SiteHelper::getStandardLinkList($school_id);

        $teacherlink = Teacherlink::where([['school_id', $school_id], ['academic_year_id', $academic_year->id]])->get();

        $subjectlist = SubjectResource::collection($teacherlink)->groupby('standardLink_id');

        $teacherlist = TeacherResource::collection($teacherlink)->groupby(['standardLink_id', 'subject_id']);

        $homework = Homework::where('id', $id)->first();

        $array = [];

        $array['standardLink_id'] = $homework->standardLink_id;
        $array['standardLink_name'] = $homework->standardLink->StandardSection;
        $array['pending_count'] = $homework->PendingCount;
        $array['subject_id'] = $homework->subject_id;
        $array['teacher_id'] = $homework->teacher_id;
        $array['description'] = $homework->description;
        $array['date'] = $homework->date == null ? null : date('Y-m-d', strtotime($homework->date));
        $array['show_date'] = $homework->date == null ? null : date('d-m-Y', strtotime($homework->date));
        $array['attachment'] = $homework->attachment == null ? '' : $homework->AttachmentPath;
        $array['standardlist'] = $standardLink;
        $array['subjectlist'] = $subjectlist;
        $array['teacherlist'] = $teacherlist;
        $array['submission_date'] = date('Y-m-d', strtotime($homework->submission_date));
        $array['viewers'] = count($homework->viewers);

        $array['status'] = $homework->status;

        return $array;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        try {
            $homework = Homework::where('id', $id)->first();
            if (Gate::allows('homework', $homework)) {
                $homework->delete();

                $admin = User::BySchool(Auth::user()->school_id)->ByRole(3)->first();

                if ($admin->id != Auth::id()) {
                    $data = [];

                    $data['user'] = $admin;
                    $data['details'] = trans('notification.homework_delete_success_msg');

                    event(new SingleNotificationEvent($data));

                    /*$array=[];

                    $array['school_id'] =  Auth::user()->school_id;
                    $array['user_id']   =  $admin->id;
                    $array['message']   = 'Assignment Deleted';
                    $array['type']      = 'assignment';

                    event(new SinglePushEvent($array));*/
                }

                $message = trans('messages.delete_success_msg', ['module' => 'Homework']);

                $ip = $this->getRequestIP();
                $this->doActivityLog(
                    $homework,
                    Auth::user(),
                    ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                    LOGNAME_DELETE_HOMEWORK,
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
