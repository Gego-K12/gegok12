<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Classwall;

use App\Helpers\SiteHelper;
use App\Models\Post;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class PostList
 *
 * Livewire port of the teacher portal's Class Wall Posts page
 * (`/teacher/classwall/posts`), i.e. the `<post-list mode="teacher"
 * hidecolumns="false">` Vue component, mirroring
 * App\Http\Controllers\Teacher\PostsController@indexList/destroy.
 *
 * Defaults to the logged-in teacher's own wall (entity_id = Auth::id(),
 * entity_name = User::class) when mounted with no arguments -- same as the
 * original index(). PageShow also mounts this with an explicit entityId/
 * entityName to embed a page's own post feed (the original's
 * `teacher/classwall/page/show.blade.php` -> `pageTab.vue` -> `<post-list
 * :entity_id :entity_name>` Teleport).
 */
class PostList extends Component
{
    use Common, LogActivity;

    public ?int $openMenuPostId = null;

    #[Locked]
    public int $entityId;

    #[Locked]
    public string $entityName;

    public function mount(?int $entityId = null, ?string $entityName = null): void
    {
        $this->entityId = $entityId ?? Auth::id();
        $this->entityName = $entityName ?? User::class;
    }

    public function toggleMenu(?int $id): void
    {
        $this->openMenuPostId = $this->openMenuPostId === $id ? null : $id;
    }

    public function deletePost(int $id): void
    {
        $post = Post::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($post, 404);
        abort_unless(Gate::allows('post', $post), 403);
        abort_unless($post->created_by == Auth::id(), 403);

        $post->status = 'cancelled';
        $post->save();
        $post->delete();

        $message = trans('messages.delete_success_msg', ['module' => 'Post']);
        $this->doActivityLog(
            $post,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_POST,
            $message
        );

        $this->openMenuPostId = null;
    }

    public function render()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $posts = Post::where([
            ['school_id', $schoolId],
            ['academic_year_id', $academicYear->id],
            ['is_posted', 1],
            ['entity_id', $this->entityId],
            ['entity_name', $this->entityName],
        ])->orderBy('post_created_at', 'DESC')->get();

        $posts = $posts->map(function (Post $post) {
            $visibility = $post->visibility === 'select_class'
                ? optional($post->standardLink)->StandardSection
                : str_replace('_', ' ', ucwords($post->visibility ?? ''));

            return [
                'id' => $post->id,
                'description' => $post->description,
                'post_created_at' => $post->post_created_at?->diffForHumans(),
                'attachments' => $post->AttachmentPath,
                'visibility' => $visibility,
                'created_by' => $post->created_by,
            ];
        });

        return view('livewire.teacher.classwall.post-list', [
            'posts' => $posts,
        ]);
    }
}
