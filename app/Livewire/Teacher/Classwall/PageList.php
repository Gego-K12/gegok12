<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Classwall;

use App\Events\Notification\SingleNotificationEvent;
use App\Helpers\SiteHelper;
use App\Models\ClassRoomPage;
use App\Models\ClassRoomPageDetail;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Class PageList
 *
 * Livewire port of the teacher portal's Class Wall Pages page
 * (`/teacher/classwall/pages`), i.e. the `<page-list mode="teacher">` Vue
 * component, mirroring App\Http\Controllers\Teacher\PagesController@list
 * and PageDetailsController@follow/like/dislike.
 *
 * The original list card's "edit"/"delete" menu items pointed at
 * `/teacher/classwall/page/edit/{id}` and a DELETE to
 * `/classwall/page/delete/{id}` -- neither route is registered anywhere in
 * routes/teacher.php (only list/index/showList/show/follow/like/dislike
 * are), so those two menu items already 404'd for every teacher. They're
 * dropped here rather than ported as dead links; the page name links
 * straight to the (real, working) Show page instead of hiding it behind a
 * kebab menu that no longer has anything else in it.
 */
class PageList extends Component
{
    use Common, LogActivity, WithPagination;

    protected function scopedPage(int $pageId): ClassRoomPage
    {
        return ClassRoomPage::where('id', $pageId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    protected function pageDetailFor(ClassRoomPage $page): ClassRoomPageDetail
    {
        return ClassRoomPageDetail::firstOrNew([
            'user_id' => Auth::id(),
            'page_id' => $page->id,
        ]);
    }

    protected function notifyOwner(ClassRoomPage $page, string $details): void
    {
        $owner = User::find($page->created_by);
        if ($owner && $owner->id != Auth::id()) {
            event(new SingleNotificationEvent(['user' => $owner, 'details' => $details]));
        }
    }

    public function toggleFollow(int $pageId, int $value): void
    {
        $page = $this->scopedPage($pageId);
        $detail = $this->pageDetailFor($page);
        $detail->is_following = $value;
        $detail->status = 1;
        $detail->save();

        $message = $value == 1
            ? trans('messages.follow_success_msg', ['page' => $page->page_name])
            : trans('messages.unfollow_success_msg', ['page' => $page->page_name]);
        $details = $value == 1
            ? trans('notification.page_follow_success_msg', ['user' => Auth::user()->FullName, 'page' => $page->page_name])
            : trans('notification.page_unfollow_success_msg', ['user' => Auth::user()->FullName, 'page' => $page->page_name]);
        $this->notifyOwner($page, $details);

        $this->doActivityLog($page, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_FOLLOW_PAGE, $message);
    }

    public function like(int $pageId, int $value): void
    {
        $page = $this->scopedPage($pageId);
        $detail = $this->pageDetailFor($page);
        $detail->like = $value;
        $detail->status = 1;
        $detail->save();

        $message = $value == 1
            ? trans('messages.like_success_msg', ['page' => $page->page_name])
            : trans('messages.remove_like_success_msg', ['page' => $page->page_name]);
        $details = $value == 1
            ? trans('notification.page_like_success_msg', ['user' => Auth::user()->FullName, 'page' => $page->page_name])
            : trans('notification.page_remove_like_success_msg', ['user' => Auth::user()->FullName, 'page' => $page->page_name]);
        $this->notifyOwner($page, $details);

        $this->doActivityLog($page, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_LIKE_PAGE, $message);
    }

    public function dislike(int $pageId, int $value): void
    {
        $page = $this->scopedPage($pageId);
        $detail = $this->pageDetailFor($page);
        $detail->dislike = $value;
        $detail->status = 1;
        $detail->save();

        $message = $value == 1
            ? trans('messages.unlike_success_msg', ['page' => $page->page_name])
            : trans('messages.remove_unlike_success_msg', ['page' => $page->page_name]);
        $details = $value == 1
            ? trans('notification.page_unlike_success_msg', ['user' => Auth::user()->FullName, 'page' => $page->page_name])
            : trans('notification.page_remove_unlike_success_msg', ['user' => Auth::user()->FullName, 'page' => $page->page_name]);
        $this->notifyOwner($page, $details);

        $this->doActivityLog($page, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_UNLIKE_PAGE, $message);
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $pages = ClassRoomPage::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['status', 1],
        ])->paginate(5);

        $details = ClassRoomPageDetail::where('user_id', Auth::id())
            ->whereIn('page_id', $pages->pluck('id'))
            ->get()
            ->keyBy('page_id');

        $pages->setCollection($pages->getCollection()->map(function (ClassRoomPage $page) use ($details) {
            $detail = $details->get($page->id);

            return (object) [
                'id' => $page->id,
                'page_name' => $page->page_name,
                'description' => Str::limit(strip_tags((string) $page->description), 140),
                'cover_image' => $page->CoverImagePath,
                'like_count' => $page->classRoomPageDetail()->where('like', 1)->count(),
                'unlike_count' => $page->classRoomPageDetail()->where('dislike', 1)->count(),
                'liked' => (bool) optional($detail)->like,
                'disliked' => (bool) optional($detail)->dislike,
                'following' => (bool) optional($detail)->is_following,
            ];
        }));

        return view('livewire.teacher.classwall.page-list', [
            'pages' => $pages,
        ]);
    }
}
