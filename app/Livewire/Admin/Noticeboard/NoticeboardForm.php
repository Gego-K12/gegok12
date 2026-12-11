<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Noticeboard;

use App\Events\Notification\ClassNotificationEvent;
use App\Events\Notification\SchoolNotificationEvent;
use App\Events\Notification\TeacherNotificationEvent;
use App\Events\PushEvent;
use App\Events\StandardPushEvent;
use App\Events\TeacherPushEvent;
use App\Helpers\SiteHelper;
use App\Models\BackgroundImage;
use App\Models\NoticeBoard;
use App\Traits\Common;
use App\Traits\LogActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Class NoticeboardForm
 *
 * Livewire port of the admin Notice Board Create
 * (`/admin/notice/add`) and Edit (`/admin/notice/edit/{id}`) Vue forms --
 * both handled here, mirroring the Add/Edit Class (StandardLinkForm)
 * convention used elsewhere in this app.
 */
class NoticeboardForm extends Component
{
    use Common, LogActivity, WithFileUploads;

    #[Locked]
    public ?int $noticeId = null;

    public string $type = '';

    public string $standardLinkId = '';

    public string $title = '';

    public string $publishDate = '';

    public string $expireDate = '';

    public string $description = '';

    public $attachmentFile;

    #[Locked]
    public ?string $existingAttachmentPath = null;

    #[Locked]
    public ?int $backgroundId = null;

    #[Locked]
    public ?string $backgroundImageUrl = null;

    public bool $showImageGallery = false;

    public bool $showAddImageModal = false;

    public $newBackgroundImage;

    public function mount($id = null): void
    {
        if ($id) {
            $notice = NoticeBoard::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

            $this->noticeId = $notice->id;
            $this->type = $notice->type;
            $this->standardLinkId = (string) $notice->standardLink_id;
            $this->title = $notice->title;
            $this->publishDate = $notice->publish_date->format('Y-m-d\TH:i');
            $this->expireDate = $notice->expire_date->format('Y-m-d\TH:i');
            $this->description = $notice->description ?? '';
            $this->existingAttachmentPath = $notice->attachment_file ? $notice->AttachmentPath : null;
            $this->backgroundId = $notice->background_id;
            $this->backgroundImageUrl = optional($notice->backgroundimage)->AttachmentPath;
        } else {
            $this->publishDate = Carbon::now()->format('Y-m-d\TH:i');
            $this->expireDate = Carbon::now()->addWeek()->format('Y-m-d\TH:i');
        }
    }

    protected function classOptions()
    {
        return SiteHelper::getStandardLinkList(Auth::user()->school_id) ?? collect();
    }

    protected function backgroundOptions()
    {
        return BackgroundImage::where('school_id', Auth::user()->school_id)->latest()->get();
    }

    public function selectBackground(int $id, ?string $path = null): void
    {
        // $path is ignored: the image is re-loaded from this school's records.
        $image = BackgroundImage::where('id', $id)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();

        $this->backgroundId = $image->id;
        $this->backgroundImageUrl = $image->AttachmentPath;
        $this->showImageGallery = false;
    }

    public function openGallery(): void
    {
        $this->showImageGallery = true;
    }

    public function closeGallery(): void
    {
        $this->showImageGallery = false;
    }

    public function openAddImageModal(): void
    {
        $this->showAddImageModal = true;
        $this->newBackgroundImage = null;
        $this->resetErrorBag('newBackgroundImage');
    }

    public function closeAddImageModal(): void
    {
        $this->showAddImageModal = false;
        $this->newBackgroundImage = null;
    }

    public function addBackgroundImage(): void
    {
        $this->validate([
            'newBackgroundImage' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'newBackgroundImage.required' => 'Image is required',
            'newBackgroundImage.image' => 'Choose jpg,jpeg,png file',
            'newBackgroundImage.mimes' => 'Choose jpg,jpeg,png file',
            'newBackgroundImage.max' => 'Maximum file size to upload is 2MB',
        ]);

        $backgroundImage = new BackgroundImage;
        $backgroundImage->school_id = Auth::user()->school_id;
        $backgroundImage->type = 'event';
        $backgroundImage->background_image = $this->uploadFile(Auth::user()->school->slug.'/bgimage', $this->newBackgroundImage);
        $backgroundImage->save();

        $this->closeAddImageModal();
    }

    protected function rules(): array
    {
        $rules = [
            'type' => ['required', 'in:school,class,teacher'],
            'title' => ['required', 'max:20', 'regex:/^[A-Za-z_~\-!@#\$%\^&*.,:(\)\s]+$/'],
            'publishDate' => ['required'],
            'expireDate' => ['required', 'after_or_equal:publishDate'],
            'description' => ['required'],
            'attachmentFile' => ['nullable', 'file', 'mimes:pdf', 'max:8092'],
        ];

        if ($this->type === 'class') {
            $rules['standardLinkId'] = ['required', Rule::exists('standards_link', 'id')->where('school_id', Auth::user()->school_id)];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'type.required' => 'Notice To is required',
            'title.required' => 'Title is required',
            'title.regex' => 'Enter Only alphabets',
            'publishDate.required' => 'Publish Date Required',
            'expireDate.required' => 'Expire Date Required',
            'expireDate.after_or_equal' => 'Expire date must be on or after the publish date',
            'description.required' => 'Description is required',
            'attachmentFile.mimes' => 'Choose a pdf file',
            'attachmentFile.max' => 'Maximum file size to upload is 8MB',
            'standardLinkId.required' => 'Class is required',
            'standardLinkId.exists' => 'Class is required',
            'type.in' => 'Notice To is required',
        ];
    }

