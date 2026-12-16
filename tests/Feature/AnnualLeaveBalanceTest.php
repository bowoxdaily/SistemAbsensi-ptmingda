<?php

use App\Models\Employee;
use App\Models\Karyawans;
use App\Models\Position;
use App\Services\AnnualLeaveService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Carbon::setTestNow('2026-06-01');

    foreach (['attendances', 'leaves', 'employees', 'positions'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('positions', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('employees', function (Blueprint $table) {
        $table->id();
        $table->string('employee_code')->unique();
        $table->string('name');
        $table->unsignedBigInteger('position_id')->nullable();
        $table->date('join_date')->nullable();
        $table->string('status')->default('active');
        $table->timestamps();
    });

    Schema::create('attendances', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('employee_id');
        $table->date('attendance_date');
        $table->string('status');
        $table->timestamps();
    });

    Schema::create('leaves', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('employee_id');
        $table->string('leave_type');
        $table->date('start_date');
        $table->date('end_date');
        $table->string('status');
        $table->timestamps();
    });
});

afterEach(function () {
    Carbon::setTestNow();

    foreach (['attendances', 'leaves', 'employees', 'positions'] as $table) {
        Schema::dropIfExists($table);
    }
});

function annualLeaveEmployee(): Employee
{
    $position = Position::create(['name' => 'Staff']);

    return Employee::create([
        'employee_code' => 'EMP001',
        'name' => 'Karyawan Uji',
        'position_id' => $position->id,
        // Belum 1 tahun pada 2026-06-01.
        'join_date' => '2025-12-01',
        'status' => 'active',
    ]);
}

function annualLeaveDates(int $count, string $start = '2026-01-05'): array
{
    $dates = [];
    $cursor = Carbon::parse($start);

    while (count($dates) < $count) {
        if ($cursor->isWeekday()) {
            $dates[] = $cursor->toDateString();
        }

        $cursor->addDay();
    }

    return $dates;
}

function markAnnualLeave(Employee|Karyawans $employee, array $dates): void
{
    foreach ($dates as $date) {
        DB::table('attendances')->insert([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'status' => 'cuti_tahunan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

it('menghitung sisa cuti tahunan di muka walau belum masuk masa hak', function () {
    $employee = annualLeaveEmployee();
    markAnnualLeave($employee, annualLeaveDates(3));

    $summary = app(AnnualLeaveService::class)->summary($employee);

    expect($summary['entitlement'])->toBe(12)
        ->and($summary['debt'])->toBe(3)
        ->and($summary['used'])->toBe(0)
        ->and($summary['remaining'])->toBe(9)
        ->and($summary['period_start'])->toBeNull();
});

it('menampilkan sisa minus saat pemakaian melebihi hak', function () {
    $employee = annualLeaveEmployee();
    markAnnualLeave($employee, annualLeaveDates(13));

    $summary = app(AnnualLeaveService::class)->summary($employee);

    expect($summary['remaining'])->toBe(-1);
});

it('menerima model Karyawans dari detail admin', function () {
    $position = Position::create(['name' => 'Staff']);
    $employee = Karyawans::create([
        'employee_code' => 'EMP002',
        'name' => 'Karyawan Admin',
        'position_id' => $position->id,
        'join_date' => '2025-12-01',
        'status' => 'active',
    ]);
    markAnnualLeave($employee, annualLeaveDates(3));

    $summary = app(AnnualLeaveService::class)->summary($employee);

    expect($summary['remaining'])->toBe(9);
});

it('memotong hutang dari hak pada periode pertama', function () {
    Carbon::setTestNow('2027-01-15');

    $employee = annualLeaveEmployee();
    markAnnualLeave($employee, annualLeaveDates(3, '2026-01-05'));
    markAnnualLeave($employee, annualLeaveDates(2, '2026-12-07'));

    $summary = app(AnnualLeaveService::class)->summary($employee);

    expect($summary['period_start'])->toBe('2026-12-01')
        ->and($summary['debt'])->toBe(3)
        ->and($summary['used'])->toBe(2)
        ->and($summary['remaining'])->toBe(7);
});
