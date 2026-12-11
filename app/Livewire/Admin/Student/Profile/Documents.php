<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Student\Profile;

use App\Http\Resources\UserDocument as UserDocumentResource;
use App\Livewire\Admin\Student\Profile\Concerns\ResolvesSchoolStudent;
use App\Models\Document;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Documents extends Component
{
    use Common, LogActivity, ResolvesSchoolStudent, WithFileUploads;

    /** Never svg/html/xml/js/php: files are stored on the public disk. */
    public const ATTACHMENT_RULES = 'file|mimes:jpg,jpeg,png,pdf,doc,docx|max:5120';

    public const TYPES = [
        'certificates' => 'Certificates',
        'id_proof' => 'ID Proof',
        'others' => 'Others',
    ];

    #[Locked]
    public string $name;

    #[Locked]
    public $studentId;

    #[Locked]
    public $schoolId;

    public bool $showModal = false;

    public string $type = '';

    public string $title = '';

    public $attachment = null;

    #[Locked]
    public ?string $attachmentPath = null;

    #[Locked]
    public $editingId = null;

    #[Locked]
    public ?string $previewPath = null;

    #[Locked]
    public ?string $previewName = null;

    public function mount(string $name)
    {
        $this->name = $name;

        $student = $this->resolveSchoolStudentByName($name);
        $this->studentId = $student->id;
        $this->schoolId = $student->school_id;
    }

    public function updatedAttachment(): void
    {
        if (! $this->attachment instanceof TemporaryUploadedFile) {
            return;
        }

        // Validate the raw upload before anything reaches the public disk.
        $this->validate(['attachment' => self::ATTACHMENT_RULES], [], ['attachment' => 'attachment']);

        $folder = Auth::user()->school->slug.'/files/large';
        $this->attachmentPath = $this->uploadFile($folder, $this->attachment);
    }

    public function openAddModal(): void
    {
        $this->reset('type', 'title', 'attachment', 'attachmentPath', 'editingId');
        $this->resetErrorBag();
        $this->showModal = true;
    }

    /**
     * A document of THIS student in the signed-in admin's school, or 404.
     */
    protected function studentDocument($id): Document
    {
        return Document::where('id', $id)
            ->where('user_id', $this->studentId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();
    }

    public function openEditModal(int $id): void
    {
        $document = $this->studentDocument($id);

        $this->reset('attachment', 'attachmentPath');
        $this->resetErrorBag();
        $this->type = $document->type;
        $this->title = $document->name;
        $this->editingId = $id;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function openPreview(int $id): void
    {
        $document = $this->studentDocument($id);
        $this->previewPath = $document->Path;
        $this->previewName = ucwords($document->name);
    }

    public function closePreview(): void
    {
        $this->reset('previewPath', 'previewName');
    }

    protected function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', array_keys(self::TYPES))],
            'title' => ['required', 'string'],
            'attachmentPath' => [$this->editingId === null ? 'required' : 'nullable'],
            'attachment' => ['nullable', ...explode('|', self::ATTACHMENT_RULES)],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['attachmentPath' => 'attachment'];
    }

    public function save(): void
    {
        $student = $this->resolveSchoolStudentById($this->studentId);
        $oldDocument = $this->editingId !== null ? $this->studentDocument($this->editingId) : null;

        $this->validate();

        $document = new Document;
        $document->school_id = $student->school_id;
        $document->user_id = $student->id;
        $document->type = $this->type;
        $document->name = $this->title;
        $document->file_path = $this->attachmentPath ?? $oldDocument?->file_path;

        if ($oldDocument !== null) {
            $document->version = $oldDocument->version + 1;
        }

        $document->save();

        $oldDocument?->delete();

        $message = $oldDocument !== null
            ? trans('messages.update_success_msg', ['module' => 'Document'])
            : trans('messages.add_success_msg', ['module' => 'Document']);

        $this->doActivityLog(
            $document,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            $oldDocument !== null ? LOGNAME_EDIT_DOCUMENT : LOGNAME_ADD_DOCUMENT,
            $message
        );

        $this->closeModal();
        $this->reset('type', 'title', 'attachment', 'attachmentPath', 'editingId');
    }

    public function delete(int $id): void
    {
        $document = $this->studentDocument($id);

        abort_unless(Gate::allows('document', $document), 403);

        $document->delete();

        $this->doActivityLog(
            $document,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_DELETE_DOCUMENT,
            trans('messages.delete_success_msg', ['module' => 'Document'])
        );
    }

    public function render()
    {
        $documents = Document::where('user_id', $this->studentId)
            ->where('school_id', Auth::user()->school_id)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($document) => (new UserDocumentResource($document))->toArray(request()))
            ->all();

        return view('livewire.admin.student.profile.documents', ['documents' => $documents]);
    }
}
