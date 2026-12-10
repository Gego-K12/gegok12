<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LessonPlanAddController extends Controller
{
    use Common;
    use LogActivity;

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
        return view('/teacher/lessonplan/create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        //
        try {
            $message = trans('messages.add_success_msg', ['module' => 'Lesson Plan']);

            return redirect()->back()->with('successmessage', $message);
        } catch (Exception $e) {
        }
    }
}
