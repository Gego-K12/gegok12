<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Noticeboard;

use App\Helpers\SiteHelper;
use App\Models\NoticeBoard;
use App\Services\NoticeBoardReaderService;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class NoticeboardList
 *
 * Livewire port of the admin Notice Board list page
 * (`/admin/notices`, `resources/views/admin/noticeboard/index.blade.php`).
 * Reuses NoticeBoardReaderService directly (the same service the legacy
 * JSON endpoint called), so the query logic -- shared with every other
 * role dashboard that reads this service -- doesn't get re-derived here.
 * The Create/Edit forms (`/admin/notice/add`, `/admin/notice/edit/{id}`)
 * are separate pages with their own Vue components and stay untouched;
 * this component only covers list/search/filter/delete.
 */
class NoticeboardList extends Component
{
    use Common, LivewireAlert, LogActivity, WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $search = '';

    public string $standardLinkId = '';

    public bool $showExpired = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStandardLinkId(): void
    {
        $this->resetPage();
    }

    public function updatingShowExpired(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->standardLinkId = '';
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        $notice = NoticeBoard::where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
        abort_unless(Gate::allows('notice', $notice), 403);

        $notice->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Notice']);
        $this->doActivityLog(
            $notice,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_NOTICE,
            $message
        );

        $this->alert('success', $message);
    }

    protected function classOptions()
    {
        return SiteHelper::getStandardLinkList(Auth::user()->school_id) ?? collect();
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $notices = app(NoticeBoardReaderService::class)->paginatedList(
            schoolId: $schoolId,
            academicYearId: $academicYear->id,
            standardLinkIds: null,
            includeNullScope: false,
            excludeTeacherType: false,
            includeExpired: $this->showExpired,
            standardLinkFilter: $this->standardLinkId !== '' ? (int) $this->standardLinkId : null,
            search: $this->search !== '' ? $this->search : null,
        );

        $notices = $notices->through(fn ($notice) => [
            'id' => $notice->id,
            'type' => ucfirst($notice->type),
            'class_name' => $notice->standardLink_id ? optional($notice->standardLink)->StandardSection : '--',
            'title' => $notice->title,
            'description' => $notice->description,
            'publish_date' => date('d-m-Y H:i:s', strtotime($notice->publish_date)),
            'expire_date' => date('d-m-Y H:i:s', strtotime($notice->expire_date)),
            'attachment_file' => $notice->attachment_file ? $notice->AttachmentPath : null,
        ]);

        return view('livewire.admin.noticeboard.noticeboard-list', [
            'notices' => $notices,
            'classOptions' => $this->classOptions(),
        ]);
    }
}
