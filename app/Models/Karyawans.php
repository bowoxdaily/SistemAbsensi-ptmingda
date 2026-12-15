<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Karyawans extends Model
{
    protected $table = 'employees';

    protected $fillable = [
        'employee_code',
        'fingerspot_pin',
        'nik',
        'name',
        'gender',
        'birth_place',
        'birth_date',
        'marital_status',
        'agama',
        'bangsa',
        'status_kependudukan',
        'tanggungan_anak',
        'nama_ibu_kandung',
        'ktp',
        'kartu_keluarga',
        'department_id',
        'sub_department',
        'sub_department_id',
        'position_id',
        'join_date',
        'employment_status',
        'probation_decision',
        'probation_decided_at',
        'probation_note',
        'probation_decided_by',
        'serikat',
        'lulusan_sekolah',
        'work_schedule_id',
        'supervisor_id',
        'salary_base',
        'allowance_position',
        'bonus',
        'union_deduction',
        'tanggal_resign',
        'tanggal_phk',
        'tanggal_mangkir',
        'tanggal_gagal_probation',
        'tanggal_pending',
        'termination_recommendation',
        'bank',
        'nomor_rekening',
        'tax_npwp',
        'bpjs_kesehatan',
        'bpjs_ketenagakerjaan',
        'bpjs_faskes',
        'baju_dapat',
        'baju_ukuran',
        'baju_qty',
        'mcu',
        'bpjs_kesehatan_registered_at',
        'bpjs_ketenagakerjaan_registered_at',
        'bpjs_updated_at',
        'bpjs_updated_by',
        'address',
        'city',
        'province',
        'desa',
        'kecamatan',
        'kabupaten',
        'postal_code',
        'phone',
        'email',
        'emergency_contact_name',
        'emergency_contact_phone',
        'user_id',
        'status',
        'profile_photo'
    ];

    protected $appends = ['profile_photo_url'];

    protected $casts = [
        'birth_date' => 'date',
        'join_date' => 'date',
        'tanggal_resign'           => 'date',
        'tanggal_phk'             => 'date',
        'tanggal_mangkir'         => 'date',
        'tanggal_gagal_probation' => 'date',
        'tanggal_pending'         => 'date',
        'probation_decided_at'    => 'datetime',
        'bpjs_kesehatan_registered_at' => 'datetime',
        'bpjs_ketenagakerjaan_registered_at' => 'datetime',
        'bpjs_updated_at' => 'datetime',
        'salary_base' => 'decimal:2',
        'allowance_position' => 'decimal:2',
        'bonus' => 'decimal:2',
        'union_deduction' => 'decimal:2',
        'baju_dapat' => 'boolean',
        'baju_qty' => 'integer',
        'mcu' => 'array',
        'tanggungan_anak' => 'integer'
    ];

    public function getProfilePhotoUrlAttribute(): ?string
    {
        $path = $this->profile_photo;

        if (!$path) {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk('r2')->url(ltrim($path, '/'));
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function probationDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'probation_decided_by');
    }

    public function bpjsUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bpjs_updated_by');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Karyawans::class, 'supervisor_id');
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class, 'work_schedule_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'employee_id');
    }

    /**
     * Accessor untuk birth_date - pastikan selalu dalam format Y-m-d
     */
    public function getBirthDateAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Accessor untuk join_date - pastikan selalu dalam format Y-m-d
     */
    public function getJoinDateAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Accessor untuk tanggal_resign - pastikan selalu dalam format Y-m-d
     */
    public function getTanggalResignAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Accessor untuk tanggal_phk - pastikan selalu dalam format Y-m-d
     */
    public function getTanggalPhkAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Accessor untuk tanggal_mangkir - pastikan selalu dalam format Y-m-d
     */
    public function getTanggalMangkirAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Accessor untuk tanggal_gagal_probation - pastikan selalu dalam format Y-m-d
     */
    public function getTanggalGagalProbationAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Accessor untuk tanggal_pending - pastikan selalu dalam format Y-m-d
     */
    public function getTanggalPendingAttribute($value)
    {
        if (!$value) {
            return null;
        }
        try {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value; // Already formatted
            }
            return $this->asDate($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return $value;
        }
    }

    /**
     * Relationship: Warning Letters (SP) for this employee
     */
    public function warningLetters(): HasMany
    {
        return $this->hasMany(WarningLetter::class, 'employee_id');
    }

    /**
     * Relationship: Career history for this employee
     */
    public function careerHistories(): HasMany
    {
        return $this->hasMany(EmployeeCareer::class, 'employee_id')->orderByDesc('effective_date')->orderByDesc('id');
    }

    /**
     * Cek apakah karyawan eligible untuk lembur di hari kerja (weekdays).
     *
     * Hanya jabatan Operator, Staff, dan Pengawas yang mendapat perhitungan overtime di weekdays.
     * Jabatan lain (Supervisor, Kabag, Asmen, Manager, Direktur, dll) TIDAK eligible.
     *
     * @return bool
     */
    public function isEligibleForWeekdayOvertime(): bool
    {
        if (!$this->relationLoaded('position') && $this->position_id) {
            $this->load('position');
        }

        $position = $this->position;

        if (!$position) {
            return false;
        }

        // Jabatan yang MENDAPAT overtime di weekdays (case-insensitive, partial match)
        $eligiblePositions = ['OPERATOR', 'STAFF', 'PENGAWAS'];

        $positionName = strtoupper($position->name);

        foreach ($eligiblePositions as $eligible) {
            if (str_contains($positionName, $eligible)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Karyawan aktif yang data BPJS-nya belum lengkap.
     * Dipakai halaman Data BPJS (list + export).
     *
     * @param  string|null  $search
     * @param  int|null     $departmentId
     */
    public function scopeBpjsIncomplete($query, ?string $search = null, $departmentId = null)
    {
        return $query
            ->where('status', 'active')
            ->when($search, fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->where(function ($q) {
                foreach (['bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'bpjs_faskes'] as $field) {
                    $q->orWhereNull($field)->orWhereRaw("TRIM(CAST(`{$field}` AS CHAR)) = ''");
                }
            });
    }

    /**
     * Sumber tunggal aturan daftar masa percobaan.
     * Dipakai KaryawanController::probationList() dan ProbationExport.
     *
     * Batas akhir probation = join_date + 3 bulan.
     *  - due     : berakhir dalam 0-30 hari ke depan
     *  - overdue : sudah lewat, dibatasi 15 bulan terakhir
     *  - all     : semua probation aktif
     *  - history : semua yang sudah punya keputusan
     *
     * @param  string|null  $window  due|overdue|all|history
     * @param  string|null  $search
     * @param  int|null     $departmentId
     */
    public function scopeProbation($query, ?string $window = 'due', ?string $search = null, $departmentId = null)
    {
        $window = in_array($window, ['due', 'overdue', 'all', 'history'], true) ? $window : 'due';

        $query
            ->when($search, fn ($q) => $q->where(function ($q2) use ($search) {
                $q2->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            }))
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId));

        if ($window === 'history') {
            return $query->whereNotNull('probation_decided_at')
                ->with(['department', 'position', 'probationDecider:id,name'])
                ->orderByDesc('probation_decided_at');
        }

        // join_date = today-3bln     -> berakhir hari ini (sisa 0)
        // join_date = today+30d-3bln -> berakhir 30 hari lagi (sisa 30)
        $todayEnd    = today()->subMonths(3)->toDateString();
        $dueFrom     = today()->addDays(30)->subMonths(3)->toDateString();
        $overdueFrom = today()->subMonths(15)->toDateString();

        return $query->where('employment_status', 'Probation')
            ->where('status', 'active')
            ->whereNotNull('join_date')
            ->when($window === 'due', fn ($q) => $q
                ->whereDate('join_date', '>=', $todayEnd)
                ->whereDate('join_date', '<=', $dueFrom))
            ->when($window === 'overdue', fn ($q) => $q
                ->whereDate('join_date', '<', $todayEnd)
                ->whereDate('join_date', '>=', $overdueFrom))
            ->with(['department', 'position'])
            ->orderBy('join_date');
    }
}
