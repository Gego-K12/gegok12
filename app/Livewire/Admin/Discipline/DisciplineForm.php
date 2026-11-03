<?php

namespace App\Livewire\Admin\Discipline;

use App\Events\Notification\SingleNotificationEvent;
use App\Events\SinglePushEvent;
use App\Helpers\SiteHelper;
use App\Models\Discipline;
use App\Models\User;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class DisciplineForm extends Component
{
    use Common, LogActivity, WithFileUploads;

    #[Locked]
    public ?int $disciplineId = null;

    #[Locked]
    public string $refName = '';

    public string $incidentDate = '';

    public string $teacherId = '';

    public string $incidentDetail = '';

    public string $actionTaken = '';

    public string $notifyParents = '';

    public $attachments = null;

    #[Locked]
    public ?string $existingAttachmentPath = null;

    public function mount($id = null, string $refName = ''): void
    {
        $this->refName = $refName;

        if ($id) {
            $discipline = Discipline::where('id', $id)->where('school_id', Auth::user()->school_id)->firstOrFail();

            $this->disciplineId = $discipline->id;
            $this->incidentDate = optional($discipline->incident_date)->format('Y-m-d\TH:i') ?? '';
            $this->teacherId = (string) $discipline->reported_by;
            $this->incidentDetail = (string) $discipline->incident_detail;
            $this->actionTaken = (string) $discipline->action_taken;
            $this->notifyParents = (string) $discipline->notify_parents;
            $this->existingAttachmentPath = $discipline->attachments ? $discipline->AttachmentPath : null;
        }
    }

    public function teachers()
    {
        return User::where('school_id', Auth::user()->school_id)->where('usergroup_id', 5)->get();
    }

    protected function rules(): array
    {
        return [
            'incidentDate' => ['required', 'date', 'before_or_equal:now'],
            'teacherId' => ['required', Rule::exists('users', 'id')
                ->where('school_id', Auth::user()->school_id)
                ->where('usergroup_id', User::TEACHER_USERGROUP_ID)],
            'incidentDetail' => ['required', 'regex:/^[A-Za-z_~\-!@#\$%\^&*.,:(\)\s]+$/'],
            'actionTaken' => ['required'],
            'notifyParents' => ['required'],
            'attachments' => ['nullable', 'file', 'mimes:pdf', 'max:8092'],
        ];
    }

    protected function messages(): array
    {
        return [
            'incidentDate.required' => 'Select Incident Date',
            'incidentDate.before_or_equal' => 'Select Valid Incident Date',
            'teacherId.required' => 'Select Teacher',
            'teacherId.exists' => 'Select Teacher',
            'incidentDetail.required' => 'Incident Detail is required',
            'incidentDetail.regex' => 'Enter a Valid Incident Detail',
            'actionTaken.required' => 'Action Taken is required',
            'notifyParents.required' => 'Notify Parents in required',
            'attachments.mimes' => 'Choose a PDF File',
            'attachments.max' => 'Maximum file size to upload is 8MB',
        ];
    }

    public function save()
    {
        $this->validate();

        return $this->disciplineId ? $this->updateDiscipline() : $this->storeDiscipline();
    }

    protected function storeDiscipline()
    {
        $academicYear = SiteHelper::getAcademicYear(Auth::user()->school_id);
        $student = User::where('name', $this->refName)
            ->where('school_id', Auth::user()->school_id)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->first();
        abort_unless($student, 404);

        $discipline = new Discipline;
        $discipline->school_id = Auth::user()->school_id;
        $discipline->academic_year_id = $academicYear->id;
        $discipline->user_id = $student->id;
        $discipline->incident_date = date('Y-m-d H:i:s', strtotime($this->incidentDate));
        $discipline->reported_by = $this->teacherId;
        $discipline->incident_detail = $this->incidentDetail;
        $discipline->action_taken = $this->actionTaken;
        $discipline->notify_parents = $this->notifyParents;
        $discipline->type = 'discipline';

        if ($this->attachments) {
            $folder = Auth::user()->school->slug.'/uploads/admin/discipline';
            $discipline->attachments = $this->uploadFile($folder, $this->attachments);
        }

        $discipline->save();

        if ($discipline->notify_parents == '1') {
            $this->notifyParentsOf($discipline, $student, 'New Discipline Complaint Received', trans('notification.discipline_add_success_msg'));
        }

        $message = trans('messages.add_success_msg', ['module' => 'Discipline']);
        $this->doActivityLog($discipline, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_ADD_DISCIPLINE, $message);

        return redirect('/admin/disciplines')->with('successmessage', $message);
    }

    protected function updateDiscipline()
    {
        $discipline = Discipline::where('id', $this->disciplineId)->where('school_id', Auth::user()->school_id)->firstOrFail();

        $discipline->incident_date = date('Y-m-d H:i:s', strtotime($this->incidentDate));
        $discipline->reported_by = $this->teacherId;
        $discipline->incident_detail = $this->incidentDetail;
        $discipline->action_taken = $this->actionTaken;
        $discipline->notify_parents = $this->notifyParents;

        if ($this->attachments) {
            $folder = Auth::user()->school->slug.'/uploads/admin/discipline';
            $discipline->attachments = $this->uploadFile($folder, $this->attachments);
        }

        $discipline->save();

        if ($discipline->notify_parents == '1') {
            $this->notifyParentsOf($discipline, $discipline->user, 'Discipline Complaint Updated', trans('notification.discipline_update_success_msg'));
        }

        $message = trans('messages.update_success_msg', ['module' => 'Discipline']);
        $this->doActivityLog($discipline, Auth::user(), ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()], LOGNAME_EDIT_DISCIPLINE, $message);

        return redirect('/admin/disciplines')->with('successmessage', $message);
    }

    protected function notifyParentsOf(Discipline $discipline, ?User $student, string $message, string $details): void
    {
        if (! $student) {
            return;
        }

        foreach ($student->parents as $parent) {
            if (! $parent->userParent || $parent->userParent->school_id != $discipline->school_id) {
                continue;
            }

            event(new SinglePushEvent([
                'school_id' => $discipline->school_id,
                'user_id' => $parent->userParent->id,
                'message' => $message,
                'type' => 'discipline',
            ]));
        }

        event(new SingleNotificationEvent([
            'user' => $student,
            'details' => $details,
        ]));
    }

    public function render()
    {
        return view('livewire.admin.discipline.discipline-form', ['teacherlist' => $this->teachers()]);
    }
}
