<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Livewire\Admin\SchoolDetails;

use App\Helpers\SiteHelper;
use App\Models\School;
use App\Models\SchoolDetail;
use App\Traits\Common;
use App\Traits\LogActivity;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Replaces resources/assets/js/components/schooldetail/Edit.vue. Fields are
 * split across two sources, same as the original controller: name/address/
 * country_id/state_id/city_id/pincode live directly on the School model;
 * everything else (moto, affiliated_by, ..., school_logo,
 * principal_signature) lives in the generic school_details meta_key/
 * meta_value table (App\Models\SchoolDetail).
 *
 * A per-school settings singleton, like AdmissionSettings -- scoped purely
 * via Auth::user()->school_id, no Gate check, matching that precedent.
 */
class Edit extends Component
{
    use Common, LogActivity, WithFileUploads;

    public const BOARDS = [
        'stateboard' => 'State Board',
        'matric' => 'Matriculation',
        'cbse' => 'CBSE',
        'icse' => 'ICSE',
        'ib' => 'IB',
    ];

    public string $name = '';

    public string $moto = '';

    public string $affiliatedBy = '';

    public string $affiliationNo = '';

    public string $dateOfEstablishment = '';

    public string $board = '';

    public string $landlineNo = '';

    public string $aboutUs = '';

    public ?int $countryId = null;

    public ?int $stateId = null;

    public ?int $cityId = null;

    public string $pincode = '';

    public string $website = '';

    public string $address = '';

    public $schoolLogo = null;

    #[Locked]
    public ?string $schoolLogoDisplay = null;

    public $principalSignature = null;

    #[Locked]
    public ?string $principalSignatureDisplay = null;

    public array $countrylist = [];

    public array $statelist = [];

    public array $citylist = [];

    public function mount(): void
    {
        $this->countrylist = json_decode(json_encode(SiteHelper::getCountries()), true) ?? [];
        $this->statelist = json_decode(json_encode(SiteHelper::getStates()), true) ?? [];
        $this->citylist = json_decode(json_encode(SiteHelper::getCities()), true) ?? [];

        $this->loadFromDatabase();
    }

    protected function loadFromDatabase(): void
    {
        $schoolId = Auth::user()->school_id;
        $school = School::where('id', $schoolId)->first();
        $details = SchoolDetail::where('school_id', $schoolId)->pluck('meta_value', 'meta_key');

        $this->name = $school->name ?? '';
        $this->address = $school->address ?? '';
        $this->countryId = $school->country_id;
        $this->stateId = $school->state_id;
        $this->cityId = $school->city_id;
        $this->pincode = (string) ($school->pincode ?? '');

        $this->moto = $this->metaOrEmpty($details, 'moto');
        $this->affiliatedBy = $this->metaOrEmpty($details, 'affiliated_by');
        $this->affiliationNo = $this->metaOrEmpty($details, 'affiliation_no');
        $this->dateOfEstablishment = $this->metaOrEmpty($details, 'date_of_establishment');
        $this->board = $this->metaOrEmpty($details, 'board');
        $this->landlineNo = $this->metaOrEmpty($details, 'landline_no');
        $this->aboutUs = $this->metaOrEmpty($details, 'about_us');
        $this->website = $this->metaOrEmpty($details, 'website');

        $logo = $details->get('school_logo');
        $this->schoolLogoDisplay = ($logo && $logo !== '-') ? $this->getFilePath($logo) : null;

        $signature = $details->get('principal_signature');
        $this->principalSignatureDisplay = ($signature && $signature !== '-') ? $this->getFilePath($signature) : null;
    }

    protected function metaOrEmpty($details, string $key): string
    {
        $value = $details->get($key);

        return ($value === null || $value === '-') ? '' : $value;
    }

    public function resetToSaved(): void
    {
        $this->reset('schoolLogo', 'principalSignature');
        $this->resetErrorBag();
        $this->loadFromDatabase();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:30'],
            'moto' => ['required', 'string', 'max:50'],
            'affiliatedBy' => ['required', 'string', 'max:100'],
            'affiliationNo' => ['required', 'numeric'],
            'dateOfEstablishment' => ['required', 'date'],
            'board' => ['required', 'in:'.implode(',', array_keys(self::BOARDS))],
            'landlineNo' => ['required', 'numeric', 'digits:10'],
            'aboutUs' => ['required', 'string', 'max:250'],
            'countryId' => ['required'],
            'stateId' => ['required'],
            'cityId' => ['required'],
            'pincode' => ['required', 'numeric', 'digits:6'],
            'website' => ['nullable', 'url'],
            'address' => ['required', 'string'],
            'schoolLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'principalSignature' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'affiliatedBy' => 'affiliated by',
            'affiliationNo' => 'affiliation number',
            'dateOfEstablishment' => 'date of establishment',
            'landlineNo' => 'landline number',
            'aboutUs' => 'about us',
            'countryId' => 'country',
            'stateId' => 'state',
            'cityId' => 'city',
            'schoolLogo' => 'school logo',
            'principalSignature' => 'principal signature',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $schoolId = Auth::user()->school_id;
        $school = School::where('id', $schoolId)->first();

        $school->name = $this->name;
        $school->address = $this->address;
        $school->country_id = $this->countryId;
        $school->state_id = $this->stateId;
        $school->city_id = $this->cityId;
        $school->pincode = $this->pincode;
        $school->save();

        if ($this->schoolLogo instanceof TemporaryUploadedFile) {
            $folder = Auth::user()->school->slug.'/school_logo';
            $path = $this->uploadFile($folder, $this->schoolLogo);

            SchoolDetail::updateOrCreate(
                ['school_id' => $schoolId, 'meta_key' => 'school_logo'],
                ['meta_value' => $path]
            );

            $this->schoolLogoDisplay = $this->getFilePath($path);
            $this->reset('schoolLogo');
        }

        if ($this->principalSignature instanceof TemporaryUploadedFile) {
            $folder = Auth::user()->school->slug.'/principal_signature';
            $path = $this->uploadFile($folder, $this->principalSignature);

            SchoolDetail::updateOrCreate(
                ['school_id' => $schoolId, 'meta_key' => 'principal_signature'],
                ['meta_value' => $path]
            );

            $this->principalSignatureDisplay = $this->getFilePath($path);
            $this->reset('principalSignature');
        }

        foreach ([
            'moto' => $this->moto,
            'affiliated_by' => $this->affiliatedBy,
            'affiliation_no' => $this->affiliationNo,
            'date_of_establishment' => $this->dateOfEstablishment,
            'board' => $this->board,
            'landline_no' => $this->landlineNo,
            'about_us' => $this->aboutUs,
            'website' => $this->website,
        ] as $key => $value) {
            SchoolDetail::updateOrCreate(
                ['school_id' => $schoolId, 'meta_key' => $key],
                ['meta_value' => $value]
            );
        }

        $message = trans('messages.update_success_msg', ['module' => 'School Details']);

        $this->doActivityLog(
            $school,
            Auth::user(),
            ['ip' => $this->getRequestIP(), 'details' => request()->userAgent()],
            LOGNAME_EDIT_SCHOOL_DETAIL,
            $message
        );

        session()->flash('school-details-success', $message);
    }

    public function render()
    {
        return view('livewire.admin.school-details.edit');
    }
}
