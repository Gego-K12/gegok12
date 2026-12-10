<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Payroll records (payslips, salaries, templates, transactions) are only
 * reachable by the school that owns them.
 */
class PayrollSchoolScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $accountant;

    /** @var array<string, int> ids of the other school's records */
    private array $other = [];

    protected function setUp(): void
    {
        parent::setUp();

        $school = School::factory()->create();
        $this->admin = User::factory()->schoolAdmin()->for($school)->create();
        $this->accountant = User::factory()->accountant()->for($school)->create();

        $otherSchool = School::factory()->create();
        $otherAdmin = User::factory()->schoolAdmin()->for($otherSchool)->create();
        $otherTeacher = User::factory()->teacher()->for($otherSchool)->create();
        $this->other = $this->payrollRecords($otherSchool, $otherAdmin, $otherTeacher);
    }

    private function payrollRecords(School $school, User $admin, User $staff): array
    {
        $now = now();

        $templateId = DB::table('payroll_templates')->insertGetId([
            'school_id' => $school->id, 'name' => 'Staff', 'status' => 1, 'created_by' => $admin->id,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $salaryId = DB::table('salaries')->insertGetId([
            'school_id' => $school->id, 'staff_id' => $staff->id, 'template_id' => $templateId,
            'gross_salary' => 50000, 'effective_date' => $now->toDateString(),
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $payrollId = DB::table('payrolls')->insertGetId([
            'school_id' => $school->id, 'payrollno' => 'PR-1', 'staff_id' => $staff->id, 'salary_id' => $salaryId,
            'start_date' => $now->startOfMonth()->toDateString(), 'end_date' => $now->endOfMonth()->toDateString(),
            'leave' => 0, 'leave_deduction' => 0, 'status' => 'paid', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $transactionId = DB::table('payroll_transactions')->insertGetId([
            'school_id' => $school->id, 'transaction_no' => 'TR-1', 'staff_id' => $staff->id, 'payroll_id' => $payrollId,
            'transaction_date' => $now->toDateString(), 'amount' => '50000', 'payment_method' => 'Cash',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return [
            'template' => $templateId,
            'salary' => $salaryId,
            'payroll' => $payrollId,
            'transaction' => $transactionId,
            'staff' => $staff->id,
        ];
    }

    public static function readEndpoints(): array
    {
        return [
            'payslip show' => ['/accountant/payroll/payslip/%d/show', 'payroll'],
            'payslip editshow' => ['/accountant/payroll/payslip/%d/editshow', 'payroll'],
            'payslip pdf' => ['/accountant/payroll/payslip/%d/view', 'payroll'],
            'salary editshow' => ['/accountant/payroll/salary/%d/editshow', 'salary'],
            'template editshow' => ['/accountant/payroll/template/%d/editshow', 'template'],
            'transaction editshow' => ['/accountant/payroll/transaction/%d/editshow', 'transaction'],
            'staff payroll detail' => ['/accountant/payroll/user/%d/detail', 'staff'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('readEndpoints')]
    public function test_other_schools_records_cannot_be_read(string $uri, string $record): void
    {
        foreach ([$this->admin, $this->accountant] as $user) {
            $this->actingAs($user)
                ->get(sprintf($uri, $this->other[$record]))
                ->assertNotFound();
        }
    }

    public static function deleteEndpoints(): array
    {
        return [
            'payslip' => ['/accountant/payroll/payslip/%d/delete', 'payroll', 'payrolls'],
            'salary' => ['/accountant/payroll/salary/%d/delete', 'salary', 'salaries'],
            'template' => ['/accountant/payroll/template/%d/delete', 'template', 'payroll_templates'],
            'transaction' => ['/accountant/payroll/transaction/%d/delete', 'transaction', 'payroll_transactions'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('deleteEndpoints')]
    public function test_other_schools_records_cannot_be_deleted(string $uri, string $record, string $table): void
    {
        $this->actingAs($this->admin)->delete(sprintf($uri, $this->other[$record]));

        $this->assertDatabaseHas($table, ['id' => $this->other[$record], 'deleted_at' => null]);
    }

    public function test_other_schools_payslip_cannot_be_updated(): void
    {
        $this->actingAs($this->admin)->post(sprintf('/accountant/payroll/payslip/%d/update', $this->other['payroll']), [
            'comments' => 'changed by another school',
        ]);

        $this->assertDatabaseMissing('payrolls', ['id' => $this->other['payroll'], 'comments' => 'changed by another school']);
    }

    public function test_own_schools_payslip_is_still_readable(): void
    {
        $teacher = User::factory()->teacher()->for($this->admin->school)->create();
        $own = $this->payrollRecords($this->admin->school, $this->admin, $teacher);

        $this->actingAs($this->accountant)
            ->get(sprintf('/accountant/payroll/payslip/%d/editshow', $own['payroll']))
            ->assertOk();
    }
}
