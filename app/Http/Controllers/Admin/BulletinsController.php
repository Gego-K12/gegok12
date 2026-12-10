<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bulletin;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Class BulletinsController
 *
 * Controller for the school bulletin/magazine feature. Listing, creating,
 * and deleting are handled by the Livewire components mounted in
 * resources/views/admin/bulletins/{index,create}.blade.php
 * (App\Livewire\Admin\Magazine\{MagazineList,MagazineForm}); this
 * controller now only serves the page shells and the file download.
 */
class BulletinsController extends Controller
{
    use Common;
    use LogActivity;

    public function index()
    {
        return view('/admin/bulletins/index');
    }

    public function create()
    {
        return view('/admin/bulletins/create');
    }

    public function downloadattachments(Request $request, $id)
    {
        $bulletin = Bulletin::where('id', $id)->first();
        if (Gate::allows('bulletin', $bulletin)) {
            $file = $bulletin->bulletin_file;
            $path = $this->getFilePathforDownload(env('FILESYSTEM_DISK'), $file);
            $name = 'bulletin_year'.'_'.$bulletin->year.'.pdf';
            $headers = [
                'Content-Disposition' => 'attachment; filename="'.$name.'"',
            ];

            $message = trans('messages.download_success_msg', ['module' => 'Magazine']);

            $ip = $this->getRequestIP();
            $this->doActivityLog(
                $bulletin,
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                LOGNAME_DOWNLOAD_MAGAZINE,
                $message
            );

            return \Response::make($path, 200, $headers);
        } else {
            abort(403);
        }
    }
}
