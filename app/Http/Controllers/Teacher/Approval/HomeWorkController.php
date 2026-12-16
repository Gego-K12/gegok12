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
use App\Http\Resources\Homework as HomeworkResource;
use App\Http\Resources\StandardLink as StandardLinkResource;
use App\Http\Resources\Subject as SubjectResource;
use App\Models\Homework;
use App\Models\StandardLink;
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

class HomeWorkController extends Controller
{
    use Common;
    //
    use LogActivity;

    public function showList(Request $request, $status)
    {
        //
        $admin = Auth::id();
        $school_id = Auth::user()->school_id;
        $academic_year = SiteHelper::getAcademicYear($school_id);

        $homework = Homework::where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['status', $status],
        ])->orderBy('date', 'DESC');

        $approve_status = 'pending';

        if (! Auth::user()->hasRole('principal')) {
            $homework = $homework->where('teacher_id', Auth::id());
            $approve_status = 'approved';
        }

        // $homework=$homework->whereHas('homeworkApproval' ,function ($query) use ($approve_status) {
        //     $query->where('status',$approve_status);
        // });
        /*->orWhereHas('standardLink' , function ($q) use ($admin){
            $q->where('class_teacher_id',$admin);
        })*/ // code for class teacher
        if (count((array) \Request::getQueryString()) > 0) {
            if ($request->standardLink_id != '') {
                $homework = $homework->where('standardLink_id', $request->standardLink_id);
            }

            if ($request->search != '') {
                $homework = $homework->where('description', 'LIKE', '%'.$request->search.'%')->orWhereHas('subject', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%'.$request->search.'%');
                });
            }
        }
        $homework = $homework->orderBy('id', 'DESC')->paginate(10);
        $homeworklist = HomeworkResource::collection($homework);

        return $homeworklist;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('/teacher/homework/index');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function list()
    {
        //
        $school_id = Auth::user()->school_id;

        $academic_year = SiteHelper::getAcademicYear($school_id);

        $standardLinks = StandardLink::where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['class_teacher_id', Auth::id()],
        ])->pluck('id')->toArray();

        $teacherlinks = Teacherlink::where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['teacher_id', Auth::id()],
        ])->pluck('standardLink_id')->toArray();

        $standards = array_merge($standardLinks, $teacherlinks);

        $standardLink = StandardLink::whereIn('id', $standards)->get();

        $teacherlink = Teacherlink::where([['school_id', $school_id], ['academic_year_id', $academic_year->id], ['teacher_id', Auth::id()]])->whereIn('standardLink_id', $standards)->get();

        $standards = StandardLinkResource::collection($standardLink);

        $subjectlist = SubjectResource::collection($teacherlink)->groupby('standardLink_id');

        $array = [];

        $array['standardlist'] = $standards;
        $array['subjectlist'] = $subjectlist;

        return $array;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function create()
    {
        $standard = \Request::get('standardLink_id') ? \Request::get('standardLink_id') : '';

        return view('/teacher/homework/create', ['standard' => $standard]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function show($id)
    {
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/teacher/homework/show', ['homework' => $homework]);
    }

    public function view($id)
    {
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();
        $viewers = $homework->viewers()->latest()->paginate(10);

        return view('/teacher/homework/view', ['homework' => $homework, 'viewers' => $viewers]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/teacher/homework/edit', ['homework' => $homework]);
    }

    public function editList($id)
    {
        //
        $school_id = Auth::user()->school_id;

        $academic_year = SiteHelper::getAcademicYear($school_id);

        $standardLinks = StandardLink::where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['class_teacher_id', Auth::id()],
        ])->pluck('id')->toArray();

        $teacherlinks = Teacherlink::where([
            ['school_id', $school_id],
            ['academic_year_id', $academic_year->id],
            ['teacher_id', Auth::id()],
        ])->pluck('standardLink_id')->toArray();

        $standards = array_merge($standardLinks, $teacherlinks);

        $standardLink = StandardLink::whereIn('id', $standards)->get();

        $teacherlink = Teacherlink::where([['school_id', $school_id], ['academic_year_id', $academic_year->id], ['teacher_id', Auth::id()]])->whereIn('standardLink_id', $standards)->get();

        $standards = StandardLinkResource::collection($standardLink);

        $subjectlist = SubjectResource::collection($teacherlink)->groupby('standardLink_id');

        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        $array = [];

        $array['standardLink_id'] = $homework->standardLink_id;
        $array['standardLink_name'] = $homework->standardLink->StandardSection;
        $array['pending_count'] = $homework->PendingCount;
        $array['subject_id'] = $homework->subject_id;
        $array['teacher_id'] = $homework->teacher_id;
        $array['description'] = $homework->description;
        $array['date'] = date('Y-m-d', strtotime($homework->date));
        $array['attachment'] = $homework->attachment == null ? '' : $homework->AttachmentPath;
        $array['standardlist'] = $standards;
        $array['subjectlist'] = $subjectlist;
        $array['viewers'] = count($homework->viewers);
        $array['submission_date'] = date('Y-m-d', strtotime($homework->submission_date));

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
        $homework = Homework::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {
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
