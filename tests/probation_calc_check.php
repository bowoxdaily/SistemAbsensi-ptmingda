<?php
// Self-check: perhitungan sisa masa percobaan (3 bulan) + query probation.
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// 1. Aritmetika hari
$cases = [
    [today()->subMonths(3)->toDateString(), 0],
    [today()->subDays(10)->toDateString(), 82],
    [today()->subMonths(4)->toDateString(), -30],
];
foreach ($cases as [$join, $expected]) {
    $end = Carbon\Carbon::parse($join)->addMonths(3);
    $rem = (int) today()->diffInDays($end, false);
    assert($rem === $expected, "join=$join rem=$rem expected=$expected");
}

// 2. Query API
// Guard PIN: test memanggil controller langsung, jadi tandai session sudah unlock.
Illuminate\Support\Facades\Session::put('probation_unlocked_at', now());

$c   = app(App\Http\Controllers\Admin\KaryawanController::class);
$get = fn (array $params) => json_decode(
    $c->probationList(new Illuminate\Http\Request($params))->getContent(),
    true
);

$j = $get(['per_page' => 'all', 'window' => 'all']);

assert($j['success'] === true);
assert(isset($j['summary']['total'], $j['summary']['critical'], $j['summary']['upcoming'], $j['summary']['overdue']));
assert($j['summary']['total'] === count($j['data']), 'total summary != rows window all');

foreach ($j['data'] as $row) {
    $end = Carbon\Carbon::parse($row['join_date'])->addMonths(3)->toDateString();
    assert($row['end_date'] === $end, "end_date mismatch for {$row['name']}");
    assert(is_int($row['remaining_days']));
}

// 3. Summary konsisten dengan window
$due     = $get(['per_page' => 'all', 'window' => 'due']);
$overdue = $get(['per_page' => 'all', 'window' => 'overdue']);

assert(count($due['data']) === $j['summary']['critical'] + $j['summary']['upcoming'], 'due != critical+upcoming');
assert(count($overdue['data']) === $j['summary']['overdue'], 'overdue rows != summary');

echo "probation calc OK - total={$j['summary']['total']} "
    . "critical={$j['summary']['critical']} upcoming={$j['summary']['upcoming']} overdue={$j['summary']['overdue']}\n";
// 4. Window riwayat keputusan
$history = $get(['per_page' => 'all', 'window' => 'history']);
assert($history['success'] === true);
assert(isset($history['summary']['total'], $history['summary']['critical'], $history['summary']['upcoming'], $history['summary']['overdue']));
assert(count($history['data']) === $history['summary']['total'], 'history rows != summary total');

// 5. Transisi keputusan (transaksi + rollback; assert dikumpulkan dulu supaya
// rollback selalu jalan sebelum kegagalan dilaporkan).
$target = App\Models\Karyawans::where('employment_status', 'Probation')
    ->where('status', 'active')
    ->whereNotNull('join_date')
    ->first();
assert($target !== null, 'tidak ada karyawan probation aktif untuk uji transisi');

if ($target) {
    $joinBefore = (string) $target->join_date;
    $errors = [];

    Illuminate\Support\Facades\DB::beginTransaction();
    try {
        $confirm = json_decode($c->probationConfirm(new Illuminate\Http\Request(['note' => 'uji']), $target->id)->getContent(), true);
        if (empty($confirm['success'])) {
            $errors[] = 'confirm gagal';
        }

        $fresh = $target->fresh();
        if ($fresh->employment_status !== 'Tetap') { $errors[] = 'confirm tidak mengubah employment_status'; }
        if ($fresh->probation_decision !== 'confirmed') { $errors[] = 'probation_decision != confirmed'; }
        if ($fresh->probation_decided_at === null) { $errors[] = 'probation_decided_at kosong'; }
        if ((string) $fresh->join_date !== $joinBefore) { $errors[] = 'join_date berubah setelah confirm'; }

        $after = $get(['per_page' => 'all', 'window' => 'history']);
        if (!collect($after['data'])->contains(fn ($r) => $r['id'] === $fresh->id)) {
            $errors[] = 'riwayat tidak memuat keputusan baru';
        }

        $again = json_decode($c->probationConfirm(new Illuminate\Http\Request([]), $target->id)->getContent(), true);
        if (!empty($again['success'])) { $errors[] = 'keputusan kedua seharusnya ditolak'; }
    } finally {
        Illuminate\Support\Facades\DB::rollBack();
    }

    Illuminate\Support\Facades\DB::beginTransaction();
    try {
        $noNote = json_decode($c->probationFail(new Illuminate\Http\Request([]), $target->id)->getContent(), true);
        if (!empty($noNote['success'])) { $errors[] = 'gagal probation tanpa catatan seharusnya ditolak'; }

        $fail = json_decode($c->probationFail(new Illuminate\Http\Request([
            'note'           => 'uji gagal',
            'effective_date' => today()->toDateString(),
        ]), $target->id)->getContent(), true);
        if (empty($fail['success'])) { $errors[] = 'fail gagal'; }

        $fresh = $target->fresh();
        if ($fresh->employment_status !== 'Gagal Probation') { $errors[] = 'employment_status != Gagal Probation'; }
        if ($fresh->status !== 'gagal_probation') { $errors[] = 'status != gagal_probation'; }
        if ($fresh->probation_decision !== 'failed') { $errors[] = 'probation_decision != failed'; }
        if ((string) $fresh->join_date !== $joinBefore) { $errors[] = 'join_date berubah setelah fail'; }
    } finally {
        Illuminate\Support\Facades\DB::rollBack();
    }

    // Rollback sudah selesai: aman melaporkan kegagalan sekarang.
    if ($errors) {
        echo 'TRANSITIONS FAILED: ' . implode('; ', $errors) . PHP_EOL;
        exit(1);
    }
}

echo "history total={$history['summary']['total']}\n";
echo "probation transitions OK\n";




