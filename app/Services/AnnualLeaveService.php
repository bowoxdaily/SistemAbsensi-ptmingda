<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Karyawans;
use App\Models\Leave;
use Illuminate\Support\Carbon;

/**
 * Kuota cuti tahunan: hak per jabatan, periode hak, hutang, terpakai, sisa.
 */
class AnnualLeaveService
{
    public function summary(Employee|Karyawans $employee): array
    {
        $joinDate = $employee->join_date ? Carbon::parse($employee->join_date) : null;
        $today = today();

        $entitlement = $this->entitlement($employee);
        $firstEntitlementDate = $joinDate?->copy()->addYear();
        $leaveStart = null;

        if ($firstEntitlementDate && $firstEntitlementDate->lte($today)) {
            $leaveStart = $firstEntitlementDate->copy()->addYears((int) $firstEntitlementDate->diffInYears($today));
            if ($leaveStart->gt($today)) {
                $leaveStart->subYear();
            }
        }

        $leaveEnd = $leaveStart?->copy()->addYear()->subDay();
        $isDebtPeriod = !$leaveStart || $leaveStart->equalTo($firstEntitlementDate);

        $debt = $joinDate && $firstEntitlementDate && $isDebtPeriod
            ? $this->countDates($employee->id, $joinDate, $firstEntitlementDate->copy()->subDay())
            : 0;

        $used = $leaveStart ? $this->countDates($employee->id, $leaveStart, $leaveEnd) : 0;

        // Cuti approved yang tanggalnya belum lewat: belum ada row attendances, tapi sudah memakai kuota.
        $committed = $leaveStart ? $this->futureApprovedDays($employee->id, $leaveStart, $leaveEnd) : 0;

        return [
            // Kuota dihitung di muka: berlaku sejak join, bukan hanya setelah periode hak pertama.
            'entitlement' => $entitlement,
            'debt' => $debt,
            'used' => $used,
            'committed' => $committed,
            // Bisa negatif bila pemakaian melebihi hak; jangan di-clamp ke 0.
            'remaining' => $entitlement - $debt - $used - $committed,
            'period_start' => $leaveStart?->toDateString(),
            'period_end' => $leaveEnd?->toDateString(),
            'first_entitlement_date' => $firstEntitlementDate?->toDateString(),
        ];
    }

    private function entitlement(Employee|Karyawans $employee): int
    {
        $positionName = mb_strtoupper($employee->position->name ?? '');

        return str_contains($positionName, 'ASS MEN') || str_contains($positionName, 'ASSISTANT MANAGER')
            ? 16
            : (str_contains($positionName, 'KABAG') ? 14 : (str_contains($positionName, 'MANAGER') ? 18 : 12));
    }

    private function countDates(int $employeeId, Carbon $start, Carbon $end): int
    {
        return Attendance::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'cuti_tahunan')
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->distinct()
            ->count('attendance_date');
    }

    private function futureApprovedDays(int $employeeId, Carbon $start, Carbon $end): int
    {
        // Hari yang sudah punya row attendances (hasil approve sebelumnya) sudah dihitung di `used`.
        $covered = Attendance::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'cuti_tahunan')
            ->whereBetween('attendance_date', [today()->addDay()->toDateString(), $end->toDateString()])
            ->pluck('attendance_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->flip()
            ->all();

        return Leave::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type', 'cuti_tahunan')
            ->where('status', 'approved')
            ->whereDate('start_date', '>', today())
            ->whereDate('start_date', '<=', $end)
            ->get()
            ->sum(function (Leave $leave) use ($start, $end, $covered) {
                $days = 0;
                $cursor = $leave->start_date->copy()->max($start);
                $last = $leave->end_date->copy()->min($end);

                for (; $cursor->lte($last); $cursor->addDay()) {
                    if ($cursor->isWeekday() && !isset($covered[$cursor->toDateString()])) {
                        $days++;
                    }
                }

                return $days;
            });
    }
}
