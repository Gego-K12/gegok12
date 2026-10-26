<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Helpers\SiteHelper;
use App\Http\Resources\LeaveHistory as LeaveHistoryResource;
use App\Models\TeacherLeaveApplication;
use App\Models\Users\TeacherUser;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Replaces leaveHistory.vue, which fetched GET /admin/teacher/show/leave/{name}
 * (TeacherShowController@showLeaveHistory).
 */
class LeaveHistory extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $name;

    public function mount(string $name)
    {
        $this->name = $name;
    }

    public function render()
    {
        $user = TeacherUser::where('name', $this->name)->first();
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $leaves = TeacherLeaveApplication::where([
            ['user_id', $user->id],
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
        ])->paginate(5)
            ->through(fn ($leave) => (new LeaveHistoryResource($leave))->toArray(request()));

        return view('livewire.admin.teacher.profile.leave-history', ['leaves' => $leaves]);
    }
}
