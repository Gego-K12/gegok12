<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\School;
use App\Models\SchoolDetail;
use Illuminate\Http\Response;

class AdmissionController extends Controller
{
    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create($slug)
    {
        $school = School::where('slug', $slug)->firstOrFail();

        // The view reads `$admission_open['meta_value']` ("1" shows the form,
        // "0" shows the close message). A past `admission_close_on` date
        // closes the form too, matching what AdmissionForm::submit() enforces.
        $openValue = SchoolDetail::where('school_id', $school->id)->where('meta_key', 'admission_open')->value('meta_value');
        if ((string) $openValue === '1' && ! Admission::isOpenForSchool($school->id)) {
            $openValue = '0';
        }
        $admission_open = ['meta_value' => $openValue];

        $logo = SchoolDetail::where('school_id', $school->id)->where('meta_key', 'school_logo')->first();
        $logo = $logo?->LogoPath;

        $closedetails = ['meta_value' => SchoolDetail::where('school_id', $school->id)->where('meta_key', 'admission_close_message')->value('meta_value')];

        return view('/pages/admission/admission', ['admission_open' => $admission_open, 'closedetails' => $closedetails, 'slug' => $slug, 'logo' => $logo]);
    }
}
