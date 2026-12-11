<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Http\Resources\API\BookLending as BookLendingResource;
use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Replaces libraryactivity.vue, which fetched GET /admin/teacher/show/libraryactivity/{name}
 * (TeacherShowController@showBookLent).
 */
class LibraryActivity extends Component
{
    use ResolvesSchoolTeacher;

    #[Locked]
    public string $name;

    public array $lent = [];

    public function mount(string $name)
    {
        $this->name = $name;

        $teacher = $this->resolveSchoolTeacherByName($name, ['lending']);

        $this->lent = BookLendingResource::collection($teacher->lending)->toArray(request());
    }

    public function render()
    {
        return view('livewire.admin.teacher.profile.library-activity');
    }
}
