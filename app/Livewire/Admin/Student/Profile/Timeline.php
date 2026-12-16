<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Http\Resources\ActivityLog as ActivityLogResource;
use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Timeline extends Component
{
    use ResolvesSchoolStudent, WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Locked]
    public string $name;

    public function mount(string $name)
    {
        $this->name = $name;

        $user = $this->resolveSchoolStudentByName($name, ['userprofile']);

        abort_unless(Gate::allows('member', $user), 403);
    }

    public function render()
    {
        $user = $this->resolveSchoolStudentByName($this->name, ['userprofile']);

        $logs = ActivityLog::where('subject_id', $user->userprofile->id)
            ->orWhere('subject_id', $user->members[0]['id'])
            ->paginate(5)
            ->through(fn ($log) => (new ActivityLogResource($log))->toArray(request()));

        return view('livewire.admin.student.profile.timeline', ['logs' => $logs]);
    }
}
