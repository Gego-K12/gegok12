<?php

namespace App\Livewire\Teacher\Noticeboard;

use App\Helpers\SiteHelper;
use App\Models\StandardLink;
use App\Services\NoticeBoardReaderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class NoticeboardList
 *
 * Livewire port of the teacher portal's read-only Notice Board list
 * (`/teacher/notices`). The legacy `<notice-board-list>` Vue component's
 * `/teacher/notice/show/list` endpoint was actually dead: two identical
 * `Route::get('/notice/show/list', ...)` registrations existed in
 * routes/teacher.php (StandardsLinkController@showNotice, registered
 * first, and NoticeBoardController@list, which used this same
 * NoticeBoardReaderService correctly), so the first one silently won and
 * served all production traffic instead. That method had no teacher/class
 * scoping at all (every teacher saw every class's notices) and, like the
 * bug this service's docblock describes, used a bare orWhere() for the
 * "Show Expired" case that broke out of the school/academic-year
 * AND-grouping -- a cross-tenant data leak whenever that checkbox was
 * ticked. This port uses the already-correct (if previously unreachable)
 * NoticeBoardController@list logic instead of reproducing that bug.
 */
class NoticeboardList extends Component
{
    use WithPagination;

    public string $paginationTheme = 'tailwind';

    public string $standardLinkId = '';

    public string $search = '';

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

    protected function classOptions()
    {
        return StandardLink::where('school_id', Auth::user()->school_id)->get()
            ->map(fn ($standardLink) => ['id' => $standardLink->id, 'standard_section' => $standardLink->StandardSection]);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $standardLinkIds = app(NoticeBoardReaderService::class)->standardLinksForTeacher(
            $schoolId,
            $academicYear->id,
            Auth::id()
        );

        $notices = app(NoticeBoardReaderService::class)->paginatedList(
            schoolId: $schoolId,
            academicYearId: $academicYear->id,
            standardLinkIds: $standardLinkIds,
            includeNullScope: true,
            excludeTeacherType: false,
            includeExpired: $this->showExpired,
            standardLinkFilter: $this->standardLinkId !== '' ? (int) $this->standardLinkId : null,
            search: $this->search !== '' ? $this->search : null,
        );

        $notices = $notices->through(fn ($notice) => [
            'id' => $notice->id,
            'title' => $notice->title,
            'description' => $notice->description,
            'publish_date' => date('d-m-Y H:i:s', strtotime($notice->publish_date)),
            'expire_date' => date('d-m-Y H:i:s', strtotime($notice->expire_date)),
            'attachment_file' => $notice->attachment_file ? $notice->AttachmentPath : null,
        ]);

        return view('livewire.teacher.noticeboard.noticeboard-list', [
            'notices' => $notices,
            'classOptions' => $this->classOptions(),
        ]);
    }
}
