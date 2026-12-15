<?php

namespace Tests\Feature;

use App\Exports\BajuExport;
use App\Imports\BajuImport;
use App\Models\Karyawans;
use App\Models\Position;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class BajuImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');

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
            $table->string('status')->default('active');
            $table->boolean('baju_dapat')->default(false);
            $table->string('baju_ukuran')->nullable();
            $table->integer('baju_qty')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');

        parent::tearDown();
    }

    public function test_import_updates_eligible_employees_and_reports_invalid_rows(): void
    {
        $pengawas = Position::create(['name' => 'PENGAWAS']);
        $staff = Position::create(['name' => 'STAFF']);

        $eligible = Karyawans::create([
            'employee_code' => 'EMP001',
            'name' => 'Eligible',
            'position_id' => $pengawas->id,
            'status' => 'active',
        ]);

        Karyawans::create([
            'employee_code' => 'EMP002',
            'name' => 'Staff',
            'position_id' => $staff->id,
            'status' => 'active',
        ]);

        $tidakDapat = Karyawans::create([
            'employee_code' => 'EMP003',
            'name' => 'Tidak Dapat',
            'position_id' => $pengawas->id,
            'status' => 'active',
        ]);

        $import = new BajuImport();
        $import->collection(collect([
            ['kode_karyawan' => 'EMP001', 'dapat_baju' => 'Ya', 'ukuran' => 'l', 'qty' => 2],
            ['kode_karyawan' => 'EMP002', 'dapat_baju' => 'Ya', 'ukuran' => 'L', 'qty' => 2],
            ['kode_karyawan' => 'EMP003', 'dapat_baju' => 'Tidak', 'ukuran' => 'L', 'qty' => 2],
            ['kode_karyawan' => 'EMP404', 'dapat_baju' => 'Ya', 'ukuran' => 'L', 'qty' => 2],
            ['kode_karyawan' => 'EMP001', 'dapat_baju' => 'Ya', 'ukuran' => 'ZZ', 'qty' => 2],
        ]));

        $this->assertSame(2, $import->updated);
        $this->assertCount(3, $import->errors);

        $this->assertTrue($eligible->fresh()->baju_dapat);
        $this->assertSame('L', $eligible->fresh()->baju_ukuran);
        $this->assertSame(2, $eligible->fresh()->baju_qty);

        $this->assertFalse($tidakDapat->fresh()->baju_dapat);
        $this->assertNull($tidakDapat->fresh()->baju_ukuran);
        $this->assertNull($tidakDapat->fresh()->baju_qty);
    }

    public function test_export_then_import_round_trips_baju_data(): void
    {
        $pengawas = Position::create(['name' => 'SUPERVISOR PRODUKSI']);

        $employee = Karyawans::create([
            'employee_code' => 'EMP010',
            'name' => 'Round Trip',
            'position_id' => $pengawas->id,
            'status' => 'active',
            'baju_dapat' => true,
            'baju_ukuran' => 'XL',
            'baju_qty' => 3,
        ]);

        $path = 'baju-test/export.xlsx';
        Excel::store(new BajuExport(collect([$employee])), $path, 'local');

        $employee->update(['baju_dapat' => false, 'baju_ukuran' => null, 'baju_qty' => null]);

        $import = new BajuImport();
        Excel::import($import, Storage::disk('local')->path($path));

        $this->assertSame([], $import->errors);
        $this->assertSame(1, $import->updated);
        $this->assertTrue($employee->fresh()->baju_dapat);
        $this->assertSame('XL', $employee->fresh()->baju_ukuran);
        $this->assertSame(3, $employee->fresh()->baju_qty);

        Storage::disk('local')->deleteDirectory('baju-test');
    }
}
