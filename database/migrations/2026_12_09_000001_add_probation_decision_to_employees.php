<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('probation_decision', 20)->nullable()->after('employment_status');
            $table->timestamp('probation_decided_at')->nullable()->after('probation_decision');
            $table->text('probation_note')->nullable()->after('probation_decided_at');
            $table->foreignId('probation_decided_by')->nullable()->after('probation_note')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('probation_decided_by');
            $table->dropColumn(['probation_decision', 'probation_decided_at', 'probation_note']);
        });
    }
};
