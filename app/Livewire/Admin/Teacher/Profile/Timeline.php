<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Http\Resources\ActivityLog as ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\Users\TeacherUser;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Replaces timeline.vue, which fetched GET /admin/teacher/show/activity/{name}
 * (TeacherShowController@showActivity).
 */
class Timeline extends Component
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
        $user = TeacherUser::with('userprofile')->where('name', $this->name)->first();

        $logs = ActivityLog::where('causer_id', $user->id)
            ->orWhere('subject_id', optional($user->members->first())->id)
            ->paginate(5)
            ->through(fn ($log) => (new ActivityLogResource($log))->toArray(request()));

        return view('livewire.admin.teacher.profile.timeline', ['logs' => $logs]);
    }
}
