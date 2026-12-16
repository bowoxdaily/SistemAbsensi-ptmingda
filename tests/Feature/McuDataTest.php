<?php

namespace Tests\Feature;

use App\Exports\McuExport;
use App\Imports\McuImport;
use App\Models\Karyawans;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class McuDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['employees', 'users', 'departments', 'sub_departments', 'positions'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('viewer');
            $table->json('features')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('sub_departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code')->unique();
            $table->string('name');
            $table->string('nik')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('sub_department_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->string('status')->default('active');
            $table->json('mcu')->nullable();
            $table->timestamps();
        });

    }

    protected function tearDown(): void
    {
        foreach (['employees', 'users', 'departments', 'sub_departments', 'positions'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    private function admin(array $features = ['mcu']): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('secret'),
            'role' => 'admin',
            'features' => $features,
        ]);
    }

    private function employee(array $attributes = []): Karyawans
    {
        return Karyawans::create(array_merge([
            'employee_code' => 'EMP001',
            'name' => 'Karyawan Uji',
            'status' => 'active',
        ], $attributes));
    }

    public function test_user_di_luar_whitelist_tidak_bisa_akses_mcu(): void
    {
        $user = $this->admin([]);
        $employee = $this->employee();

        $this->assertFalse($user->hasMcuAccess());

        $this->actingAs($user)->get('/admin/karyawan/mcu')->assertForbidden();
        $this->actingAs($user)->get('/admin/karyawan/mcu/export')->assertForbidden();
        $this->actingAs($user)->postJson('/admin/karyawan/mcu/import')->assertForbidden();
        $this->actingAs($user)->getJson('/api/karyawan/mcu')->assertForbidden();
        $this->actingAs($user)
            ->putJson("/api/karyawan/{$employee->id}/mcu", ['mcu' => []])
            ->assertForbidden();
    }

    public function test_user_whitelist_bisa_akses_mcu(): void
    {
        $user = $this->admin(['mcu']);

        $employee = $this->employee();

        $this->assertTrue($user->hasMcuAccess());

        $this->actingAs($user)->getJson('/api/karyawan/mcu')->assertOk();
        $this->actingAs($user)
            ->putJson("/api/karyawan/{$employee->id}/mcu", [
                'mcu' => [['tanggal' => '2025-01-01', 'status' => 'fit', 'klinik' => 'Klinik A']],
            ])
            ->assertOk();

        $this->assertSame('fit', $employee->fresh()->mcu[0]['status']);
    }

    public function test_update_mcu_menyimpan_lima_baris_dan_membuang_baris_kosong(): void
    {
        $employee = $this->employee();

        $response = $this->actingAs($this->admin())
            ->putJson("/api/karyawan/{$employee->id}/mcu", [
                'mcu' => [
                    ['tanggal' => '2024-01-05', 'status' => 'fit', 'klinik' => 'Klinik A'],
                    ['tanggal' => '', 'status' => '', 'klinik' => ''],
                    ['tanggal' => '2025-02-10', 'status' => 'fit_with_note', 'klinik' => 'Klinik B'],
                ],
            ]);

        $response->assertOk()->assertJson(['success' => true]);
        $response->assertJsonPath('data.mcu.0.status', 'fit');
        $response->assertJsonPath('data.mcu.1.status', 'fit_with_note');

        $saved = $employee->fresh()->mcu;

        $this->assertCount(2, $saved, 'Baris MCU kosong harus dibuang');
        $this->assertSame('2024-01-05', $saved[0]['tanggal']);
        $this->assertSame('2025-02-10', $saved[1]['tanggal']);
    }

    public function test_update_mcu_menolak_status_tidak_valid(): void
    {
        $employee = $this->employee();

        $this->actingAs($this->admin())
            ->putJson("/api/karyawan/{$employee->id}/mcu", [
                'mcu' => [
                    ['tanggal' => '2025-01-01', 'status' => 'sehat', 'klinik' => 'Klinik A'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mcu.0.status']);

        $this->assertNull($employee->fresh()->mcu);
    }

    public function test_update_mcu_menolak_lebih_dari_lima_baris(): void
    {
        $employee = $this->employee();

        $rows = array_fill(0, 6, ['tanggal' => '2025-01-01', 'status' => 'fit', 'klinik' => 'Klinik A']);

        $this->actingAs($this->admin())
            ->putJson("/api/karyawan/{$employee->id}/mcu", ['mcu' => $rows])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mcu']);
    }

    public function test_viewer_tidak_boleh_update_mcu(): void
    {
        $employee = $this->employee();

        $viewer = User::create([
            'name' => 'Viewer',
            'email' => 'viewer@example.test',
            'password' => bcrypt('secret'),
            'role' => 'viewer',
            'features' => ['mcu'],
        ]);

        $this->actingAs($viewer)
            ->putJson("/api/karyawan/{$employee->id}/mcu", [
                'mcu' => [['tanggal' => '2025-01-01', 'status' => 'fit', 'klinik' => 'Klinik A']],
            ])
            ->assertForbidden();

        $this->assertNull($employee->fresh()->mcu);
    }

    public function test_list_mcu_menyertakan_riwayat_dan_filter_pencarian(): void
    {
        $this->employee([
            'mcu' => [
                ['tanggal' => '2025-03-01', 'status' => 'temporary_unfit', 'klinik' => 'Klinik C'],
            ],
        ]);
        $this->employee(['employee_code' => 'EMP002', 'name' => 'Karyawan Lain']);

        $response = $this->actingAs($this->admin())
            ->getJson('/api/karyawan/mcu?search=EMP001&per_page=all');

        $response->assertOk()->assertJsonPath('success', true);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.employee_code', 'EMP001');
        $response->assertJsonPath('data.0.mcu.0.status', 'temporary_unfit');
    }

    public function test_list_mcu_menampilkan_semua_status_karyawan(): void
    {
        $this->employee();
        $this->employee(['employee_code' => 'EMP002', 'name' => 'Karyawan Resign', 'status' => 'resign']);
        $this->employee(['employee_code' => 'EMP003', 'name' => 'Karyawan Nonaktif', 'status' => 'inactive']);

        $response = $this->actingAs($this->admin())
            ->getJson('/api/karyawan/mcu?per_page=all');

        $response->assertOk()->assertJsonCount(3, 'data');

        $statuses = collect($response->json('data'))->pluck('status')->all();
        $this->assertEqualsCanonicalizing(['active', 'inactive', 'resign'], $statuses);
    }

    public function test_import_merge_hanya_menimpa_baris_yang_diisi(): void
    {
        $employee = $this->employee([
            'mcu' => [
                ['tanggal' => '2024-01-05', 'status' => 'fit', 'klinik' => 'Klinik A'],
                ['tanggal' => '2025-02-10', 'status' => 'fit_with_note', 'klinik' => 'Klinik B'],
            ],
        ]);

        $import = new McuImport();
        $import->collection(collect([[
            'kode_karyawan' => 'EMP001',
            'mcu_1_tanggal' => '2024-06-01',
            'mcu_1_status' => 'tidak fit',
            'mcu_1_klinik' => 'Klinik X',
            'mcu_2_tanggal' => null,
            'mcu_2_status' => null,
            'mcu_2_klinik' => null,
        ]]));

        $this->assertSame([], $import->errors);
        $this->assertSame(1, $import->updated);

        $saved = $employee->fresh()->mcu;

        $this->assertCount(2, $saved, 'Baris kosong di Excel tidak boleh menghapus data lama');
        $this->assertSame('2024-06-01', $saved[0]['tanggal']);
        $this->assertSame('temporary_unfit', $saved[0]['status']);
        $this->assertSame('2025-02-10', $saved[1]['tanggal'], 'MCU 2 lama harus tetap');
        $this->assertSame('Klinik B', $saved[1]['klinik']);
    }

    public function test_import_menolak_kode_tidak_dikenal_dan_status_tidak_valid(): void
    {
        $employee = $this->employee();

        $import = new McuImport();
        $import->collection(collect([
            [
                'kode_karyawan' => 'EMP404',
                'mcu_1_tanggal' => '2025-01-01',
                'mcu_1_status' => 'Fit',
                'mcu_1_klinik' => 'Klinik A',
            ],
            [
                'kode_karyawan' => 'EMP001',
                'mcu_1_tanggal' => '2025-01-01',
                'mcu_1_status' => 'sehat',
                'mcu_1_klinik' => 'Klinik A',
            ],
        ]));

        $this->assertSame(0, $import->updated);
        $this->assertCount(2, $import->errors);
        $this->assertNull($employee->fresh()->mcu, 'Baris ber-error tidak boleh mengubah data karyawan');
    }

    public function test_import_menolak_baris_mcu_bolong(): void
    {
        $employee = $this->employee();

        $import = new McuImport();
        $import->collection(collect([[
            'kode_karyawan' => 'EMP001',
            'mcu_1_tanggal' => null,
            'mcu_1_status' => null,
            'mcu_1_klinik' => null,
            'mcu_2_tanggal' => '2025-03-01',
            'mcu_2_status' => 'fit',
            'mcu_2_klinik' => 'Klinik B',
        ]]));

        $this->assertSame(0, $import->updated);
        $this->assertCount(1, $import->errors);
        $this->assertStringContainsString('MCU 2 terisi tapi MCU 1 kosong', $import->errors[0]);
        $this->assertNull($employee->fresh()->mcu);
    }

    public function test_import_menerima_karyawan_non_aktif(): void
    {
        $employee = $this->employee([
            'status' => 'resign',
            'mcu' => [['tanggal' => '2024-01-05', 'status' => 'fit', 'klinik' => 'Klinik A']],
        ]);

        $import = new McuImport();
        $import->collection(collect([[
            'kode_karyawan' => 'EMP001',
            'mcu_1_tanggal' => '05/01/2025',
            'mcu_1_status' => 'Fit',
            'mcu_1_klinik' => 'Klinik Z',
        ]]));

        $this->assertSame([], $import->errors);
        $this->assertSame(1, $import->updated);
        $this->assertSame('2025-01-05', $employee->fresh()->mcu[0]['tanggal']);
    }

    public function test_import_menerima_tanggal_dd_mm_yyyy(): void
    {
        $employee = $this->employee();

        $import = new McuImport();
        $import->collection(collect([[
            'kode_karyawan' => 'EMP001',
            'mcu_1_tanggal' => '05/01/2025',
            'mcu_1_status' => 'Fit',
            'mcu_1_klinik' => 'Klinik A',
        ]]));

        $this->assertSame([], $import->errors);
        $this->assertSame('2025-01-05', $employee->fresh()->mcu[0]['tanggal']);
    }

    public function test_export_then_import_round_trips_mcu(): void
    {
        $employee = $this->employee([
            'mcu' => [
                ['tanggal' => '2024-01-05', 'status' => 'fit', 'klinik' => 'Klinik A'],
                ['tanggal' => '2025-02-10', 'status' => 'fit_with_note', 'klinik' => 'Klinik B'],
            ],
        ]);

        $path = 'mcu-test/export.xlsx';
        Excel::store(new McuExport(collect([$employee])), $path, 'local');

        $employee->update(['mcu' => null]);

        $import = new McuImport();
        Excel::import($import, Storage::disk('local')->path($path));

        $this->assertSame([], $import->errors);
        $this->assertSame(1, $import->updated);

        $saved = $employee->fresh()->mcu;

        $this->assertCount(2, $saved);
        $this->assertSame('2024-01-05', $saved[0]['tanggal']);
        $this->assertSame('fit', $saved[0]['status']);
        $this->assertSame('Klinik A', $saved[0]['klinik']);
        $this->assertSame('fit_with_note', $saved[1]['status']);

        $sheet = IOFactory::load(Storage::disk('local')->path($path))->getActiveSheet();
        $this->assertSame('Status Karyawan', $sheet->getCell('C1')->getValue());
        $this->assertSame('Aktif', $sheet->getCell('C2')->getValue());
        $this->assertSame('dd/mm/yyyy', $sheet->getStyle('G2')->getNumberFormat()->getFormatCode());
        $this->assertSame('date', $sheet->getCell('G2')->getDataValidation()->getType(),
            'Kolom tanggal harus bertipe date supaya Excel menampilkan date picker');
        $this->assertSame('list', $sheet->getCell('H2')->getDataValidation()->getType(),
            'Kolom status MCU harus dropdown');
        $this->assertSame('"Fit To Work,Fit With Note,Fit With Note Khusus,Temporary Unfit"', $sheet->getCell('H2')->getDataValidation()->getFormula1());
        // Xlsx writer membalik flag; true = panah dropdown tampil (showDropDown="0").
        $this->assertTrue($sheet->getCell('H2')->getDataValidation()->getShowDropDown());

        Storage::disk('local')->deleteDirectory('mcu-test');
    }
}
