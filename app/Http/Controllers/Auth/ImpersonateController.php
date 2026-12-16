<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\Common;
use Exception;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Log;

class ImpersonateController extends Controller
{
    use Common;

    /**
     * Sign in as a teacher of the admin's school.
     */
    public function impersonate($id)
    {
        Auth::user()->setImpersonating($this->impersonationTarget($id)->id);

        return redirect('/teacher/dashboard');
    }

    /**
     * Sign in as a librarian of the admin's school.
     */
    public function librarianimpersonate($id)
    {
        Auth::user()->setImpersonating($this->impersonationTarget($id)->id);

        return redirect('/library/dashboard');
    }

    /**
     * Sign in as a student of the admin's school.
     */
    public function studentimpersonate($id)
    {
        Auth::user()->setImpersonating($this->impersonationTarget($id)->id);

        return redirect('/student/dashboard');
    }

    /**
     * The user a school admin may sign in as: someone in the admin's own school
     * who is not a site admin, school admin or school sub-admin.
     *
     * Anything else 404s, so ids from other schools can't be probed.
     */
    private function impersonationTarget($id): User
    {
        return User::where('school_id', Auth::user()->school_id)
            ->whereNotIn('usergroup_id', [
                User::SITEADMIN_USERGROUP_ID,
                User::SITESUBADMIN_USERGROUP_ID,
                User::SCHOOLADMIN_USERGROUP_ID,
                User::SCHOOLSUBADMIN_USERGROUP_ID,
            ])
            ->findOrFail($id);
    }

    public function schoolAdminimpersonate($id)
    {
        try {
            $user = User::find($id);

            $is_admin = $this->is_admin($user->id);
            if ($is_admin == true) {
                Auth::user()->setImpersonating($user->id);
            } else {
                \Session::put('Impersonate disabled for this user.');
            }

            return redirect('/admin/dashboard');
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function stopImpersonate()
    {
        try {
            $user = User::where('id', Auth::user()->id)->first();
            Auth::user()->stopImpersonating();
            if ($user->usergroup_id == 5) {
                return redirect('/teacher/dashboard');
            } elseif ($user->usergroup_id == 3) {
                return redirect('/superadmin/dashboard');

                // return redirect('/admin/dashboard');
            } elseif ($user->usergroup_id == 6) {
                return redirect('/student/dashboard');
            } elseif ($user->usergroup_id == 8) {
                return redirect('/library/dashboard');
            } elseif ($user->usergroup_id == User::RECEPTIONIST_USERGROUP_ID) {
                return redirect('/receptionist/dashboard');
            } elseif ($user->usergroup_id == User::ACCOUNTANT_USERGROUP_ID) {
                return redirect('/accountant/dashboard');
            }
            /*elseif ($user->usergroup_id == 1)
            {
                return redirect('/superadmin/dashboard');
            } */
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }
}
