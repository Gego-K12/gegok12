<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use PDF;

class LessonPlanController extends Controller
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
        return view('/teacher/lessonplan/index');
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
        $lessonplan = $this->findSchoolLessonPlan($id);
        $query = \Request::getQueryString();

        return view('/teacher/lessonplan/show', ['lessonplan' => $lessonplan, 'query' => $query]);
    }

    public function print($id)
    {
        $lessonplan = $this->findSchoolLessonPlan($id);

        try {

            $hour = date('H', strtotime($lessonplan->duration));
            $minutes = date('i', strtotime($lessonplan->duration));
            if ($hour == '00') {
                $duration = $minutes.' minutes';
            } elseif ($minutes == '00') {
                $duration = $hour.' hours';
            } else {
                $duration = $hour.' hours '.$minutes.' minutes';
            }

            $array['class'] = $lessonplan->teacherlink->standardLink->StandardSection;
            $array['subject'] = $lessonplan->teacherlink->subject->name;
            $array['unit_no'] = $lessonplan->unit_no;
            $array['unit_name'] = $lessonplan->unit_name;
            $array['description'] = $lessonplan->description;
            $array['title'] = $lessonplan->title;
            $array['duration'] = $duration;
            $array['objective'] = $lessonplan->objective;
            $array['materials_required'] = $lessonplan->materials_required;
            $array['introduction'] = $lessonplan->introduction;
            $array['procedure'] = $lessonplan->procedure;
            $array['conclusion'] = $lessonplan->conclusion;
            $array['notes'] = $lessonplan->notes;
            $array['assessment'] = $lessonplan->assessment;
            $array['modification'] = $lessonplan->modification;

            $pdf = PDF::loadView('/teacher/lessonplan/print', $array);

            $folder = Auth::user()->school->slug.'/lessonplan';
            $filename = str_replace(' ', '_', $array['title']).'_'.$array['class'].'.pdf';

            $this->putContents($folder.'/'.$filename, $pdf->output());

            $message = trans('messages.print_success_msg', ['module' => 'Lesson Plan']);

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $lessonplan,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_PRINT_LESSON_PLAN,
                $message
            );

            return $pdf->download($filename);
        } catch (Exception $e) {
        }
    }

    /**
     * Load a lesson plan only if its teacher-link belongs to the current school.
     */
    private function findSchoolLessonPlan($id): LessonPlan
    {
        return LessonPlan::where('id', $id)
            ->whereHas('teacherlink', function ($query) {
                $query->where('school_id', Auth::user()->school_id);
            })
            ->firstOrFail();
    }
}
