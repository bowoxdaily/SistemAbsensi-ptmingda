<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Jobs\ProcessBulkCheckOut;
use App\Models\ExportFile;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Queue;

function createBulkCheckoutSchema(): void
{
    foreach (['work_schedules', 'positions'] as $table) {
        Schema::dropIfExists($table);
        Schema::create($table, fn (Blueprint $t) => $t->id());
    }

    Schema::dropIfExists('employees');
    Schema::create('employees', function (Blueprint $table) {
        $table->id();
        $table->string('employee_code')->nullable();
        $table->unsignedBigInteger('work_schedule_id')->nullable();
        $table->unsignedBigInteger('position_id')->nullable();
        $table->unsignedBigInteger('department_id')->nullable();
        $table->unsignedBigInteger('sub_department_id')->nullable();
        $table->string('name')->nullable();
    });

    Schema::dropIfExists('attendances');
    Schema::create('attendances', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('employee_id');
        $table->date('attendance_date');
        $table->string('status')->default('hadir');
        $table->string('check_in')->nullable();
        $table->string('check_out')->nullable();
        $table->string('photo_out')->nullable();
        $table->integer('overtime_minutes')->default(0);
        $table->string('overtime_category')->nullable();
        $table->text('notes')->nullable();
    });

    Schema::dropIfExists('fingerspot_logs');
    Schema::create('fingerspot_logs', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('employee_id');
        $table->dateTime('scan_time');
        $table->string('process_status')->default('pending');
        $table->string('process_message')->nullable();
        $table->string('photo_url', 500)->nullable();
        $table->unsignedBigInteger('attendance_id')->nullable();
        $table->timestamps();
    });
}

function dropBulkCheckoutSchema(): void
{
    foreach (['fingerspot_logs', 'attendances', 'employees', 'positions', 'work_schedules'] as $table) {
        Schema::dropIfExists($table);
    }
}

it('persists bulk checkout job results', function () {
    Schema::dropIfExists('export_files');
    Schema::create('export_files', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable();
        $table->string('type', 50);
        $table->string('filename');
        $table->string('path')->nullable();
        $table->string('disk', 20)->default('local');
        $table->string('status', 20)->default('pending');
        $table->text('error')->nullable();
        $table->json('result')->nullable();
        $table->timestamps();
    });
    $job = ExportFile::create([
        'user_id' => 1,
        'type' => 'bulk_checkout',
        'filename' => 'bulk-checkout-test',
        'status' => 'pending',
    ]);

    $process = Mockery::mock(App\Http\Controllers\Admin\AttendanceController::class);
    $process->shouldReceive('processBulkCheckOut')->once()->with('2026-11-30', null, [])->andReturn([
        'message' => 'Berhasil', 'updated' => 1, 'no_logs' => 0,
    ]);
    app()->instance(App\Http\Controllers\Admin\AttendanceController::class, $process);

    (new ProcessBulkCheckOut($job->id, '2026-11-30', null))->handle($process);
    expect($job->fresh()->status)->toBe('done')
        ->and($job->fresh()->result['updated'])->toBe(1);

    Schema::drop('export_files');
});

it('queues bulk checkout jobs', function () {
    Queue::fake();
    ProcessBulkCheckOut::dispatch(42, '2026-11-30', null);
    Queue::assertPushed(ProcessBulkCheckOut::class, fn ($job) => $job->exportFileId === 42);
});

