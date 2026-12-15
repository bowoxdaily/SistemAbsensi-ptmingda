<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    /**
     * Satu sumber label jenis cuti: dipakai badge blade, modal JS, filter, WA, dan payroll.
     * Kunci harus sama dengan enum `leaves.leave_type`.
     */
    public const TYPE_LABELS = [
        'cuti' => 'Cuti',
        'cuti_tahunan' => 'Cuti Tahunan',
        'cuti_umrah' => 'Cuti Umrah',
        'cuti_menikah' => 'Cuti Menikah',
        'cuti_duka' => 'Cuti Duka',
        'cuti_hamil' => 'Cuti Hamil',
        'cuti_istri_melahirkan' => 'Cuti Istri Melahirkan',
        'cuti_keguguran' => 'Cuti Keguguran',
        'cuti_baptis_anak' => 'Cuti Baptis Anak',
        'cuti_khitanan_anak' => 'Cuti Khitanan Anak',
        'cuti_menikahkan_anak' => 'Cuti Menikahkan Anak',
        'cuti_nasional' => 'Cuti Nasional',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
    ];

    protected $fillable = [
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'attachment',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'integer',
        'approved_at' => 'datetime',
    ];

    /** @return array<string, string> */
    public static function labels(): array
    {
        return self::TYPE_LABELS;
    }

    /** Status `attendances` yang berasal dari cuti/izin (sama dengan enum hasil migrasi). */
    public static function attendanceStatuses(): array
    {
        return array_keys(self::TYPE_LABELS);
    }

    /** Status attendance cuti berbayar (izin & sakit dihitung terpisah di payroll). */
    public static function cutiStatuses(): array
    {
        return array_values(array_diff(array_keys(self::TYPE_LABELS), ['izin', 'sakit']));
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->leave_type]
            ?? ucfirst(str_replace('_', ' ', (string) $this->leave_type));
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return match ($this->leave_type) {
            'izin' => 'bg-label-info',
            'sakit' => 'bg-label-warning',
            'cuti_umrah' => 'bg-label-success',
            default => 'bg-label-primary',
        };
    }

    /** Jumlah hari kerja (Senin-Jumat) dalam rentang, inklusif. Kuota cuti memakai basis ini. */
    public static function weekdayCount($start, $end): int
    {
        $days = 0;
        $cursor = \Carbon\Carbon::parse($start)->startOfDay();
        $last = \Carbon\Carbon::parse($end)->startOfDay();

        for (; $cursor->lte($last); $cursor->addDay()) {
            if ($cursor->isWeekday()) {
                $days++;
            }
        }

        return $days;
    }

    /**
     * Relasi ke Employee
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Relasi ke User yang approve
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
