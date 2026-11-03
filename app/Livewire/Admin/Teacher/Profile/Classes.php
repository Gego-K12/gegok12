<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Http\Resources\TeacherClasses as TeacherClassesResource;
use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Replaces classes.vue, which combined two endpoints:
 * GET /admin/teacher/show/classes/{name} (TeacherShowController@showClasses)
 * and GET /admin/teacher/show/classteacher/{name} (TeacherShowController@showClassTeacher).
 */
class Classes extends Component
{
    use ResolvesSchoolTeacher;

    #[Locked]
    public string $name;

    public array $classes = [];

    public ?array $classTeacherOf = null;

    public function mount(string $name)
    {
        $this->name = $name;

        $user = $this->resolveSchoolTeacherByName($name, ['teacherlink', 'standardLink']);

        $this->classes = TeacherClassesResource::collection($user->teacherlink)->toArray(request());

        if ($user->standardLink) {
            $this->classTeacherOf = [
                'standard' => $user->standardLink->StandardName,
                'section' => $user->standardLink->section->name,
            ];
        }
    }

    public function render()
    {
        return view('livewire.admin.teacher.profile.classes');
    }
}