    protected function notifyForType(string $type, $standardLinkId, string $pushMessage, string $transKey): void
    {
        $schoolId = Auth::user()->school_id;

        if ($type === 'class') {
            event(new StandardPushEvent([
                'school_id' => $schoolId,
                'standard_id' => $standardLinkId,
                'message' => $pushMessage,
                'type' => 'notice',
            ]));

            event(new ClassNotificationEvent([
                'school_id' => $schoolId,
                'standardLink_id' => $standardLinkId,
                'details' => trans($transKey),
            ]));
        } elseif ($type === 'school') {
            event(new PushEvent([
                'school_id' => $schoolId,
                'message' => $pushMessage,
                'type' => 'notice',
            ]));

            event(new SchoolNotificationEvent([
                'school_id' => $schoolId,
                'details' => trans($transKey),
            ]));
        } elseif ($type === 'teacher') {
            event(new TeacherPushEvent([
                'school_id' => $schoolId,
                'message' => $pushMessage,
                'type' => 'notice',
            ]));

            event(new TeacherNotificationEvent([
                'school_id' => $schoolId,
                'details' => trans($transKey),
            ]));
        }
    }

    public function save()
    {
        $this->validate();

        if ($this->backgroundId !== null && ! BackgroundImage::where('id', $this->backgroundId)
            ->where('school_id', Auth::user()->school_id)
            ->exists()) {
            $this->backgroundId = null;
            $this->backgroundImageUrl = null;
        }

        return $this->noticeId ? $this->updateNotice() : $this->storeNotice();
    }

    protected function storeNotice()
    {
        $schoolId = Auth::user()->school_id;
        $academicYear = SiteHelper::getAcademicYear($schoolId);

        $notice = new NoticeBoard;
        $notice->school_id = $schoolId;
        $notice->academic_year_id = $academicYear->id;
        $notice->background_id = $this->backgroundId;
        if ($this->type === 'class') {
            $notice->standardLink_id = $this->standardLinkId;
        }
        $notice->type = $this->type;
        $notice->title = $this->title;
        $notice->publish_date = date('Y-m-d H:i:s', strtotime($this->publishDate));
        $notice->expire_date = date('Y-m-d H:i:s', strtotime($this->expireDate));
        $notice->description = $this->description;
        $notice->status = Carbon::now()->gt(Carbon::parse($this->expireDate)) ? 0 : 1;

        if ($this->attachmentFile) {
            $notice->attachment_file = $this->uploadFile(Auth::user()->school->slug.'/notice', $this->attachmentFile);
        }

        $notice->save();

        $this->notifyForType($notice->type, $notice->standardLink_id, 'New Notice Added', 'notification.notice_add_success_msg');

        $message = trans('messages.add_success_msg', ['module' => 'Notice']);
        $this->doActivityLog(
            $notice,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_NOTICE,
            $message
        );

        return redirect('/admin/notices')->with('successmessage', $message);
    }

    protected function updateNotice()
    {
        $notice = NoticeBoard::where('id', $this->noticeId)->where('school_id', Auth::user()->school_id)->firstOrFail();
        abort_unless(Gate::allows('notice', $notice), 403);

        if ($this->type === 'class') {
            $notice->standardLink_id = $this->standardLinkId;
        }
        $notice->background_id = $this->backgroundId;
        $notice->type = $this->type;
        $notice->title = $this->title;
        $notice->publish_date = date('Y-m-d H:i:s', strtotime($this->publishDate));
        $notice->expire_date = date('Y-m-d H:i:s', strtotime($this->expireDate));
        $notice->description = $this->description;

        // Unlike the original update() (which self-assigned $notice->attachment_file
        // = $notice->attachment_file when no new file was chosen -- a no-op that
        // happened to preserve the value only because it read the same model
        // instance), the existing attachment is simply left untouched here when
        // none is re-uploaded.
        if ($this->attachmentFile) {
            $notice->attachment_file = $this->uploadFile(Auth::user()->school->slug.'/notice', $this->attachmentFile);
        }

        if (Carbon::now()->gt(Carbon::parse($this->expireDate))) {
            $notice->status = 0;
        }

        $notice->save();

        $this->notifyForType($notice->type, $notice->standardLink_id, 'Notice Updated', 'notification.notice_update_success_msg');

        $message = trans('messages.update_success_msg', ['module' => 'Notice']);
        $this->doActivityLog(
            $notice,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_EDIT_NOTICE,
            $message
        );

        return redirect('/admin/notices')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.admin.noticeboard.noticeboard-form', [
            'classOptions' => $this->classOptions(),
            'backgroundOptions' => $this->backgroundOptions(),
        ]);
    }
}
