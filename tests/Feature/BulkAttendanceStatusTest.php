<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Models\Attendance;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach (['attendance_monthly_summaries', 'attendances', 'holidays', 'employees', 'work_schedules'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('work_schedules', function (Blueprint $table) {
        $table->id();
        $table->string('name', 100);
        $table->time('start_time');
        $table->time('end_time');
        $table->integer('late_tolerance')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('employees', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->date('join_date')->nullable();
        $table->unsignedBigInteger('work_schedule_id')->nullable();
        $table->string('status')->default('active');
        $table->timestamps();
    });

    Schema::create('holidays', function (Blueprint $table) {
        $table->id();
        $table->date('date');
        $table->string('name');
        $table->string('type')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('attendances', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('employee_id');
        $table->date('attendance_date');
        $table->time('check_in')->nullable();
        $table->time('check_out')->nullable();
        $table->string('status');
        $table->integer('late_minutes')->default(0);
        $table->text('notes')->nullable();
        $table->timestamps();
    });

    Schema::create('attendance_monthly_summaries', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('employee_id');
        $table->integer('year');
        $table->integer('month');
        $table->integer('hadir')->default(0);
        $table->integer('terlambat')->default(0);
        $table->integer('izin')->default(0);
        $table->integer('sakit')->default(0);
        $table->integer('cuti')->default(0);
        $table->integer('alpha')->default(0);
        $table->integer('libur')->default(0);
        $table->integer('cuti_bersama')->default(0);
        $table->timestamps();
    });
});

afterEach(function () {
    foreach (['attendance_monthly_summaries', 'attendances', 'holidays', 'employees', 'work_schedules'] as $table) {
        Schema::dropIfExists($table);
    }
});

function seedBulkStatusEmployee(): int
{
    $scheduleId = DB::table('work_schedules')->insertGetId([
        'name' => 'Shift Pagi',
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
    ]);

    return DB::table('employees')->insertGetId([
        'name' => 'Karyawan Uji',
        'join_date' => '2020-01-01',
        'work_schedule_id' => $scheduleId,
        'status' => 'active',
    ]);
}

function bulkStatusRequest(array $payload)
{
    return (new AttendanceController())->bulkStatus(Request::create('/', 'POST', $payload));
}

it('fills a date range with one status and skips weekends, holidays, and filled rows', function () {
    $employeeId = seedBulkStatusEmployee();

    DB::table('holidays')->insert(['date' => '2026-11-04', 'name' => 'Libur Uji', 'is_active' => true]);

    // 2026-11-02 Senin alpha -> ditimpa, 2026-11-03 Selasa hadir -> dipertahankan.
    Attendance::create([
        'employee_id' => $employeeId,
        'attendance_date' => '2026-11-02',
        'status' => 'alpha',
    ]);
    Attendance::create([
        'employee_id' => $employeeId,
        'attendance_date' => '2026-11-03',
        'check_in' => '08:00:00',
        'status' => 'hadir',
    ]);

    $response = bulkStatusRequest([
        'employee_id' => $employeeId,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-08',
        'status' => 'cuti_hamil',
    ]);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toMatchArray(['created' => 2, 'updated' => 1, 'skipped' => 4]);

    // Kamis 05 & Jumat 06 dibuat; Rabu 04 libur; Sabtu/Minggu weekend.
    expect(Attendance::where('employee_id', $employeeId)->where('status', 'cuti_hamil')
        ->pluck('attendance_date')->map(fn ($date) => $date->toDateString())->sort()->values()->all())
        ->toBe(['2026-11-02', '2026-11-05', '2026-11-06']);

    // Baris hadir tidak tersentuh.
    expect(Attendance::where('employee_id', $employeeId)
        ->whereDate('attendance_date', '2026-11-03')->value('status'))->toBe('hadir');

    // Observer memetakan cuti_hamil ke counter cuti.
    $summary = DB::table('attendance_monthly_summaries')
        ->where('employee_id', $employeeId)->where('year', 2026)->where('month', 11)->first();

    expect($summary->cuti)->toBe(3)
        ->and($summary->hadir)->toBe(1);
});

it('rejects statuses that need a check-in time', function () {
    $employeeId = seedBulkStatusEmployee();

    $response = bulkStatusRequest([
        'employee_id' => $employeeId,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-06',
        'status' => 'hadir',
    ]);

    expect($response->getStatusCode())->toBe(422);
});

it('rejects an end date before the start date', function () {
    $employeeId = seedBulkStatusEmployee();

    $response = bulkStatusRequest([
        'employee_id' => $employeeId,
        'start_date' => '2026-11-06',
        'end_date' => '2026-11-02',
        'status' => 'cuti_hamil',
    ]);

    expect($response->getStatusCode())->toBe(422);
});

it('skips dates before the employee join date', function () {
    $employeeId = seedBulkStatusEmployee();
    DB::table('employees')->where('id', $employeeId)->update(['join_date' => '2026-11-04']);

    $response = bulkStatusRequest([
        'employee_id' => $employeeId,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-05',
        'status' => 'cuti_tahunan',
    ]);

    // 02 & 03 sebelum join_date, 04 & 05 masuk.
    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toMatchArray(['created' => 2, 'skipped' => 2]);
});

it('rejects a range longer than 366 days', function () {
    $employeeId = seedBulkStatusEmployee();

    $response = bulkStatusRequest([
        'employee_id' => $employeeId,
        'start_date' => '2025-01-01',
        'end_date' => '2026-01-05',
        'status' => 'cuti_tahunan',
    ]);

    expect($response->getStatusCode())->toBe(422)
        ->and($response->getData(true)['message'])->toContain('366');
});
