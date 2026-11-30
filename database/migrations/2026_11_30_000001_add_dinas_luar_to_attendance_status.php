<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE attendances MODIFY COLUMN status ENUM('hadir', 'terlambat', 'izin', 'sakit', 'alpha', 'cuti', 'libur', 'cuti_bersama', 'lembur', 'off', 'cuti_khusus', 'cuti_tahunan', 'cuti_umrah', 'skorsing', 'cuti_hamil', 'cuti_menikah', 'cuti_duka', 'cuti_istri_melahirkan', 'cuti_keguguran', 'cuti_baptis_anak', 'cuti_khitanan_anak', 'cuti_menikahkan_anak', 'cuti_nasional', 'dinas_luar') DEFAULT 'hadir' COMMENT 'Status Kehadiran'");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE attendances MODIFY COLUMN status ENUM('hadir', 'terlambat', 'izin', 'sakit', 'alpha', 'cuti', 'libur', 'cuti_bersama', 'lembur', 'off', 'cuti_khusus', 'cuti_tahunan', 'cuti_umrah', 'skorsing', 'cuti_hamil', 'cuti_menikah', 'cuti_duka', 'cuti_istri_melahirkan', 'cuti_keguguran', 'cuti_baptis_anak', 'cuti_khitanan_anak', 'cuti_menikahkan_anak', 'cuti_nasional') DEFAULT 'hadir' COMMENT 'Status Kehadiran'");
        }
    }
};