it('resets stale locks and scopes job reuse to the requested date', function () {
    Schema::dropIfExists('export_files');
    Schema::create('export_files', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable();
        $table->string('type', 50);
        $table->string('filename');
        $table->string('path')->nullable();
        $table->string('disk', 20)->default('local');
        $table->string('status', 20)->default('pending');
        $table->text('error')->nullable();
        $table->json('result')->nullable();
        $table->timestamps();
    });

    Auth::setUser((new User)->forceFill(['id' => 1, 'role' => 'admin']));

    $stale = ExportFile::create([
        'user_id' => 1, 'type' => 'bulk_checkout',
        'filename' => 'bulk-checkout-2026-11-29', 'status' => 'processing',
    ]);
    $stale->forceFill(['created_at' => now()->subMinutes(20)])->save();

    $otherDate = ExportFile::create([
        'user_id' => 1, 'type' => 'bulk_checkout',
        'filename' => 'bulk-checkout-2026-11-28', 'status' => 'pending',
    ]);

    Queue::fake();
    $controller = new AttendanceController();

    // Tanggal lain tidak boleh memakai job milik tanggal berbeda; lock basi di-reset.
    $response = $controller->bulkCheckOut(Request::create('/', 'POST', ['date' => '2026-11-30']));

    expect($response->getStatusCode())->toBe(202)
        ->and($response->getData(true)['job_id'])->not->toBe($otherDate->id)
        ->and($stale->fresh()->status)->toBe('failed')
        ->and($otherDate->fresh()->status)->toBe('pending');

    Queue::assertPushed(ProcessBulkCheckOut::class, 1);

    // Tanggal sama + masih pending -> pakai job yang ada.
    $reuse = $controller->bulkCheckOut(Request::create('/', 'POST', ['date' => '2026-11-28']));

    expect($reuse->getStatusCode())->toBe(200)
        ->and($reuse->getData(true)['job_id'])->toBe($otherDate->id);

    // Endpoint status ikut me-reset job basi (Redis flush / worker mati).
    $lost = ExportFile::create([
        'user_id' => 1, 'type' => 'bulk_checkout',
        'filename' => 'bulk-checkout-2026-11-27', 'status' => 'pending',
    ]);
    $lost->forceFill(['created_at' => now()->subMinutes(15)])->save();

    $status = $controller->bulkCheckOutStatus($lost->fresh());

    expect($status->getData(true)['status'])->toBe('failed')
        ->and($status->getData(true)['message'])->toContain('basi')
        ->and($lost->fresh()->status)->toBe('failed');

    Schema::drop('export_files');
});

it('only uses skipped fingerspot logs inside the requested day window', function () {
    createBulkCheckoutSchema();

    DB::table('employees')->insert(['id' => 1, 'name' => 'Test']);
    DB::table('attendances')->insert([
        'id' => 1, 'employee_id' => 1, 'attendance_date' => '2026-10-09',
        'status' => 'hadir', 'check_in' => '08:00:00',
    ]);

    $skipped = 'work hours not enough';
    DB::table('fingerspot_logs')->insert([
        ['id' => 1, 'employee_id' => 1, 'scan_time' => '2026-10-09 12:00:00', 'process_status' => 'skipped', 'process_message' => $skipped],
        ['id' => 2, 'employee_id' => 1, 'scan_time' => '2026-10-10 09:00:00', 'process_status' => 'skipped', 'process_message' => $skipped],
        ['id' => 3, 'employee_id' => 1, 'scan_time' => '2026-10-09 09:00:00', 'process_status' => 'skipped', 'process_message' => $skipped],
    ]);

    $result = (new AttendanceController())->processBulkCheckOut('2026-10-09', null);

    expect($result['updated'])->toBe(1)
        ->and(DB::table('attendances')->where('id', 1)->value('check_out'))->toBe('12:00:00')
        ->and(DB::table('fingerspot_logs')->where('id', 1)->value('process_status'))->toBe('success')
        ->and(DB::table('fingerspot_logs')->where('id', 2)->value('process_status'))->toBe('skipped')
        ->and(DB::table('fingerspot_logs')->where('id', 3)->value('process_status'))->toBe('skipped');

    foreach (['fingerspot_logs', 'attendances', 'employees', 'positions', 'work_schedules'] as $table) {
        Schema::drop($table);
    }
});

