<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Feed;

use App\Events\Notification\SingleNotificationEvent;
use App\Models\Post;
use App\Models\PostDetail;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class FeedPostActions
 *
 * Livewire port of the `<show-feed>` Vue component embedded per feed item in
 * `teacher/feed/feed.blade.php`, mirroring the like action from
 * PostsController@showList/PostDetailController@like. The original
 * ShowFeed.vue had dislike/save/unsave markup too, but all of it was already
 * commented out -- only "like" was ever wired up -- so only that is ported.
 *
 * The comment thread stays exactly as it was: `<comment-list>`, the same
 * independently-working Vue widget already left untouched in the Class Wall
 * Post Show conversion (App\Livewire\Teacher\Classwall\PostShow).
 *
 * Same two PostsController::showList() bugs avoided here as in PostShow:
 * reading $post->post_created_at directly (not `$this->post_created_at`,
 * which was always null on the controller), and looking up PostDetail
 * null-safely instead of crashing for a post nobody has liked yet.
 */
class FeedPostActions extends Component
{
    use Common, LogActivity;

    #[Locked]
    public int $postId;

    public function mount(int $id): void
    {
        $this->postId = $id;
        $this->currentPost();
    }

    protected function currentPost(): Post
    {
        return Post::where('id', $this->postId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    public function like(int $value): void
    {
        $post = $this->currentPost();

        $detail = PostDetail::firstOrNew([
            'user_id' => Auth::id(),
            'post_id' => $post->id,
        ]);
        $detail->like = $value;
        $detail->status = 1;
        $detail->save();

        if ($post->entity_name === User::class) {
            $owner = User::find($post->entity_id);
            if ($owner && $owner->id != Auth::id()) {
                $details = $value == 1
                    ? trans('notification.page_comment_like_success_msg', ['user' => Auth::user()->FullName, 'entity' => 'Post'])
                    : trans('notification.page_comment_remove_like_success_msg', ['user' => Auth::user()->FullName, 'entity' => 'Post']);
                event(new SingleNotificationEvent(['user' => $owner, 'details' => $details]));
            }
        }

        $message = $value == 1
            ? trans('messages.like_success_msg', ['page' => 'post'])
            : trans('messages.remove_like_success_msg', ['page' => 'post']);
        $this->doActivityLog($post, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_LIKE_POST, $message);
    }

    public function render()
    {
        $post = $this->currentPost();

        $visibility = $post->visibility === 'select_class'
            ? optional($post->standardLink)->StandardSection
            : str_replace('_', ' ', ucwords($post->visibility ?? ''));

        $detail = PostDetail::where('user_id', Auth::id())->where('post_id', $post->id)->first();

        return view('livewire.teacher.feed.feed-post-actions', [
            'post' => $post,
            'visibility' => $visibility,
            'liked' => (bool) optional($detail)->like,
            'likeCount' => PostDetail::where('post_id', $post->id)->where('like', 1)->count(),
        ]);
    }
}
