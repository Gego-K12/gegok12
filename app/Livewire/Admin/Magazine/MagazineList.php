<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Magazine;

use App\Helpers\SiteHelper;
use App\Models\Bulletin;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

class MagazineList extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $bulletin = Bulletin::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($bulletin, 404);

        $bulletin->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Magazine']);

        $this->doActivityLog(
            $bulletin,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_MAGAZINE,
            $message
        );

        $this->alert('success', $message);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $magazines = Bulletin::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
        ])
            ->when($this->search !== '', fn ($query) => $query->where('name', 'LIKE', '%'.$this->search.'%'))
            ->orderBy('year', 'DESC')
            ->paginate(12);

        return view('livewire.admin.magazine.magazine-list', ['magazines' => $magazines]);
    }
}
