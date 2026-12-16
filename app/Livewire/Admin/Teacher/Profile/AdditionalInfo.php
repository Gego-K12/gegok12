<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Teacher\Profile;

use App\Livewire\Admin\Teacher\Profile\Concerns\ResolvesSchoolTeacher;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Shared by the Teacher and Staff profile pages (see ProfileTabs); $mode
 * picks which school-configured "Additional Info" fields apply, since
 * CustomFieldHelper tracks 'teacher' and 'staff' as separate entity types.
 */
class AdditionalInfo extends Component
{
    use ResolvesSchoolTeacher;

    #[Locked]
    public string $name;

    #[Locked]
    public $entityId;

    #[Locked]
    public $schoolId;

    #[Locked]
    public string $entityType = 'teacher';

    public function mount(string $name, string $mode = 'teacher')
    {
        $this->name = $name;
        $this->entityType = $mode === 'staff' ? 'staff' : 'teacher';

        $user = $this->resolveSchoolTeacherByName($name);

        $this->entityId = $user->id;
        $this->schoolId = $user->school_id;
    }

    public function render()
    {
        return view('livewire.admin.teacher.profile.additional-info');
    }
}
