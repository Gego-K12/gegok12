<?php

namespace App\Exports;

use App\Helpers\CustomFieldHelper;
use App\Models\CustomField;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Student bulk-import sample format download. The school's configured
 * "Additional Info" custom fields (the same ones on the Student Profile's
 * Additional Info tab, via CustomFieldHelper) are appended as trailing
 * columns on this same sheet, after "relation" -- a separate "Additional
 * Info" sheet was tried first, matched back to its student either by row
 * position (broke silently whenever a row got skipped/reordered) or by a
 * repeated admission_number column (worked, but needlessly split one
 * student's data across two sheets the admin had to keep in sync). Same
 * row, same sheet removes the matching problem entirely.
 *
 * File-type fields are left out: there's no attachment mechanism in a bulk
 * spreadsheet upload.
 */
class StudentFormatExport implements FromArray, ShouldAutoSize, WithStyles
{
    /** Number of fixed columns (firstname..relation) before any custom fields. */
    protected const FIXED_COLUMN_COUNT = 49;

    protected $classes;

    protected Collection $customFields;

    public function __construct($classes, int $schoolId)
    {
        $this->classes = $classes;
        $this->customFields = CustomFieldHelper::getFieldsForEntity('student', $schoolId)
            ->reject(fn (CustomField $field) => $field->field_type === 'file')
            ->values();
    }

    public function array(): array
    {
        $headers = [
            'firstname',
            'lastname',
            'mobile_no',
            'email',
            'gender',
            'date_of_birth',
            'blood_group',
            'class',
            'section',
            'address',
            'city',
            'state',
            'country',
            'pincode',
            'birth_place',
            'native_place',
            'mother_tongue',
            'caste',
            'sub_caste',
            'aadhar_number',
            'joining_date',
            'admission_number',
            'EMIS_number',
            'roll_number',
            'id_card_number',
            'board_registration_number',
            'mode_of_transport',
            'driver_name',
            'driver_contact_number',
            'siblings',
            'siblings_count',
            'sibling_relation',
            'sibling_name',
            'sibling_date_of_birth',
            'sibling_class',
            'notes',
            'parent_firstname',
            'parent_lastname',
            'parent_mobile_no',
            'parent_alternate_no',
            'parent_email',
            'parent_qualification',
            'parent_occupation',
            'parent_sub_occupation',
            'parent_designation',
            'parent_organization_name',
            'parent_official_address',
            'parent_annual_income',
            'relation',
        ];

        $example = [
            '',
            '',
            '',
            '',
            '(male,female)',
            '',
            '(a+,a1+,b+,b1+,o+,ab+,a1b+,a-,a1-,b-,b1-,o-,ab-,a1b-)',
            implode(',', $this->classes),
            '(A,B)',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '(BC,BCM,FC,MBC,OBC,Others,SC,SCA,ST)',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '(only for 10th and 12th students)',
            '(auto,car,city_bus,cycle,rickshaw,school_bus,taxi,walking)',
            'if auto,rickshaw,taxi',
            'if auto,rickshaw,taxi',
            '(yes,no)',
            '',
            'sibling_relation1,sibling_relation2',
            'sibling_name1,sibling_name2',
            'sibling_date_of_birth1,sibling_date_of_birth2',
            'sibling_standard1,sibling_standard2',
            '',
            '',
            '',
            '',
            '',
            '',
            'UG Degree,PG Degree',
            '(business,central_government_employee,private,home_maker,state_government_employee,others)',
            'enter if not home_maker',
            'enter if not home_maker',
            'enter if not home_maker',
            'enter if not home_maker',
            'enter if not home_maker',
            '(father,mother,guardian)',
        ];

        foreach ($this->customFields as $field) {
            $headers[] = $field->label;
            $example[] = $this->hintFor($field);
        }

        return [$headers, $example];
    }

    protected function hintFor(CustomField $field): string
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

    public function styles(Worksheet $sheet): ?array
    {
        $lastColumn = $sheet->getHighestColumn();

        // Header row bold
        $sheet->getStyle("A1:{$lastColumn}1")
            ->getFont()
            ->setBold(true);

        // Freeze header
        $sheet->freezePane('A2');

        // Header row height
        $sheet->getRowDimension(1)
            ->setRowHeight(25);

        // Wrap long text
        $sheet->getStyle("A1:{$lastColumn}2")
            ->getAlignment()
            ->setWrapText(true);

        $this->markCustomFieldColumns($sheet);

        return [];
    }

    /**
     * Give the trailing "Additional Info" custom-field columns a distinct
     * header fill color plus a hover note on each one, so it's visually
     * obvious in the spreadsheet itself -- not just by column order -- that
     * they're a different kind of column from the fixed student fields.
     */
    protected function markCustomFieldColumns(Worksheet $sheet): void
    {
        if ($this->customFields->isEmpty()) {
            return;
        }

        $firstIndex = self::FIXED_COLUMN_COUNT + 1;
        $lastIndex = self::FIXED_COLUMN_COUNT + $this->customFields->count();
        $firstColumn = Coordinate::stringFromColumnIndex($firstIndex);
        $lastColumn = Coordinate::stringFromColumnIndex($lastIndex);

        $sheet->getStyle("{$firstColumn}1:{$lastColumn}1")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('FCE4D6');

        foreach ($this->customFields as $i => $field) {
            $column = Coordinate::stringFromColumnIndex($firstIndex + $i);

            $comment = $sheet->getComment("{$column}1");
            $comment->setWidth('220pt');
            $comment->setHeight('60pt');

            $richText = new RichText;
            $richText->createTextRun('Additional Info field')->getFont()->setBold(true);
            $richText->createTextRun("\n".$field->label.' -- shown on the Student Profile\'s Additional Info tab after import.');
            $comment->setText($richText);
        }
    }
}
