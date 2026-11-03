<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The Student Profile page's "Additional Info" tab -- previously rendered
 * inline at the bottom of the "Profile" (Overview) tab; split out into its
 * own tab here, matching the same custom-fields-as-a-tab pattern already
 * used on the admin Event Details page.
 */
class AdditionalInfo extends Component
{
    use ResolvesSchoolStudent;

    #[Locked]
    public string $name;

    #[Locked]
    public $entityId;

    #[Locked]
    public $schoolId;

    public function mount(string $name)
    {
        $this->name = $name;

        $user = $this->resolveSchoolStudentByName($name);

        $this->entityId = $user->id;
        $this->schoolId = $user->school_id;
    }

    public function render()
    {
        return view('livewire.admin.student.profile.additional-info');
    }
}
