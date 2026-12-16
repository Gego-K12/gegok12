<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Classwall;

use App\Events\Notification\SingleNotificationEvent;
use App\Models\Post;
use App\Models\PostDetail;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class PostShow
 *
 * Livewire port of the teacher portal's Class Wall View Post page
 * (`/teacher/classwall/post/show/{id}`), i.e. the `<task-show>`-style
 * `<post-show>`... actually the original `<task-show>`-less Vue
 * `Show.vue`, mirroring PostsController@showList/show and
 * PostDetailController@like/dislike/save/unsave.
 *
 * The comment thread stays exactly as it was: the original Show.vue embeds
 * `<comment-list :id="id" type="showPost">`, an independently-working Vue
 * widget (813 lines of its own: replies, likes, an emoji picker). That tag
 * is kept as-is in the new Blade view below -- Vue still mounts on the
 * shared #app root that wraps this Livewire component, so it keeps working
 * untouched. Porting the comment system itself is a separate, much larger
 * task than "list/add/edit/show" for posts.
 *
 * Two bugs in the original PostsController::showList() are not reproduced:
 * 1. `Carbon::parse($this->post_created_at)` read a property off the
 *    *controller*, not the post (always null -> "now"), so every post's
 *    displayed age was wrong. This renders $post->post_created_at directly.
 * 2. `PostDetail::where(...)->first()->like` crashed with no null check
 *    whenever the viewer had never liked/disliked/saved the post before
 *    (i.e. most of the time for a fresh post) -- the original Show page
 *    560'd for exactly that common case. PostDetail is looked up null-safe
 *    here instead.
 */
class PostShow extends Component
{
    use Common, LogActivity;

    #[Locked]
    public int $postId;

    public bool $menuOpen = false;

    public function toggleMenu(): void
    {
        $this->menuOpen = ! $this->menuOpen;
    }

    public function mount(int $id): void
    {
        $post = Post::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($post, 404);
        abort_unless(Gate::allows('post', $post), 403);

        $this->postId = $post->id;
    }

    protected function currentPost(): Post
    {
        return Post::where('id', $this->postId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    protected function notifyOwner(Post $post, string $details): void
    {
        if ($post->entity_name !== User::class) {
            // The original also had an entity_name === 'App\Models\Page'
            // branch, but it referenced an unimported ClassRoomPage class --
            // a dead, always-fatal code path. Posts reached from this
            // Livewire page's own list are always entity_name = User::class,
            // so that branch is never exercised here.
            return;
        }

        $owner = User::find($post->entity_id);
        if ($owner && $owner->id != Auth::id()) {
            event(new SingleNotificationEvent(['user' => $owner, 'details' => $details]));
        }
    }

    protected function postDetailFor(Post $post): PostDetail
    {
        return PostDetail::firstOrNew([
            'user_id' => Auth::id(),
            'post_id' => $post->id,
        ]);
    }

    public function like(int $value): void
    {
        $post = $this->currentPost();
        $detail = $this->postDetailFor($post);
        $detail->like = $value;
        $detail->status = 1;
        $detail->save();

        $details = $value == 1
            ? trans('notification.page_comment_like_success_msg', ['user' => Auth::user()->FullName, 'entity' => 'Post'])
            : trans('notification.page_comment_remove_like_success_msg', ['user' => Auth::user()->FullName, 'entity' => 'Post']);
        $this->notifyOwner($post, $details);

        $message = $value == 1
            ? trans('messages.like_success_msg', ['page' => 'post'])
            : trans('messages.remove_like_success_msg', ['page' => 'post']);
        $this->doActivityLog($post, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_LIKE_POST, $message);
    }

    public function dislike(int $value): void
    {
        $post = $this->currentPost();
        $detail = $this->postDetailFor($post);
        $detail->unlike = $value;
        $detail->status = 1;
        $detail->save();

        $details = $value == 1
            ? trans('notification.page_comment_dislike_success_msg', ['user' => Auth::user()->FullName, 'entity' => 'Post'])
            : trans('notification.page_comment_remove_dislike_success_msg', ['user' => Auth::user()->FullName, 'entity' => 'Post']);
        $this->notifyOwner($post, $details);

        $message = $value == 1
            ? trans('messages.unlike_success_msg', ['page' => 'post'])
            : trans('messages.remove_unlike_success_msg', ['page' => 'post']);
        $this->doActivityLog($post, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_UNLIKE_POST, $message);
    }

    public function toggleSave(int $value): void
    {
        $post = $this->currentPost();
        $detail = $this->postDetailFor($post);
        // PostDetail's "save" column doesn't collide with Model::save() --
        // attribute access/assignment without parens always goes through
        // Eloquent's __get/__set, same pattern the original controller used.
        $detail->save = $value;
        $detail->status = 1;
        $detail->save();

        $message = $value == 1 ? trans('messages.save_success_msg') : trans('messages.unsave_success_msg');
        $logName = $value == 1 ? LOGNAME_SAVE_POST : LOGNAME_UNSAVE_POST;
        $this->doActivityLog($post, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], $logName, $message);
    }

    public function deletePost()
    {
        $post = $this->currentPost();
        abort_unless(Gate::allows('post', $post), 403);
        abort_unless($post->created_by == Auth::id(), 403);

        $post->status = 'cancelled';
        $post->save();
        $post->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Post']);
        $this->doActivityLog($post, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_DELETE_POST, $message);

        return redirect('/teacher/classwall/posts')->with('successmessage', $message);
    }

    public function render()
    {
        $post = $this->currentPost();

        $visibility = $post->visibility === 'select_class'
            ? optional($post->standardLink)->StandardSection
            : str_replace('_', ' ', ucwords($post->visibility ?? ''));

        $detail = PostDetail::where('user_id', Auth::id())->where('post_id', $post->id)->first();

        return view('livewire.teacher.classwall.post-show', [
            'post' => $post,
            'visibility' => $visibility,
            'liked' => (bool) optional($detail)->like,
            'disliked' => (bool) optional($detail)->unlike,
            'saved' => (bool) optional($detail)->save,
            'likeCount' => PostDetail::where('post_id', $post->id)->where('like', 1)->count(),
            'unlikeCount' => PostDetail::where('post_id', $post->id)->where('unlike', 1)->count(),
        ]);
    }
}
