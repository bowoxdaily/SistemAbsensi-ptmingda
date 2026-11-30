<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Jobs\ProcessBulkCheckOut;
use App\Models\ExportFile;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Queue;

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
    $process->shouldReceive('processBulkCheckOut')->once()->with('2026-11-30', null)->andReturn([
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