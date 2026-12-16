<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Http\Resources\Discipline as DisciplineResource;
use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Discipline extends Component
{
    use ResolvesSchoolStudent;

    #[Locked]
    public string $name;

    public array $disciplines = [];

    public function mount(string $name)
    {
        $this->name = $name;

        $student = $this->resolveSchoolStudentByName($name, ['disciplineUser', 'disciplineTeacher']);

        $this->disciplines = $student->disciplineUser
            ->map(fn ($item) => (new DisciplineResource($item))->toArray(request()))
            ->all();
    }

    public function render()
    {
        return view('livewire.admin.student.profile.discipline');
    }
}
