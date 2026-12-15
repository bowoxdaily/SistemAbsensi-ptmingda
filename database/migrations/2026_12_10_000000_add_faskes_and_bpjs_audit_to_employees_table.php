<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('bpjs_faskes', 100)->nullable()->after('bpjs_ketenagakerjaan')
                ->comment('Nama faskes tingkat 1 BPJS Kesehatan');
            $table->timestamp('bpjs_kesehatan_registered_at')->nullable()->after('bpjs_faskes');
            $table->timestamp('bpjs_ketenagakerjaan_registered_at')->nullable()->after('bpjs_kesehatan_registered_at');
            $table->timestamp('bpjs_updated_at')->nullable()->after('bpjs_ketenagakerjaan_registered_at');
            $table->foreignId('bpjs_updated_by')->nullable()->after('bpjs_updated_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bpjs_updated_by');
            $table->dropColumn([
                'bpjs_faskes',
                'bpjs_kesehatan_registered_at',
                'bpjs_ketenagakerjaan_registered_at',
                'bpjs_updated_at',
            ]);
        });
    }
};
