<?php
/**
 * Self-check PIN gate halaman Masa Percobaan.
 * Jalankan: php tests/probation_pin_check.php
 */
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app->instance('middleware.disable', true);

use App\Models\OfficeSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// 1) Simpan PIN lama, set PIN uji
$setting = OfficeSetting::get();
$original = $setting->probation_pin;
$setting->update(['probation_pin' => Hash::make('1234')]);
OfficeSetting::clearCache();

function req($kernel, $method, $uri, $user, $params = [], $session = [])
{
    $r = Request::create($uri, $method, $params);
    $r->setLaravelSession(app('session.store'));
    foreach ($session as $k => $v) {
        session([$k => $v]);
    }
    if ($user) {
        auth()->setUser($user);
    }
    return $kernel->handle($r);
}

$admin = User::where('role', 'admin')->first() ?? User::first();
assert($admin !== null, 'butuh minimal 1 user');

// 2) Tanpa unlock -> halaman lock
$res = req($kernel, 'GET', '/admin/karyawan/masa-percobaan', $admin);
$body = $res->getContent();
echo 'locked page status: ' . $res->getStatusCode() . PHP_EOL;
if ($res->getStatusCode() !== 200) {
    $t = $body;
    if (preg_match('~<title>(.*?)</title>~s', $t, $m)) {
        echo 'title: ' . strip_tags($m[1]) . PHP_EOL;
    }
    echo substr(strip_tags($t), 0, 900) . PHP_EOL;
}
assert($res->getStatusCode() === 200, 'halaman lock harus 200');
assert(str_contains($body, 'Terkunci'), 'harus render probation-lock');
assert(!str_contains($body, 'filterKategori'), 'tidak boleh render tabel probation');

// 3) API probation tanpa unlock -> 403
$res = req($kernel, 'GET', '/api/karyawan/probation', $admin);
echo 'api locked status: ' . $res->getStatusCode() . PHP_EOL;
assert($res->getStatusCode() === 403, 'API probation harus 403 saat terkunci');

// 4) Export tanpa unlock -> 403
$res = req($kernel, 'GET', '/admin/karyawan/masa-percobaan/export', $admin);
echo 'export locked status: ' . $res->getStatusCode() . PHP_EOL;
assert($res->getStatusCode() === 403, 'export harus 403 saat terkunci');

// 5) Unlock PIN salah -> error
session()->flush();
$res = req($kernel, 'POST', '/admin/karyawan/masa-percobaan/unlock', $admin, ['pin' => '9999']);
echo 'wrong pin status: ' . $res->getStatusCode() . PHP_EOL;
assert(!session('probation_unlocked_at'), 'PIN salah tidak boleh unlock');

// 6) Unlock PIN benar
session()->flush();
$res = req($kernel, 'POST', '/admin/karyawan/masa-percobaan/unlock', $admin, ['pin' => '1234']);
echo 'correct pin status: ' . $res->getStatusCode() . PHP_EOL;
assert(session('probation_unlocked_at') !== null, 'PIN benar harus unlock');

// 7) Setelah unlock -> halaman penuh + API 200
$res = req($kernel, 'GET', '/admin/karyawan/masa-percobaan', $admin);
$body = $res->getContent();
echo 'unlocked page status: ' . $res->getStatusCode() . PHP_EOL;
assert(str_contains($body, 'filterKategori'), 'harus render tabel probation');
assert(str_contains($body, 'id="decisionModal"'), 'modal keputusan harus selalu dirender');
assert(str_contains($body, 'const canDecide = true'), 'canDecide harus true (viewer ikut boleh)');

// viewer juga harus dapat halaman + modal + tombol keputusan
$viewer = User::where('role', 'viewer')->first();
if ($viewer) {
    $res = req($kernel, 'GET', '/admin/karyawan/masa-percobaan', $viewer);
    $vbody = $res->getContent();
    echo 'viewer page status: ' . $res->getStatusCode() . PHP_EOL;
    assert($res->getStatusCode() === 200, 'viewer harus bisa buka halaman');
    assert(str_contains($vbody, 'id="decisionModal"'), 'viewer harus dapat modal keputusan');
    assert(str_contains($vbody, 'const canDecide = true'), 'viewer harus bisa decide');
    auth()->setUser($admin);
}

$res = req($kernel, 'GET', '/api/karyawan/probation?window=all&per_page=500', $admin);
echo 'api unlocked status: ' . $res->getStatusCode() . PHP_EOL;
assert($res->getStatusCode() === 200, 'API probation harus 200 setelah unlock');
$json = json_decode($res->getContent(), true);
echo 'api total: ' . ($json['meta']['total'] ?? '?') . PHP_EOL;

// 8) Detail karyawan probation ikut terkunci (session di-flush dulu: masih unlocked dari step 7)
$probation = App\Models\Karyawans::where('employment_status', 'Probation')->where('status', 'active')->first();
if ($probation) {
    session()->forget('probation_unlocked_at');
    $res = req($kernel, 'GET', '/api/karyawan/' . $probation->id, $admin);
    echo 'show probation locked status: ' . $res->getStatusCode() . PHP_EOL;
    assert($res->getStatusCode() === 403, 'detail karyawan probation harus 403 saat terkunci');

    // karyawan non-probation tetap bisa diakses
    $nonProbation = App\Models\Karyawans::whereIn('employment_status', ['Tetap', 'Kontrak'])->first();
    if ($nonProbation) {
        $res = req($kernel, 'GET', '/api/karyawan/' . $nonProbation->id, $admin);
        echo 'show non-probation status: ' . $res->getStatusCode() . PHP_EOL;
        assert($res->getStatusCode() === 200, 'karyawan non-probation tidak boleh terkunci PIN');
    }
}

// 9) Lock manual -> terkunci lagi
$res = req($kernel, 'POST', '/admin/karyawan/masa-percobaan/lock', $admin);
assert(session('probation_unlocked_at') === null, 'lock harus menghapus session');
echo 'lock status: ' . $res->getStatusCode() . PHP_EOL;

// 10) probation_pin tidak bocor di JSON settings
$json = json_decode(OfficeSetting::get()->toJson(), true);
assert(!array_key_exists('probation_pin', $json), 'probation_pin harus hidden dari JSON');

// 11) Viewer boleh decide (route grup viewer) - pakai transaksi + rollback aman
if ($viewer && $probation) {
    $errors = [];

    Illuminate\Support\Facades\DB::beginTransaction();
    try {
        session(['probation_unlocked_at' => now()]);
        $res = req($kernel, 'POST', '/api/karyawan/' . $probation->id . '/probation/confirm', $viewer, ['note' => 'uji viewer']);
        if ($res->getStatusCode() !== 200) {
            $errors[] = 'viewer decide status ' . $res->getStatusCode();
        }
        if ($probation->fresh()->probation_decision !== 'confirmed') {
            $errors[] = 'viewer decide tidak mengubah data';
        }
    } finally {
        Illuminate\Support\Facades\DB::rollBack();
    }

    if ($errors) {
        echo 'VIEWER DECIDE FAILED: ' . implode('; ', $errors) . PHP_EOL;
        exit(1);
    }
    echo 'viewer decide OK' . PHP_EOL;
}

// restore
$setting->update(['probation_pin' => $original]);
OfficeSetting::clearCache();

echo 'probation PIN gate OK' . PHP_EOL;
