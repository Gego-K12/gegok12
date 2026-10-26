<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Http\Resources\TeacherClasses as TeacherClassesResource;
use App\Models\Users\TeacherUser;
use Livewire\Component;

/**
 * Replaces classes.vue, which combined two endpoints:
 * GET /admin/teacher/show/classes/{name} (TeacherShowController@showClasses)
 * and GET /admin/teacher/show/classteacher/{name} (TeacherShowController@showClassTeacher).
 */
class Classes extends Component
{
    public string $name;

    public array $classes = [];

    public ?array $classTeacherOf = null;

    public function mount(string $name)
    {
        $this->name = $name;

        $user = TeacherUser::with(['teacherlink', 'standardLink'])->where('name', $name)->first();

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
