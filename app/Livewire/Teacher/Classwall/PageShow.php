<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Classwall;

use App\Events\Notification\SingleNotificationEvent;
use App\Models\ClassRoomPage;
use App\Models\ClassRoomPageDetail;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class PageShow
 *
 * Livewire port of the teacher portal's Class Wall Page view
 * (`/teacher/classwall/page/show/{id}`), i.e. the `<show-page>` Vue
 * component plus `<page-tab>` (which just Teleports a `<post-list>` into a
 * "Home" tab -- the only other tab, "Gallery", was already commented out in
 * the original, so there's no real tab switcher to port, just the one feed),
 * mirroring PagesController@showList/show and
 * PageDetailsController@follow/like/dislike.
 *
 * The original's edit/delete kebab menu only ever rendered for
 * `mode == 'admin'`, never for teacher, so it's not ported here either.
 *
 * Embeds PostList scoped to this page (entity_id = page id, entity_name =
 * PostCreate::PAGE_ENTITY_NAME) for the post feed, and the "Create Post"
 * link forwards the same entity pair via query string, exactly like the
 * original's `?entity_name=...&entity_id=...` link -- PostAddController's
 * create() already reads it from there.
 */
class PageShow extends Component
{
    use Common, LogActivity;

    #[Locked]
    public int $pageId;

    public function mount(int $id): void
    {
        $page = ClassRoomPage::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($page, 404);

        $this->pageId = $page->id;
    }

    protected function currentPage(): ClassRoomPage
    {
        return ClassRoomPage::where('id', $this->pageId)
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

    public function toggleFollow(int $value): void
    {
        $page = $this->currentPage();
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

    public function like(int $value): void
    {
        $page = $this->currentPage();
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

    public function dislike(int $value): void
    {
        $page = $this->currentPage();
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
        $page = $this->currentPage();
        $detail = ClassRoomPageDetail::where('user_id', Auth::id())->where('page_id', $page->id)->first();

        return view('livewire.teacher.classwall.page-show', [
            'page' => $page,
            'liked' => (bool) optional($detail)->like,
            'disliked' => (bool) optional($detail)->dislike,
            'following' => (bool) optional($detail)->is_following,
            'likeCount' => ClassRoomPageDetail::where('page_id', $page->id)->where('like', 1)->count(),
            'unlikeCount' => ClassRoomPageDetail::where('page_id', $page->id)->where('dislike', 1)->count(),
        ]);
    }
}
