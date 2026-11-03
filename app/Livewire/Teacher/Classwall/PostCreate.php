<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Teacher\Classwall;

use App\Helpers\SiteHelper;
use App\Models\ClassRoomPage;
use App\Models\Post;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Class PostCreate
 *
 * Livewire port of the teacher portal's Class Wall Add Post page
 * (`/teacher/classwall/post/add`), i.e. the `<create-post mode="teacher">`
 * Vue component, mirroring
 * App\Http\Controllers\Teacher\PostAddController@create/store/attachment.
 *
 * The original split attachments into a separate Dropzone upload fired
 * after the post row was created (POST /classwall/post/add/attachment).
 * Here they're collected with Livewire's native multi-file upload and sent
 * in the same save() as the rest of the form -- one request instead of two,
 * same end result.
 *
 * Defaults to the teacher's own wall (entity_id = Auth::id(), entity_name =
 * User::class) when mounted with no arguments, same as the original
 * create()'s fallback. PostAddController@create() already resolves
 * entity_id/entity_name from the query string when present (used by the
 * "Create Post" link on a Class Wall Page); the `create.blade.php` wrapper
 * forwards whatever it resolved into mount() here.
 *
 * The Vue form's "Tag Name" input is dropped: PostAddController@store never
 * read $request->tag, so it never did anything even in the original --
 * Post::tag() is a real belongsToMany relation, but nothing wires the typed
 * text into it. Reproducing a text field with no effect would just mislead
 * whoever fills it in.
 */
class PostCreate extends Component
{
    use Common, LogActivity, WithFileUploads;

    /**
     * Legacy tag value stored in posts.entity_name for a post made on a
     * Class Wall Page. It doesn't match the real model class name
     * (App\Models\ClassRoomPage) -- it's a pre-existing inconsistency, kept
     * as-is here because PagesController, PostsController and
     * PostDetailController all already compare against this exact string.
     */
    public const PAGE_ENTITY_NAME = 'App\Models\Page';

    #[Locked]
    public int $entityId;

    #[Locked]
    public string $entityName;

    public string $description = '';

    public string $visibility = '';

    public string $visibleFor = '';

    public bool $postLater = false;

    public string $postedAt = '';

    /** @var array<TemporaryUploadedFile> */
    public array $newAttachments = [];

    public function mount(?int $entityId = null, ?string $entityName = null): void
    {
        $this->entityId = $entityId ?? Auth::id();
        $this->entityName = $entityName ?? User::class;

        $this->assertEntityInSchool();
    }

    /**
     * The wall being posted to must be a user or a Class Wall Page of the
     * current user's school; any other entity type is rejected.
     */
    protected function assertEntityInSchool(): void
    {
        $schoolId = Auth::user()->school_id;

        $exists = match ($this->entityName) {
            User::class => User::where('id', $this->entityId)->where('school_id', $schoolId)->exists(),
            self::PAGE_ENTITY_NAME => ClassRoomPage::where('id', $this->entityId)->where('school_id', $schoolId)->exists(),
            default => false,
        };

        abort_unless($exists, 404);
    }

    protected function classOptions()
    {
        return SiteHelper::getStandardLinkList(Auth::user()->school_id) ?? collect();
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
        $this->assertEntityInSchool();
        $this->validate();

        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $post = new Post;
        $post->school_id = $schoolId;
        $post->academic_year_id = $academicYear->id;
        $post->entity_id = $this->entityId;
        $post->entity_name = $this->entityName;
        $post->description = $this->description;
        $post->visibility = $this->visibility;

        if ($this->visibility === 'select_class') {
            $post->visible_for = $this->visibleFor;
        }

        if ($this->postLater) {
            $post->post_created_at = date('Y-m-d H:i:s', strtotime($this->postedAt));
            $post->is_posted = 0;
            $post->status = 'pending';
        } else {
            $post->post_created_at = date('Y-m-d H:i:s');
            $post->posted_at = date('Y-m-d H:i:s');
            $post->is_posted = 1;
            $post->status = 'posted';
        }

        $post->created_by = Auth::id();
        $post->save();

        if (! empty($this->newAttachments)) {
            $attachments = [];
            foreach ($this->newAttachments as $file) {
                $attachments[] = $this->uploadFile(Auth::user()->school->slug.'/posts/'.$post->id, $file);
            }
            $post->attachment_file = $attachments;
            $post->save();
        }

        $message = trans('messages.add_success_msg', ['module' => 'Post']);
        $this->doActivityLog(
            $post,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_POST,
            $message
        );

        $redirectTo = $this->entityName === self::PAGE_ENTITY_NAME
            ? '/teacher/classwall/page/show/'.$this->entityId
            : '/teacher/classwall/posts';

        return redirect($redirectTo)->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.teacher.classwall.post-create', [
            'classOptions' => $this->classOptions(),
        ]);
    }
}
