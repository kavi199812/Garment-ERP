<?php

namespace Tests\Feature;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\PayrollStatus;
use App\Enums\SalaryAdvanceStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeRole;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payroll;
use App\Models\SalaryAdvance;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class HrAttendanceAndPayrollTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@garment.test')->firstOrFail();
        $this->manager = User::where('email', 'manager@garment.test')->firstOrFail();
    }

    public function test_rbac_blocks_manager_from_salaries_advances_and_payroll(): void
    {
        $role = EmployeeRole::where('name', 'Cutter')->firstOrFail();
        $emp = Employee::create([
            'employee_code' => 'EMP-0001',
            'biometric_id' => '1001',
            'employee_role_id' => $role->id,
            'name' => 'Kamran Ali',
            'joining_date' => today()->subMonth(),
            'basic_salary' => 1500,
        ]);

        // Manager CAN view employees (without salary figures) and manage attendance/leaves
        $this->actingAs($this->manager)->get(route('employees.index'))->assertOk()->assertDontSee('1,500.00');
        $this->actingAs($this->manager)->get(route('employees.show', $emp))->assertOk()->assertDontSee('Daily Wage Rate');
        $this->actingAs($this->manager)->get(route('attendance.index'))->assertOk();
        $this->actingAs($this->manager)->get(route('leaves.index'))->assertOk();

        // Manager CANNOT access roles, employee create/edit, advances, or payroll
        $this->actingAs($this->manager)->get(route('employee-roles.index'))->assertForbidden();
        $this->actingAs($this->manager)->get(route('employees.create'))->assertForbidden();
        $this->actingAs($this->manager)->get(route('advances.index'))->assertForbidden();
        $this->actingAs($this->manager)->get(route('payrolls.index'))->assertForbidden();
    }

    public function test_admin_can_manage_roles_and_employees_with_custom_daily_rate(): void
    {
        $this->actingAs($this->admin)
            ->post(route('employee-roles.store'), [
                'name' => 'Pressman',
                'default_salary' => 1100,
                'description' => 'Steam ironing & finishing',
            ])
            ->assertRedirect(route('employee-roles.index'));

        $role = EmployeeRole::where('name', 'Pressman')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('employees.store'), [
                'biometric_id' => '2005',
                'employee_role_id' => $role->id,
                'name' => 'Bilal Ahmed',
                'phone' => '0311-5551234',
                'national_id' => '42101-1234567-1',
                'joining_date' => today()->toDateString(),
                'basic_salary' => 1250, // Custom override above default 1100
                'status' => 'active',
            ])
            ->assertRedirect();

        $employee = Employee::where('biometric_id', '2005')->firstOrFail();
        $this->assertEquals(1250.0, (float) $employee->basic_salary);

        $this->actingAs($this->admin)
            ->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('Bilal Ahmed')
            ->assertSee('1,250.00');
    }

    public function test_biometric_push_api_requires_token_and_syncs_earliest_and_latest_punches(): void
    {
        config(['services.biometric.api_token' => 'secret-zk-token']);

        $role = EmployeeRole::firstOrFail();
        $emp = Employee::create([
            'employee_code' => 'EMP-0010',
            'biometric_id' => '501',
            'employee_role_id' => $role->id,
            'name' => 'Usman Tariq',
            'joining_date' => today()->subYear(),
            'basic_salary' => 1200,
        ]);

        // Unauthorized without token
        $this->postJson('/api/attendance/sync', [
            'logs' => [['biometric_id' => '501', 'timestamp' => '2026-12-10 08:05:00']],
        ])->assertUnauthorized();

        // Valid push with multiple punches + 1 unmatched biometric_id
        $this->withToken('secret-zk-token')
            ->postJson('/api/attendance/sync', [
                'logs' => [
                    ['biometric_id' => '501', 'timestamp' => '2026-12-10 17:45:00'],
                    ['biometric_id' => '501', 'timestamp' => '2026-12-10 08:02:00'],
                    ['biometric_id' => '501', 'timestamp' => '2026-12-10 13:10:00'],
                    ['biometric_id' => '999', 'timestamp' => '2026-12-10 08:15:00'],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'synced' => 1,
                'skipped' => 1,
                'unmatched_biometric_ids' => ['999'],
            ]);

        $att = Attendance::where('employee_id', $emp->id)->whereDate('attendance_date', '2026-12-10')->firstOrFail();
        $this->assertSame(AttendanceStatus::Present, $att->status);
        $this->assertSame(AttendanceSource::Biometric, $att->source);
        $this->assertSame('08:02:00', $att->check_in);
        $this->assertSame('17:45:00', $att->check_out);
    }

    public function test_csv_attendance_import_reports_imported_and_unmatched_ids(): void
    {
        $role = EmployeeRole::firstOrFail();
        $emp = Employee::create([
            'employee_code' => 'EMP-0011',
            'biometric_id' => '601',
            'employee_role_id' => $role->id,
            'name' => 'Salman Khan',
            'joining_date' => today()->subYear(),
            'basic_salary' => 1000,
        ]);

        $csv = "biometric_id,date,check_in,check_out\n601,2026-12-11,08:00,17:00\n888,2026-12-11,08:10,17:05\n";
        $file = UploadedFile::fake()->createWithContent('attendance.csv', $csv);

        $this->actingAs($this->manager)
            ->post(route('attendance.import'), ['csv_file' => $file])
            ->assertSessionHas('import_report', function ($report) {
                return $report['imported'] === 1
                    && $report['skipped'] === 1
                    && $report['unmatched_biometric_ids'] === ['888'];
            });

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $emp->id,
            'source' => 'biometric',
            'status' => 'present',
        ]);
    }

    public function test_daily_wage_payroll_calculation_payment_expense_sync_and_payslip(): void
    {
        $role = EmployeeRole::where('name', 'Machine Operator')->firstOrFail();
        $emp = Employee::create([
            'employee_code' => 'EMP-0020',
            'biometric_id' => '701',
            'employee_role_id' => $role->id,
            'name' => 'Farhan Iqbal',
            'joining_date' => '2026-01-01',
            'basic_salary' => 1000, // 1,000 / day
        ]);

        // Manual daily sheet: 2 present days + 1 half day
        $this->actingAs($this->manager)->post(route('attendance.store'), [
            'attendance_date' => '2026-12-01',
            'entries' => [['employee_id' => $emp->id, 'status' => 'present', 'check_in' => '08:00', 'check_out' => '17:00']],
        ]);
        $this->actingAs($this->manager)->post(route('attendance.store'), [
            'attendance_date' => '2026-12-02',
            'entries' => [['employee_id' => $emp->id, 'status' => 'present', 'check_in' => '08:00', 'check_out' => '17:00']],
        ]);
        $this->actingAs($this->manager)->post(route('attendance.store'), [
            'attendance_date' => '2026-12-03',
            'entries' => [['employee_id' => $emp->id, 'status' => 'half_day', 'check_in' => '08:00', 'check_out' => '12:30']],
        ]);

        // Leaves: 2 paid leaves (2026-12-04 and 2026-12-05) + 1 unpaid leave (2026-12-06)
        $this->actingAs($this->manager)->post(route('leaves.store'), [
            'employee_id' => $emp->id,
            'start_date' => '2026-12-04',
            'end_date' => '2026-12-05',
            'status' => 'paid_leave',
            'remarks' => 'Medical',
        ]);
        $this->actingAs($this->manager)->post(route('leaves.store'), [
            'employee_id' => $emp->id,
            'start_date' => '2026-12-06',
            'end_date' => '2026-12-06',
            'status' => 'unpaid_leave',
        ]);

        // Salary advance: 1,500 in Dec 2026
        $this->actingAs($this->admin)->post(route('advances.store'), [
            'employee_id' => $emp->id,
            'advance_date' => '2026-12-10',
            'amount' => 1500,
            'reason' => 'Home expense',
        ]);

        // Generate payroll for 2026-12
        // Expected: total_days_worked = 2 + 0.5 = 2.5; paid_leaves = 2.0
        // gross = (2.5 + 2.0) * 1000 = 4500; advances = 1500; net = 3000
        $this->actingAs($this->admin)
            ->post(route('payrolls.generate'), ['month_year' => '2026-12'])
            ->assertRedirect(route('payrolls.index', ['month' => '2026-12']));

        $payroll = Payroll::where('employee_id', $emp->id)->firstOrFail();
        $this->assertEquals(2.5, $payroll->total_days_worked);
        $this->assertEquals(2.0, (float) $payroll->paid_leave_days);
        $this->assertEquals(1000.0, (float) $payroll->basic_salary);
        $this->assertEquals(4500.0, (float) $payroll->gross_salary);
        $this->assertEquals(1500.0, (float) $payroll->advance_deduction);
        $this->assertEquals(3000.0, (float) $payroll->net_salary);
        $this->assertSame(PayrollStatus::Draft, $payroll->status);

        // Mark as Paid -> updates status, marks advance recovered, auto-creates Salaries expense
        $this->actingAs($this->admin)
            ->post(route('payrolls.pay', $payroll))
            ->assertRedirect();

        $payroll->refresh();
        $this->assertSame(PayrollStatus::Paid, $payroll->status);
        $this->assertNotNull($payroll->payment_date);
        $this->assertSame(SalaryAdvanceStatus::Recovered, SalaryAdvance::firstOrFail()->status);

        $salariesCatId = ExpenseCategory::bySlug(ExpenseCategory::SALARIES)->id;
        $this->assertDatabaseHas('expenses', [
            'expense_category_id' => $salariesCatId,
            'reference_type' => 'payroll',
            'reference_id' => $payroll->id,
            'amount' => 3000,
        ]);

        // Printable pay slip renders
        $this->actingAs($this->admin)
            ->get(route('payrolls.print', $payroll))
            ->assertOk()
            ->assertSee('Farhan Iqbal')
            ->assertSee('4,500.00')
            ->assertSee('3,000.00');
    }

    public function test_mid_month_rate_change_applies_from_next_month_by_default(): void
    {
        $role = EmployeeRole::firstOrFail();
        $emp = Employee::create([
            'employee_code' => 'EMP-0030',
            'biometric_id' => '730',
            'employee_role_id' => $role->id,
            'name' => 'Nuwan Perera',
            'joining_date' => '2026-01-01',
            'basic_salary' => 2000,
        ]);

        // Admin updates daily rate mid-month with default 'next_month' mode
        $this->actingAs($this->admin)
            ->put(route('employees.update', $emp), [
                'employee_code' => 'EMP-0030',
                'biometric_id' => '730',
                'employee_role_id' => $role->id,
                'name' => 'Nuwan Perera',
                'joining_date' => '2026-01-01',
                'basic_salary' => 2500,
                'rate_apply_mode' => 'next_month',
                'status' => 'active',
            ])
            ->assertRedirect();

        $emp->refresh();
        $this->assertEquals(2000.0, (float) $emp->basic_salary);
        $this->assertEquals(2500.0, (float) $emp->next_basic_salary);

        $currentMonth = today()->format('Y-m');
        $nextMonth = today()->addMonthNoOverflow()->format('Y-m');

        // 1 present day in current month & 1 present day in next month
        $emp->attendances()->create(['attendance_date' => today()->toDateString(), 'status' => 'present', 'source' => 'manual']);
        $emp->attendances()->create(['attendance_date' => today()->addMonthNoOverflow()->startOfMonth()->toDateString(), 'status' => 'present', 'source' => 'manual']);

        // Current month payroll uses OLD rate (2000)
        $this->actingAs($this->admin)->post(route('payrolls.generate'), ['month_year' => $currentMonth]);
        $currentPayroll = Payroll::where('employee_id', $emp->id)->whereDate('period_start', today()->startOfMonth())->firstOrFail();
        $this->assertEquals(2000.0, (float) $currentPayroll->basic_salary);
        $this->assertEquals(2000.0, (float) $currentPayroll->gross_salary);

        // Next month payroll automatically uses NEW rate (2500)
        $this->actingAs($this->admin)->post(route('payrolls.generate'), ['month_year' => $nextMonth]);
        $nextPayroll = Payroll::where('employee_id', $emp->id)->whereDate('period_start', today()->addMonthNoOverflow()->startOfMonth())->firstOrFail();
        $this->assertEquals(2500.0, (float) $nextPayroll->basic_salary);
        $this->assertEquals(2500.0, (float) $nextPayroll->gross_salary);
    }
}
