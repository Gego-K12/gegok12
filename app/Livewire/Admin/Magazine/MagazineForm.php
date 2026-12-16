<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Magazine;

use App\Events\Notification\SchoolNotificationEvent;
use App\Events\PushEvent;
use App\Helpers\SiteHelper;
use App\Models\Bulletin;
use App\Models\Subscription;
use App\Traits\Common;
use App\Traits\LogActivity;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use Livewire\WithFileUploads;

class MagazineForm extends Component
{
    use Common, LivewireAlert, LogActivity, WithFileUploads;

    public string $name = '';

    public string $year = '';

    public $cover_image;

    public $bulletin_file;

    protected function schoolId(): int
    {
        return Auth::user()->school_id;
    }

    protected function magazineCount(): int
    {
        $academicYear = SiteHelper::getAcademicYear($this->schoolId());

        return Bulletin::where([
            ['school_id', $this->schoolId()],
            ['academic_year_id', $academicYear->id],
        ])->count();
    }

    protected function magazineLimit(): ?int
    {
        $subscription = Subscription::where('school_id', $this->schoolId())->first();

        return optional(optional($subscription)->plan)->no_of_bulletins;
    }

    protected function limitReached(): bool
    {
        $limit = $this->magazineLimit();

        return $limit !== null && $this->magazineCount() >= $limit;
    }

    protected function yearOptions(): array
    {
        $start = (int) Carbon::now()->format('Y');
        $end = (int) Carbon::now()->subYears(25)->format('Y');

        return range($start, $end);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'max:15'],
            'year' => ['required'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'bulletin_file' => ['required', 'file', 'mimes:pdf', 'max:8092'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Magazine Name Is Required',
            'name.max' => 'Magazine Name Should Be Atmost 15 Characters',
            'year.required' => 'Year Is Required',
            'cover_image.mimes' => 'Choose Jpg Or Png Image',
            'bulletin_file.required' => 'Magazine File Is Required',
            'bulletin_file.mimes' => 'Choose A Pdf File',
            'bulletin_file.max' => 'Maximum File Size To Upload Is 8MB',
        ];
    }

    public function updated(string $property): void
    {
        $this->validateOnly($property);
    }

    public function save()
    {
        abort_if($this->limitReached(), 403);

        $this->validate();

        $schoolId = $this->schoolId();
        $academicYear = SiteHelper::getAcademicYear($schoolId);
        $school = Auth::user()->school;

        $bulletin = new Bulletin;
        $bulletin->school_id = $schoolId;
        $bulletin->academic_year_id = $academicYear->id;
        $bulletin->name = $this->name;
        $bulletin->year = $this->year;

        if ($this->cover_image) {
            $bulletin->cover_image = $this->uploadFile($school->slug.'/magazine/coverimage', $this->cover_image);
        }

        if ($this->bulletin_file) {
            $bulletin->bulletin_file = $this->uploadFile($school->slug.'/magazine', $this->bulletin_file);
        }

        $bulletin->save();

        $message = trans('messages.add_success_msg', ['module' => 'Magazine']);

        event(new PushEvent([
            'school_id' => $schoolId,
            'message' => 'New Magazine created',
            'type' => 'bulletin',
        ]));

        event(new SchoolNotificationEvent([
            'school_id' => $schoolId,
            'details' => trans('notification.magazine_add_success_msg'),
        ]));

        $this->doActivityLog(
            $bulletin,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_ADD_MAGAZINE,
            $message
        );

        return redirect('/admin/magazines')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.admin.magazine.magazine-form', [
            'count' => $this->magazineCount(),
            'limit' => $this->magazineLimit(),
            'limitReached' => $this->limitReached(),
            'yearOptions' => $this->yearOptions(),
        ]);
    }
}
