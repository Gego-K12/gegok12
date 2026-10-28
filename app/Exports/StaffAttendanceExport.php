<?php

// SPDX-License-Identifier: MIT
// (c) 2026 GegoSoft Technologies and GegoK12 Contributors

namespace App\Exports;

use App\Models\Attendance;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Exports a staff member's attendance history, honoring the same filters
 * applied on the Teacher Profile's "Staff Record" tab.
 */
class StaffAttendanceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(protected int $schoolId, protected int $academicYearId, protected int $userId, protected array $filters)
    {
    }

    public function collection(): Collection
    {
        $query = Attendance::with(['absentReason', 'recordedby'])
            ->where('school_id', $this->schoolId)
            ->where('academic_year_id', $this->academicYearId)
            ->where('user_id', $this->userId);

        if (! empty($this->filters['date_from'])) {
            $query->whereDate('date', '>=', $this->filters['date_from']);
        }

        if (! empty($this->filters['date_to'])) {
            $query->whereDate('date', '<=', $this->filters['date_to']);
        }

        if ($this->filters['status'] !== null && $this->filters['status'] !== '') {
            $query->where('status', $this->filters['status']);
        }

        if (! empty($this->filters['session'])) {
            $query->where('session', $this->filters['session']);
        }

        return $query->orderByDesc('date')->get();
    }

    public function headings(): array
    {
        return [
            'Date',
            'Session',
            'Status',
            'Reason For Absent',
            'Remarks',
            'Recorded By',
            'Recorded On',
        ];
    }

    public function map($attendance): array
    {
        return [
            date('d M Y', strtotime($attendance->date)),
            ucfirst($attendance->session),
            $attendance->status ? 'Present' : 'Absent',
            $attendance->reason_id === null ? '--' : optional($attendance->absentReason)->title,
            $attendance->remarks,
            optional($attendance->recordedby)->FullName,
            date('d M Y', strtotime($attendance->created_at)),
        ];
    }
}
