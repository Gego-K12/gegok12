<?php

namespace App\Imports;

use App\Helpers\CustomFieldHelper;
use App\Models\AcademicYear;
use App\Models\City;
use App\Models\Country;
use App\Models\CustomField;
use App\Models\State;
use App\Models\User;
use App\Traits\RegisterUser;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Class StaffImport
 *
 * Handles importing Non-Teaching Staff data from an Excel file, mirroring
 * TeachersImport but resolving usergroup_id from the designation column
 * (see StaffForm::usergroupId()) instead of hardcoding the teacher role.
 */
class StaffImport implements ToCollection, WithHeadingRow
{
    use RegisterUser;

    public function collection(Collection $rows): void
    {
        try {
            $school_id = Auth::user()->school_id;
            $academic_year = AcademicYear::where('school_id', $school_id)->where('status', 1)->first();

            $customFields = CustomFieldHelper::getFieldsForEntity('staff', $school_id)
                ->reject(fn (CustomField $field) => $field->field_type === 'file')
                ->keyBy(fn (CustomField $field) => Str::slug($field->label, '_'));

            $insertedcount = 0;

            foreach ($rows as $row) {
                if ($row['firstname'] != null) {
                    $country = Country::where('name', 'LIKE', '%'.$row['country'].'%')->first();
                    $state = State::where('name', 'LIKE', '%'.$row['state'].'%')->first();
                    $city = City::where('name', 'LIKE', '%'.$row['city'].'%')->first();

                    $staff = new Request;

                    $staff->firstname = $row['firstname'];
                    $staff->lastname = $row['lastname'];
                    $staff->mobile_no = $row['mobile_no'];
                    $staff->email = $row['email'];
                    $staff->gender = $row['gender'];
                    $staff->date_of_birth = date('Y-m-d', strtotime($row['date_of_birth']));
                    $staff->blood_group = $row['blood_group'];
                    $staff->address = $row['address'];
                    $staff->city_id = optional($city)->id;
                    $staff->state_id = optional($state)->id;
                    $staff->country_id = optional($country)->id;
                    $staff->pincode = $row['pincode'];
                    $staff->aadhar_number = $row['aadhar_number'];
                    $staff->joining_date = date('Y-m-d', strtotime($row['joining_date']));
                    $staff->employee_id = $row['employee_id'];
                    $staff->ug_degree = null;
                    $staff->pg_degree = null;
                    $staff->specialization = null;
                    $staff->qualification_id = null;
                    $staff->sub_qualification = null;
                    $staff->designation = $row['designation'];
                    $staff->sub_designation = $row['sub_designation'] ?: null;
                    $staff->job_type = $row['job_type'];
                    $staff->interested_in = null;
                    $staff->reporting_to = null;
                    $staff->marital_status = $row['marital_status'];
                    $staff->notes = $row['notes'];

                    $mobile_no = $row['mobile_no'];
                    $employee_id = $row['employee_id'];
                    $avatar = '';

                    $exists = User::where([
                        ['mobile_no', $mobile_no],
                        ['school_id', $school_id],
                    ])->orWhereHas('teacherprofile', function ($query) use ($employee_id) {
                        $query->where('employee_id', $employee_id);
                    })->exists();

                    if (! $exists) {
                        $usergroupId = $this->usergroupIdForDesignation($staff->designation);

                        $user = $this->CreateTeacher($staff, $school_id, $academic_year, $avatar, $usergroupId);
                        $this->saveCustomFields($customFields, $row, $user->id, $school_id);
                        $insertedcount++;
                    }
                }
            }

            \Session::put('insertedcount', $insertedcount);
        } catch (Exception $e) {
            Log::info($e->getMessage());
        }
    }

    /**
     * Same mapping as StaffForm::usergroupId() -- only these four designations
     * carry their own usergroup; every other designation (lab_assistant,
     * clerk, peon, driver, helpers, security, transport_coordinator, others)
     * falls under the generic "Non Teaching" usergroup.
     */
    protected function usergroupIdForDesignation(?string $designation): int
    {
        return match ($designation) {
            'librarian' => User::LIBRARIAN_USERGROUP_ID,
            'receptionist' => User::RECEPTIONIST_USERGROUP_ID,
            'accountant' => User::ACCOUNTANT_USERGROUP_ID,
            'stock_keeper' => User::STOCK_KEEPER_USERGROUP_ID,
            default => User::NON_TEACHING_USERGROUP_ID,
        };
    }

    /**
     * Save the Additional Info custom field columns (keyed by their
     * slugified label, matching how WithHeadingRow slugs every header
     * before collection() sees it) present in this same row.
     *
     * @param  Collection<string, CustomField>  $customFields
     */
    protected function saveCustomFields(Collection $customFields, Collection $row, int $userId, int $schoolId): void
    {
        $rowArray = $row->toArray();

        foreach ($customFields as $slug => $field) {
            if (! array_key_exists($slug, $rowArray)) {
                continue;
            }

            $value = $row[$slug];

            if ($value === null || $value === '') {
                continue;
            }

            $value = $field->field_type === 'checkbox'
                ? implode(',', array_map('trim', str_getcsv((string) $value)))
                : trim((string) $value);

            try {
                CustomFieldHelper::setValue($field->id, 'staff', $userId, $schoolId, $value);
            } catch (Exception $e) {
                Log::error('StaffImport: failed to save custom field value', [
                    'user_id' => $userId,
                    'custom_field_id' => $field->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }
}
