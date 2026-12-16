<?php

/**
 * SPDX-License-Identifier: MIT
 * (c) 2026 GegoSoft Technologies and GegoK12 Contributors
 */

namespace App\Http\Controllers\Admin;

use App\Helpers\CustomFieldHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportMemberRequest;
use App\Imports\StaffImport;
use App\Models\CustomField;
use App\Traits\Common;
use App\Traits\LogActivity;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use League\Csv\Writer;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Mirrors TeacherImportExportController's import flow (importCreate/import/
 * downloadFormat) for Non-Teaching Staff. Export stays in StaffController
 * (staffexport/staffexports), which already existed before this feature.
 */
class StaffImportExportController extends Controller
{
    use Common;
    use LogActivity;

    /**
     * @return Response
     */
    public function importCreate()
    {
        return view('admin/staff/import');
    }

    public function import(ImportMemberRequest $request)
    {
        try {
            Excel::import(new StaffImport, $request->file('import_file'));

            $insertedcount = \Session::get('insertedcount');
            if ($insertedcount > 0) {
                $message = trans('messages.import_success_msg', ['module' => 'Non-Teaching Staff']);

                $ip = $this->getRequestIP();
                $this->doActivityLog(
                    Auth::user(),
                    Auth::user(),
                    ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
                    LOGNAME_IMPORT_STAFF,
                    $message
                );

                return back()->with('successmessage', $insertedcount.' '.trans('messages.insert_success_msg'));
            } else {
                return back()->with('failmessage', trans('messages.insert_failure_msg'));
            }
        } catch (Exception $e) {
        }
    }

    public function downloadFormat(Request $request)
    {
        $csv = Writer::createFromFileObject(new \SplTempFileObject);

        $headers = ['firstname', 'lastname', 'mobile_no', 'email', 'gender', 'date_of_birth', 'blood_group', 'address', 'city', 'state', 'country', 'pincode', 'aadhar_number', 'joining_date', 'employee_id', 'designation', 'sub_designation', 'job_type', 'marital_status', 'notes'];
        $example = [
            'firstname',
            'lastname',
            'mobile_no',
            'email',
            '(male , female)',
            'date_of_birth',
            '(a+,a1+,b+,b1+,o+,ab+,a1b+,a-,a1-,b-,b1-,o-,ab-,a1b-)',
            'address',
            'city',
            'state',
            'country',
            'pincode',
            'aadhar_number',
            'joining_date',
            'employee_id',
            '(accountant,receptionist,librarian,lab_assistant,clerk,stock_keeper,peon,driver,helpers,security,transport_coordinator,others)',
            'if designation is others',
            '(full_time,part_time)',
            '(single,married,divorced,widowed)',
            'notes',
        ];

        // Additional Info custom fields (App\Helpers\CustomFieldHelper), appended as
        // trailing columns on this same row -- same single-sheet approach used by
        // TeacherImportExportController::downloadFormat().
        $customFields = CustomFieldHelper::getFieldsForEntity('staff', Auth::user()->school_id)
            ->reject(fn (CustomField $field) => $field->field_type === 'file');

        foreach ($customFields as $field) {
            $headers[] = $field->label;
            $example[] = $this->hintForCustomField($field);
        }

        $csv->insertOne($headers);
        $csv->insertOne($example);
        $csv->output('School Plus Add Non Teaching Staff Format'.date('_d-m-Y_H:i').'.csv');

        $message = ('Downloaded Sample Format File Successfully');

        $ip = $this->getRequestIP();
        $this->doActivityLog(
            Auth::user(),
            Auth::user(),
            ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT']],
            LOGNAME_DOWNLOAD_SAMPLE_FORMAT_STAFF,
            $message
        );
    }

    protected function hintForCustomField(CustomField $field): string
    {
        $options = fn () => $field->options->pluck('option_value')->implode(',');

        return match ($field->field_type) {
            'checkbox' => $field->options->isNotEmpty()
                ? '('.$options().') comma-separated for multiple'
                : 'comma-separated for multiple',
            'select', 'radio' => $field->options->isNotEmpty() ? '('.$options().')' : '',
            'email' => 'name@example.com',
            'date' => 'YYYY-MM-DD',
            default => '',
        };
    }
}
