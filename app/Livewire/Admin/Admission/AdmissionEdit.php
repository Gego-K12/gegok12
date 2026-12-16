<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\Admission;

use App\Events\AdmissionApprovalEvent;
use App\Helpers\SiteHelper;
use App\Models\Admission;
use App\Models\StandardLink;
use App\Traits\AdmissionUser;
use App\Traits\Common;
use App\Traits\LogActivity;
use App\Traits\SmsProcess;
use Gegok12\Fee\Models\Fee;
use Gegok12\Fee\Models\FeeGroup;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Class AdmissionEdit
 *
 * Livewire port of the admin Admission approval form
 * (`/admin/admission/edit/{id}`), i.e. the `<edit-admission-form>` Vue
 * component, mirroring AdmissionController@edit/update.
 *
 * Two pre-existing issues are not reproduced, both avoided simply by
 * writing this fresh rather than reusing the original code paths:
 *
 * 1. AdmissionController::edit() looked the admission up with no school_id
 *    scope at all, so any admin could open (and, via update(), rewrite)
 *    another school's admission by guessing its id. mount() here scopes by
 *    school_id and 404s otherwise.
 * 2. AdmissionFormRequest::rules() required `section_id` unconditionally,
 *    even though the Vue form only ever populated it when
 *    `application_status == 'Approved'` (hidden/blank otherwise) -- so
 *    changing status to Draft/Pending/Rejected would always 422 with
 *    "Section Is Required" in the original. rules() here only requires
 *    section_id (and, when gFee is enabled, fee_group_id/payment_status)
 *    when the status being saved is actually 'Approved', matching what the
 *    form shows and what update() actually reads.
 *
 * The Approved+paid branch (create the Student + both parent records, fire
 * AdmissionApprovalEvent, send the SMS) is reused verbatim via the same
 * AdmissionUser trait the controller used -- this is genuinely complex,
 * side-effecting enrollment logic that isn't part of the Vue-to-Livewire
 * conversion, so it's called exactly as the controller called it rather
 * than rewritten.
 */
class AdmissionEdit extends Component
{
    use AdmissionUser, Common, LogActivity, SmsProcess;

    #[Locked]
    public int $admissionId;

    public string $applicationStatus = '';

    public string $sectionId = '';

    public string $feeGroupId = '';

    public string $paymentStatus = '';

    public function mount(int $id): void
    {
        $admission = Admission::where('school_id', Auth::user()->school_id)->where('id', $id)->firstOrFail();

        $this->admissionId = $admission->id;
        $this->applicationStatus = $admission->application_status ?? '';
        $this->sectionId = $admission->section_id ? (string) $admission->section_id : '';
        $this->feeGroupId = $admission->fee_group_id ? (string) $admission->fee_group_id : '';
        // `payment_status` is the admission-fee status chosen on approval
        // (what save() writes); `application_payment_status` is the separate
        // application-form fee and must not be read here.
        $this->paymentStatus = $admission->payment_status ?? '';
    }

    protected function currentAdmission(): Admission
    {
        return Admission::where('school_id', Auth::user()->school_id)->where('id', $this->admissionId)->firstOrFail();
    }

    public function gfeeEnabled(): bool
    {
        return SiteHelper::gfeeEnabled();
    }

    protected function sectionOptions()
    {
        $admission = $this->currentAdmission();

        return StandardLink::where('school_id', Auth::user()->school_id)->where('standard_id', $admission->standard_id)->with('section')->get()
            ->map(fn ($standardLink) => ['id' => $standardLink->section_id, 'name' => $standardLink->section->name])
            ->filter(fn ($section) => $section['id'] !== null)
            ->values();
    }

    protected function feeOptions()
    {
        if (! $this->gfeeEnabled() || ! class_exists('Gegok12\Fee\Models\FeeGroup')) {
            return collect();
        }

        return FeeGroup::where('school_id', Auth::user()->school_id)->get();
    }

    protected function rules(): array
    {
        $rules = [
            'applicationStatus' => ['required'],
        ];

        if ($this->applicationStatus === 'Approved') {
            $rules['sectionId'] = ['required'];

            if ($this->gfeeEnabled()) {
                $rules['feeGroupId'] = ['required'];
                $rules['paymentStatus'] = ['required'];
            }
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'applicationStatus.required' => 'Application Status Is Required',
            'sectionId.required' => 'Section Is Required',
            'feeGroupId.required' => 'Fee Type Is Required',
            'paymentStatus.required' => 'Payment Status Is Required',
        ];
    }

    public function save()
    {
        $this->validate();

        // dd($this->applicationStatus);

        $admission = $this->currentAdmission();

        // Already approved as paid => the student/parents already exist.
        $alreadyEnrolled = $admission->application_status === 'Approved' && $admission->payment_status === 'paid';

        $admission->application_status = $this->applicationStatus;

        if ($this->applicationStatus === 'Approved' && $alreadyEnrolled) {
            $admission->save();
        } elseif ($this->applicationStatus === 'Approved') {
            $admission->section_id = $this->sectionId;
            $admission->fee_group_id = $this->feeGroupId ?: null;
            $admission->payment_status = $this->paymentStatus ?: null;
            $admission->save();

            $standardLink = StandardLink::where([
                ['school_id', Auth::user()->school_id],
                ['standard_id', $admission->standard_id],
                ['section_id', $admission->section_id],
            ])->first();

            $fee = null;
            if (class_exists('Gegok12\Fee\Models\Fee')) {
                $fee = Fee::where([
                    ['school_id', Auth::user()->school_id],
                    ['fee_group_id', $this->feeGroupId],
                ])->first();
            }

            if ($this->paymentStatus === 'paid' && $standardLink) {
                // dd("GG");

                $student = $this->CreateStudent($admission, 6, $standardLink->id, $admission->avatar, $fee, Auth::user());
                $father = $this->CreateStudentFather($student->id, $admission, 7);

                // dd($student);

                if ($father->email != null) {
                    event(new AdmissionApprovalEvent([
                        'application_no' => $admission->application_no,
                        'school_name' => ucwords($admission->school->name),
                        'email' => $father->email,
                    ]));
                }
                if ($father->mobile_no != null) {
                    $this->sendAdmissionApproval([
                        'application_no' => $admission->application_no,
                        'school_name' => ucwords($admission->school->name),
                        'mobile_no' => $father->mobile_no,
                    ]);
                }

                $mother = $this->CreateStudentMother($student->id, $admission, 7);

                if ($mother->email != null) {
                    event(new AdmissionApprovalEvent([
                        'application_no' => $admission->application_no,
                        'school_name' => ucwords($admission->school->name),
                        'email' => $mother->email,
                    ]));
                }
                if ($mother->mobile_no != null) {
                    $this->sendAdmissionApproval([
                        'application_no' => $admission->application_no,
                        'school_name' => ucwords($admission->school->name),
                        'mobile_no' => $mother->mobile_no,
                    ]);
                }
            }
        } else {
            $admission->save();
        }

        $message = trans('messages.update_success_msg', ['module' => 'Admission']);
        $this->doActivityLog(
            $admission,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_UPDATE_ADMISSION_FORM,
            $message
        );

        return redirect('/admin/admissions')->with('successmessage', $message);
    }

    public function render()
    {
        return view('livewire.admin.admission.admission-edit', [
            'sectionOptions' => $this->sectionOptions(),
            'feeOptions' => $this->feeOptions(),
            'gfeeEnabled' => $this->gfeeEnabled(),
        ]);
    }
}
