<?php
// Self-check modul cuti: label terpusat, hitung hari kerja, sinkronisasi approve -> attendances.
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Services\AnnualLeaveService;
use App\Services\LeaveAttendanceSync;

// 1. Label jenis cuti harus menutup semua status attendance cuti/izin.
$labels = Leave::labels();
assert(count($labels) === 14, 'jumlah label berubah: ' . count($labels));
foreach (['cuti', 'cuti_tahunan', 'cuti_umrah', 'izin', 'sakit'] as $key) {
    assert(isset($labels[$key]), "label hilang: {$key}");
}
assert(array_values(array_diff(array_keys($labels), ['izin', 'sakit'])) === Leave::cutiStatuses());

$probe = new Leave(['leave_type' => 'cuti_istri_melahirkan']);
assert($probe->type_label === 'Cuti Istri Melahirkan', 'accessor label salah: ' . $probe->type_label);
$probe = new Leave(['leave_type' => 'tidak_ada_di_map']);
assert($probe->type_label === 'Tidak ada di map', 'fallback label salah: ' . $probe->type_label);

// 2. Hari kerja: Senin 2026-01-05 s/d Minggu 2026-01-11 = 5 hari.
assert(Leave::weekdayCount('2026-01-05', '2026-01-11') === 5, 'weekdayCount salah (5)');
assert(Leave::weekdayCount('2026-01-10', '2026-01-11') === 0, 'weekdayCount salah (weekend)');
assert(Leave::weekdayCount('2026-01-05', '2026-01-05') === 1, 'weekdayCount salah (1 hari)');

// 3. Kuota cuti tahunan mengembalikan semua kunci yang dipakai controller.
$employee = Employee::first();
assert($employee !== null, 'tidak ada data employee untuk uji kuota');
if ($employee) {
    $summary = app(AnnualLeaveService::class)->summary($employee);
    foreach (['entitlement', 'debt', 'used', 'committed', 'remaining', 'period_start', 'period_end'] as $key) {
        assert(array_key_exists($key, $summary), "summary kuota tidak punya kunci {$key}");
    }
}

// 4. Sinkronisasi approve/revert (transaksi + rollback, tidak mengubah data asli).
if ($employee) {
    Illuminate\Support\Facades\DB::beginTransaction();

    try {
        // Senin minggu depan, 3 hari kerja.
        $start = today()->next('monday');
        $end = $start->copy()->addDays(2);

        $leave = Leave::create([
            'employee_id' => $employee->id,
            'leave_type' => 'cuti',
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_days' => 3,
            'reason' => 'uji sinkronisasi',
            'status' => 'approved',
        ]);

        $sync = app(LeaveAttendanceSync::class);
        $touched = $sync->apply($leave);

        assert($touched === 3, "apply seharusnya 3 hari, dapat {$touched}");

        $rows = Attendance::where('employee_id', $employee->id)
            ->whereIn('attendance_date', Leave::weekdayCount($start, $end) ? [
                $start->toDateString(),
                $start->copy()->addDay()->toDateString(),
                $end->toDateString(),
            ] : [])
            ->get();

        assert($rows->count() === 3, "row attendance terbentuk {$rows->count()}, harusnya 3");
        assert($rows->every(fn (Attendance $a) => $a->status === 'cuti'), 'status attendance bukan cuti');
        assert($rows->every(fn (Attendance $a) => str_starts_with((string) $a->notes, 'Auto-generated:')), 'notes auto hilang');

        // apply ulang tidak menduplikasi row.
        $sync->apply($leave);
        $count = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->count();
        assert($count === 3, "apply kedua menduplikasi row: {$count}");

        assert($sync->revert($leave) === 3, 'revert tidak menghapus 3 row hasil sinkronisasi');

        $left = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->count();
        assert($left === 0, "row attendance tersisa setelah revert: {$left}");
    } finally {
        Illuminate\Support\Facades\DB::rollBack();
    }
}

echo 'leave module OK - labels=' . count($labels) . ' cuti_statuses=' . count(Leave::cutiStatuses()) . PHP_EOL;
