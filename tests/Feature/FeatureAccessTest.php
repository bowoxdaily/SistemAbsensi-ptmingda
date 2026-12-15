<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FeatureAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['employees', 'users', 'departments', 'sub_departments', 'positions', 'attendance_edit_requests', 'attendance_clarifications', 'announcements', 'warning_letters', 'call_letters'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('viewer');
            $table->string('status')->default('aktif');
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

        Schema::create('attendance_edit_requests', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('attendance_clarifications', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(false);
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->timestamps();
        });

        Schema::create('warning_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('sp_type')->nullable();
            $table->string('sp_number')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->text('violation')->nullable();
            $table->text('description')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('aktif');
            $table->date('completion_date')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('wa_sent_at')->nullable();
            $table->text('wa_message')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('call_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('letter_number')->nullable();
            $table->date('issue_date')->nullable();
            $table->timestamp('meeting_at')->nullable();
            $table->string('location')->nullable();
            $table->text('purpose')->nullable();
            $table->text('description')->nullable();
            $table->string('document_path')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->string('email_status')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->text('email_error')->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('employee_code')->unique();
            $table->string('name');
            $table->string('nik')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('sub_department_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->string('status')->default('active');
            $table->boolean('baju_dapat')->default(false);
            $table->string('baju_ukuran')->nullable();
            $table->integer('baju_qty')->nullable();
            $table->string('employment_status')->nullable();
            $table->string('bpjs_kesehatan')->nullable();
            $table->string('bpjs_ketenagakerjaan')->nullable();
            $table->string('bpjs_faskes')->nullable();
            $table->timestamp('bpjs_kesehatan_registered_at')->nullable();
            $table->timestamp('bpjs_ketenagakerjaan_registered_at')->nullable();
            $table->timestamp('bpjs_updated_at')->nullable();
            $table->unsignedBigInteger('bpjs_updated_by')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach (['employees', 'users', 'departments', 'sub_departments', 'positions', 'attendance_edit_requests', 'attendance_clarifications', 'announcements', 'warning_letters', 'call_letters'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    private function user(string $role, array $features = []): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role . '@example.test',
            'password' => bcrypt('secret'),
            'role' => $role,
            'status' => 'aktif',
            'features' => $features,
        ]);
    }

    public function test_superadmin_bisa_melihat_halaman_akses_fitur(): void
    {
        $superadmin = $this->user('superadmin', ['mcu']);

        $this->actingAs($superadmin)
            ->get('/admin/feature-access')
            ->assertOk()
            ->assertSee('Akses Fitur')
            ->assertSee('Data MCU')
            ->assertSee('Data Baju')
            ->assertSee('Data BPJS')
            ->assertSee('SDM & Disiplin');
    }

    public function test_non_superadmin_tidak_bisa_melihat_atau_mengubah_akses_fitur(): void
    {
        $admin = $this->user('admin');
        $target = $this->user('viewer');

        $this->actingAs($admin)->get('/admin/feature-access')->assertForbidden();
        $this->actingAs($admin)
            ->putJson("/api/admin/feature-access/{$target->id}", ['features' => ['mcu']])
            ->assertForbidden();

        $this->assertSame([], $target->fresh()->features);
    }

    public function test_superadmin_bisa_memberi_dan_mencabut_akses_fitur(): void
    {
        $superadmin = $this->user('superadmin', ['mcu']);
        $target = $this->user('admin');

        $this->actingAs($superadmin)
            ->putJson("/api/admin/feature-access/{$target->id}", ['features' => ['mcu', 'baju']])
            ->assertOk()
            ->assertJsonPath('data.features', ['mcu', 'baju']);

        $this->assertSame(['mcu', 'baju'], $target->fresh()->features);

        $this->actingAs($superadmin)
            ->putJson("/api/admin/feature-access/{$target->id}", ['features' => []])
            ->assertOk()
            ->assertJsonPath('data.features', []);

        $this->assertSame([], $target->fresh()->features);
    }

    public function test_fitur_tidak_dikenal_ditolak(): void
    {
        $superadmin = $this->user('superadmin', ['mcu']);
        $target = $this->user('viewer');

        $this->actingAs($superadmin)
            ->putJson("/api/admin/feature-access/{$target->id}", ['features' => ['payroll']])
            ->assertJsonValidationErrors(['features.0']);
    }

    public function test_akses_fitur_langsung_berlaku_setelah_diubah(): void
    {
        $superadmin = $this->user('superadmin', ['mcu']);
        $target = $this->user('admin');

        $this->actingAs($target)->getJson('/api/karyawan/mcu')->assertForbidden();
        $this->actingAs($target)->getJson('/api/karyawan/baju')->assertForbidden();
        $this->actingAs($target)->getJson('/api/karyawan/bpjs')->assertForbidden();
        $this->actingAs($target)->getJson('/api/admin/call-letters')->assertForbidden();
        $this->actingAs($target)->getJson('/api/admin/warning-letters')->assertForbidden();

        $this->actingAs($superadmin)
            ->putJson("/api/admin/feature-access/{$target->id}", ['features' => ['mcu', 'baju', 'bpjs', 'sdm']])
            ->assertOk();

        $this->actingAs($target->fresh())->getJson('/api/karyawan/mcu')->assertOk();
        $this->actingAs($target->fresh())->getJson('/api/karyawan/baju')->assertOk();
        $this->actingAs($target->fresh())->getJson('/api/karyawan/bpjs')->assertOk();
        $this->actingAs($target->fresh())->getJson('/api/admin/call-letters')->assertOk();
        $this->actingAs($target->fresh())->getJson('/api/admin/warning-letters')->assertOk();
    }
}
