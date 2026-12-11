<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Http\Resources\TeacherDetail as TeacherDetailResource;
use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Replaces myprofile.vue (resources/assets/js/components/teacher/profile/myprofile.vue),
 * which fetched GET /admin/teacher/show/details/{name} (TeacherShowController@showDetails).
 */
class Overview extends Component
{
    use ResolvesSchoolTeacher;

    #[Locked]
    public string $name;

    public array $details = [];

    public function mount(string $name)
    {
        $this->name = $name;

        $user = $this->resolveSchoolTeacherByName($name, ['standardLink']);

        $this->details = (new TeacherDetailResource($user))->toArray(request());
    }

    public function render()
    {
        return view('livewire.admin.teacher.profile.overview');
    }
}
