<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('baju_ukuran', 10)->nullable()->after('bpjs_ketenagakerjaan')
                ->comment('Ukuran baju: S/M/L/XL/XXL/XXXL');
            $table->unsignedSmallInteger('baju_qty')->nullable()->after('baju_ukuran')
                ->comment('Jumlah baju yang diterima');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['baju_ukuran', 'baju_qty']);
        });
    }
};
