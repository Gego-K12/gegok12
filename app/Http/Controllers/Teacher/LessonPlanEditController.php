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
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LessonPlanEditController extends Controller
{
    use Common;
    use LogActivity;

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        //
        $lessonplan = LessonPlan::where('id', $id)->first();

        return view('/teacher/lessonplan/edit', ['lessonplan' => $lessonplan]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
        try {
            $message = trans('messages.update_success_msg', ['module' => 'Lesson Plan']);

            return redirect()->back()->with('successmessage', $message);
        } catch (Exception $e) {
        }
    }
}
