<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Http\Resources\UserDetail as UserDetailResource;
use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Overview extends Component
{
    use ResolvesSchoolStudent;

    #[Locked]
    public string $name;

    public array $details = [];

    public function mount(string $name)
    {
        $this->name = $name;

        $user = $this->resolveSchoolStudentByName($name, ['userprofile']);

        $this->details = (new UserDetailResource($user))->toArray(request());
    }

    public function render()
    {
        return view('livewire.admin.student.profile.overview');
    }
}
