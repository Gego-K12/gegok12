<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Http\Resources\ActivityLog as ActivityLogResource;
use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use App\Models\ActivityLog;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Replaces timeline.vue, which fetched GET /admin/teacher/show/activity/{name}
 * (TeacherShowController@showActivity).
 */
class Timeline extends Component
{
    use ResolvesSchoolTeacher, WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Locked]
    public string $name;

    public function mount(string $name)
    {
        $this->resolveSchoolTeacherByName($name);
        $this->name = $name;
    }

    public function render()
    {
        $user = $this->resolveSchoolTeacherByName($this->name, ['userprofile']);

        $logs = ActivityLog::where('causer_id', $user->id)
            ->orWhere('subject_id', optional($user->members->first())->id)
            ->paginate(5)
            ->through(fn ($log) => (new ActivityLogResource($log))->toArray(request()));

        return view('livewire.admin.teacher.profile.timeline', ['logs' => $logs]);
    }
}
