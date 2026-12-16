<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TelephoneDirectory;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Log;

class TelephoneDirectoryController extends Controller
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
        return view('/admin/telephonedirectory/index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
        return view('/admin/telephonedirectory/create');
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
        $telephonedirectory = TelephoneDirectory::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/admin/telephonedirectory/show', ['telephonedirectory' => $telephonedirectory]);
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
        $telephonedirectory = TelephoneDirectory::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        return view('/admin/telephonedirectory/edit', ['telephonedirectory' => $telephonedirectory]);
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
        $telephonedirectory = TelephoneDirectory::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

        try {
            $telephonedirectory->delete();

            $message = trans('messages.delete_success_msg', ['module' => 'Telephone Directory']);

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $telephonedirectory,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_DELETE_telephonedirectory,
                $message
            );

            $res['success'] = $message;

            return $res;
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
