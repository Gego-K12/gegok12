<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Http\Controllers\Controller;
use App\Models\Discipline;
use App\Models\StandardLink;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Log;

/**
 * Class DisciplineController
 *
 * Controller for managing discipline records: listing, creating,
 * updating, notifying parents and deleting discipline entries.
 */
class DisciplineController extends Controller
{
    use Common;
    use LogActivity;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        //
        $academic_year = SiteHelper::getAcademicYear(Auth::user()->school_id);
        $standardLink = StandardLink::with('standard', 'section')->where('school_id', Auth::user()->school_id)->get();
        $disciplines = Discipline::where([['school_id', Auth::user()->school_id], ['academic_year_id', $academic_year->id]]);
        if ($request->type != '') {
            $disciplines = $disciplines->where('type', $request->type);
        }

        if ($request->class != '') {
            $disciplines = $disciplines->whereHas('user', function ($query) use ($request) {
                $query->whereHas('studentAcademicLatest', function ($query) use ($request) {
                    $query->where('standardLink_id', $request->class);
                });
            });
        }

        $disciplines = $disciplines->latest()->paginate(10);

        return view('/admin/discipline/index', ['disciplines' => $disciplines, 'standardLinks' => $standardLink]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
        return view('/admin/discipline/create');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        //
        $discipline = Discipline::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/admin/discipline/show', ['discipline' => $discipline]);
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
        $discipline = Discipline::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/admin/discipline/edit', ['discipline' => $discipline]);
    }

    public function updateStatus(Request $request, $id)
    {
        //
        $discipline = Discipline::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {

            $discipline->notify_parents = $request->status;

            $discipline->save();

            if ($discipline->notify_parents == 1) {
                if ($discipline->type == 'discipline') {
                    $type = 'discipline';
                } else {
                    $type = 'performance';
                }

                $student = User::where('id', $discipline->user_id)->first();
                foreach ($student->parents as $parent) {
                    $array = [];

                    $array['school_id'] = $discipline->school_id;
                    $array['user_id'] = $parent->userParent->id;
                    $array['message'] = 'New '.$type.' Record Received';
                    $array['type'] = $type;

                    event(new SinglePushEvent($array));
                }

                $data = [];

                $data['user'] = $student;
                $data['details'] = 'New '.$type.' Record Received';

                event(new SingleNotificationEvent($data));
            }

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $discipline,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_EDIT_DISCIPLINE,
                trans('messages.update_success_msg', ['module' => 'Discipline'])
            );

            $message = trans('messages.update_success_msg', ['module' => 'Discipline']);

            return redirect('/admin/disciplines')->with('successmessage', $message);
        } catch (Exception $e) {
            Log::info($e->getMessage());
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
        $discipline = Discipline::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {

            if ($discipline->notify_parents == 1) {
                $student = User::where('id', $discipline->user_id)->first();
                foreach ($student->parents as $parent) {
                    $array = [];

                    $array['school_id'] = $discipline->school_id;
                    $array['user_id'] = $parent->userParent->id;
                    $array['message'] = 'Discipline Complaint Deleted';
                    $array['type'] = 'discipline';

                    event(new SinglePushEvent($array));
                }

                $data = [];

                $data['user'] = $student;
                $data['details'] = trans('notification.discipline_delete_success_msg');

                event(new SingleNotificationEvent($data));
            }

            $discipline->delete();

            $message = trans('messages.delete_success_msg', ['module' => 'Discipline']);

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $discipline,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_DELETE_DISCIPLINE,
                $message
            );

            return redirect()->back()->with('successmessage', $message);
        } catch (Exception $e) {
        }
    }
}
