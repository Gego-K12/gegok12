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
 * Shell for the Teacher/Staff Profile page's tab strip -- mirrors
 * App\Livewire\Admin\Student\Profile\ProfileTabs, replacing
 * ProfileTab.vue + Teleport (resources/assets/js/components/teacher/profile/
 * ProfileTab.vue) and the per-tab Vue components it loaded. Only mounts the
 * active tab's Livewire component, so switching tabs queries fresh data
 * instead of every tab eagerly fetching on page load like the Vue version did.
 *
 * Shared between the Teacher and Staff (non-teaching) profile pages, exactly
 * like ProfileTab.vue was (its `mode` prop) -- every tab here is backed by
 * TeacherUser::where('name', ...), which has no usergroup scope, so it
 * resolves any user regardless of role. "Assigned Classes" and "Leave
 * History" are teacher-only, matching ProfileTab.vue's `v-if="mode=='teacher'"`.
 */
class ProfileTabs extends Component
{
    use ResolvesSchoolTeacher;

    public const TABS = [
        'overview' => 'admin.teacher.profile.overview',
        'additional' => 'admin.teacher.profile.additional-info',
        'timeline' => 'admin.teacher.profile.timeline',
        'classes' => 'admin.teacher.profile.classes',
        'leave' => 'admin.teacher.profile.leave-history',
        'notes' => 'admin.teacher.profile.notes',
        'documents' => 'admin.teacher.profile.documents',
        'bank' => 'admin.teacher.profile.bank-details',
        'attendance' => 'admin.teacher.profile.attendance',
        'library' => 'admin.teacher.profile.library-activity',
        'qualification' => 'admin.teacher.profile.qualification',
    ];

    public const LABELS = [
        'overview' => 'Profile',
        'additional' => 'Additional Info',
        'timeline' => 'Timeline',
        'classes' => 'Assigned Classes',
        'leave' => 'Leave History',
        'notes' => 'Notes',
        'documents' => 'Documents',
        'bank' => 'Bank Details',
        'attendance' => 'Attendance',
        'library' => 'Library Activities',
        'qualification' => 'Qualification',
    ];

    public const STAFF_EXCLUDED_TABS = ['classes', 'leave'];

    #[Locked]
    public string $name;

    #[Locked]
    public string $mode = 'teacher';

    public string $activeTab = 'overview';

    public function mount(string $name, string $mode = 'teacher')
    {
        // 404 unless the member belongs to the signed-in admin's school.
        $this->resolveSchoolTeacherByName($name);

        $this->name = $name;
        $this->mode = $mode;

        if (! array_key_exists($this->activeTab, $this->visibleTabs())) {
            $this->activeTab = 'overview';
        }
    }

    protected function visibleTabs(): array
    {
        $tabs = self::TABS;

        if ($this->mode === 'staff') {
            foreach (self::STAFF_EXCLUDED_TABS as $excluded) {
                unset($tabs[$excluded]);
            }
        }

        return $tabs;
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, $this->visibleTabs())) {
            $this->activeTab = $tab;
        }
    }

    public function render()
    {
        $tabs = $this->visibleTabs();

        return view('livewire.admin.teacher.profile.profile-tabs', [
            'tabs' => $tabs,
            'labels' => self::LABELS,
            'activeComponent' => $tabs[$this->activeTab] ?? null,
        ]);
    }
}
