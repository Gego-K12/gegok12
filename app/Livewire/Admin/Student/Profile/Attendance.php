<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Http\Resources\AttendanceUser as AttendanceUserResource;
use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Attendance extends Component
{
    use ResolvesSchoolStudent;

    #[Locked]
    public string $name;

    public array $attendances = [];

    public function mount(string $name)
    {
        $this->name = $name;

        $student = $this->resolveSchoolStudentByName($name);

        $this->attendances = $student->AttendanceUserAbsent
            ->map(fn ($item) => (new AttendanceUserResource($item))->toArray(request()))
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.student.profile.attendance');
    }
}