it('only fills empty check-out values', function () {
    createBulkCheckoutSchema();

    DB::table('employees')->insert(['id' => 1, 'name' => 'Test']);
    DB::table('attendances')->insert([
        ['id' => 1, 'employee_id' => 1, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00', 'check_out' => null],
        ['id' => 2, 'employee_id' => 1, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00', 'check_out' => ''],
        ['id' => 3, 'employee_id' => 1, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00', 'check_out' => '15:00:00'],
        ['id' => 4, 'employee_id' => 1, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00', 'check_out' => '00:00:00'],
    ]);
    DB::table('fingerspot_logs')->insert([
        'id' => 1, 'employee_id' => 1, 'scan_time' => '2026-10-09 18:00:00',
        'process_status' => 'skipped', 'process_message' => 'work hours not enough',
    ]);

    $result = (new AttendanceController())->processBulkCheckOut('2026-10-09', null);

    // NULL dan '' dianggap kosong; '15:00:00' & '00:00:00' tidak ditimpa.
    expect($result['updated'])->toBe(2)
        ->and(DB::table('attendances')->where('id', 1)->value('check_out'))->toBe('18:00:00')
        ->and(DB::table('attendances')->where('id', 2)->value('check_out'))->toBe('18:00:00')
        ->and(DB::table('attendances')->where('id', 3)->value('check_out'))->toBe('15:00:00')
        ->and(DB::table('attendances')->where('id', 4)->value('check_out'))->toBe('00:00:00');

    dropBulkCheckoutSchema();
});

it('only processes employees matching the active filters', function () {
    createBulkCheckoutSchema();

    DB::table('employees')->insert([
        ['id' => 1, 'name' => 'Dept Sepuluh', 'department_id' => 10],
        ['id' => 2, 'name' => 'Dept Dua Puluh', 'department_id' => 20],
    ]);
    DB::table('attendances')->insert([
        ['id' => 1, 'employee_id' => 1, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00'],
        ['id' => 2, 'employee_id' => 2, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00'],
    ]);
    DB::table('fingerspot_logs')->insert([
        ['id' => 1, 'employee_id' => 1, 'scan_time' => '2026-10-09 17:00:00', 'process_status' => 'skipped', 'process_message' => 'work hours not enough'],
        ['id' => 2, 'employee_id' => 2, 'scan_time' => '2026-10-09 17:30:00', 'process_status' => 'skipped', 'process_message' => 'work hours not enough'],
    ]);

    $result = (new AttendanceController())->processBulkCheckOut('2026-10-09', null, ['department' => 10]);

    expect($result['updated'])->toBe(1)
        ->and(DB::table('attendances')->where('id', 1)->value('check_out'))->toBe('17:00:00')
        ->and(DB::table('attendances')->where('id', 2)->value('check_out'))->toBeNull()
        ->and(DB::table('fingerspot_logs')->where('id', 2)->value('process_status'))->toBe('skipped');

    dropBulkCheckoutSchema();
});

it('skips employees without fingerspot logs without failing the job', function () {
    createBulkCheckoutSchema();

    DB::table('employees')->insert(['id' => 1, 'name' => 'Tanpa Log']);
    DB::table('attendances')->insert([
        'id' => 1, 'employee_id' => 1, 'attendance_date' => '2026-10-09', 'status' => 'hadir', 'check_in' => '08:00:00',
    ]);

    $result = (new AttendanceController())->processBulkCheckOut('2026-10-09', null);

    expect($result['updated'])->toBe(0)
        ->and($result['no_logs'])->toBe(1)
        ->and($result['message'])->toContain('dilewati')
        ->and(DB::table('attendances')->where('id', 1)->value('check_out'))->toBeNull();

    dropBulkCheckoutSchema();
});
it('creates a separate job per filter set', function () {
    Schema::dropIfExists('export_files');
    Schema::create('export_files', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable();
        $table->string('type', 50);
        $table->string('filename');
        $table->string('path')->nullable();
        $table->string('disk', 20)->default('local');
        $table->string('status', 20)->default('pending');
        $table->text('error')->nullable();
        $table->json('result')->nullable();
        $table->timestamps();
    });

    Auth::setUser((new User)->forceFill(['id' => 1, 'role' => 'admin']));
    Queue::fake();

    $controller = new AttendanceController();
    $first  = $controller->bulkCheckOut(Request::create('/', 'POST', ['date' => '2026-11-30', 'department' => 10]));
    $second = $controller->bulkCheckOut(Request::create('/', 'POST', ['date' => '2026-11-30', 'department' => 20]));
    $again  = $controller->bulkCheckOut(Request::create('/', 'POST', ['date' => '2026-11-30', 'department' => 10]));

    // Filter berbeda = job berbeda; filter sama = job lama dipakai ulang.
    expect($first->getData(true)['job_id'])->not->toBe($second->getData(true)['job_id'])
        ->and($again->getStatusCode())->toBe(200)
        ->and($again->getData(true)['job_id'])->toBe($first->getData(true)['job_id']);

    Queue::assertPushed(ProcessBulkCheckOut::class, 2);

    Schema::drop('export_files');
});
