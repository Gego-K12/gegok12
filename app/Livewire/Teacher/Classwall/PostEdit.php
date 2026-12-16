<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Classwall;

use App\Helpers\SiteHelper;
use App\Models\Post;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Class PostEdit
 *
 * Livewire port of the teacher portal's Class Wall Edit Post page
 * (`/teacher/classwall/post/edit/{id}`), i.e. the `<edit-post mode="teacher">`
 * Vue component, mirroring
 * App\Http\Controllers\Teacher\PostEditController@editList/edit/update/
 * editAttachment.
 *
 * removeAttachment() replaces the original's "delete attachment" button,
 * which posted to `/teacher/classwall/post/delete-attachment` -- a route
 * that was never registered, so that button 404'd in the original Vue form.
 * This updates the Post's attachment_file array directly instead.
 */
class PostEdit extends Component
{
    use Common, LogActivity, WithFileUploads;

    #[Locked]
    public int $postId;

    public string $description = '';

    public string $visibility = '';

    public string $visibleFor = '';

    public bool $postLater = false;

    public string $postedAt = '';

    /** @var array<TemporaryUploadedFile> */
    public array $newAttachments = [];

    public function mount(int $id): void
    {
        $post = Post::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        abort_unless($post, 404);
        abort_unless($post->created_by == Auth::id(), 403);

        $this->postId = $post->id;
        $this->description = $post->description ?? '';
        $this->visibility = $post->visibility ?? '';
        $this->visibleFor = $post->visibility === 'select_class' ? (string) $post->visible_for : '';
        $this->postLater = $post->is_posted != 1;
        $this->postedAt = $post->post_created_at ? date('Y-m-d\TH:i', strtotime($post->post_created_at)) : '';
    }

    protected function classOptions()
    {
        return SiteHelper::getStandardLinkList(Auth::user()->school_id) ?? collect();
    }

    protected function currentPost(): Post
    {
        return Post::where('id', $this->postId)->where('school_id', Auth::user()->school_id)->firstOrFail();
    }

    public function removeAttachment(int $index): void
    {
        $post = $this->currentPost();
        abort_unless($post->created_by == Auth::id(), 403);

        $attachments = $post->attachment_file ?? [];
        if (isset($attachments[$index])) {
            unset($attachments[$index]);
            $post->attachment_file = array_values($attachments);
            $post->save();
        }
    }

    protected function rules(): array
    {
        $rules = [
            'description' => ['required'],
            'visibility' => ['required', 'in:all_class,select_class,select_page'],
            'newAttachments' => ['nullable', 'array', 'max:6'],
            'newAttachments.*' => ['image', 'mimes:jpeg,png,jpg', 'max:512'],
        ];

        if ($this->visibility === 'select_class') {
            $rules['visibleFor'] = ['required', Rule::exists('standards_link', 'id')->where('school_id', Auth::user()->school_id)];
        }

        if ($this->postLater) {
            $rules['postedAt'] = ['required', 'date', 'after:now'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'description.required' => 'Description is required',
            'visibility.required' => 'Visibility is required',
            'visibleFor.required' => 'Select Class is required',
            'postedAt.required' => 'Date Time is required',
            'postedAt.after' => 'Enter Future Date Time',
            'newAttachments.max' => 'You can attach up to 6 files',
            'newAttachments.*.image' => 'Only image files are allowed',
            'newAttachments.*.max' => 'Each image must not exceed 500KB',
        ];
    }

    public function save()
    {
        $this->validate();

        $post = $this->currentPost();
        abort_unless($post->created_by == Auth::id(), 403);

        $post->description = $this->description;
        $post->visibility = $this->visibility;

        if ($this->visibility === 'select_class') {
            $post->visible_for = $this->visibleFor;
        }

        if ($this->postLater) {
            $post->post_created_at = date('Y-m-d H:i:s', strtotime($this->postedAt));
            // Rescheduling must also un-publish, or the post stays live.
            $post->is_posted = 0;
            $post->status = 'pending';
        } else {
            $post->post_created_at = date('Y-m-d H:i:s');
            $post->posted_at = date('Y-m-d H:i:s');
            $post->is_posted = 1;
            $post->status = 'posted';
        }

        $post->save();

        if (! empty($this->newAttachments)) {
            $attachments = $post->attachment_file ?? [];
            foreach ($this->newAttachments as $file) {
                $attachments[] = $this->uploadFile(Auth::user()->school->slug.'/posts/'.$post->id, $file);
            }
            $post->attachment_file = $attachments;
            $post->save();
            $this->newAttachments = [];
        }

        $message = trans('messages.update_success_msg', ['module' => 'Post']);
        $this->doActivityLog(
            $post,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_EDIT_POST,
            $message
        );

        return redirect('/teacher/classwall/posts')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.classwall.post-edit', [
            'classOptions' => $this->classOptions(),
            'existingAttachments' => $this->currentPost()->AttachmentPath,
        ]);
    }
}
