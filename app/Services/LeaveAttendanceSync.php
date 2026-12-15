<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Leave;

/**
 * Sinkronisasi cuti yang disetujui ke tabel `attendances`.
 *
 * Sebelum ini cron `attendance:generate-absent` hanya melihat leave yang sudah approved
 * saat hari-H; approve yang telat (retroaktif) meninggalkan row `alpha` sehingga gaji terpotong.
 */
class LeaveAttendanceSync
{
    /**
     * Tandai hari kerja dalam rentang cuti sebagai status cuti.
     * Row absen nyata (check_in terisi / hadir / cuti lain) tidak ditimpa.
     */
    public function apply(Leave $leave): int
    {
        $dates = $this->weekdays($leave);

        if ($dates === []) {
            return 0;
        }

        $existing = Attendance::where('employee_id', $leave->employee_id)
            ->whereIn('attendance_date', $dates)
            ->get()
            ->keyBy(fn (Attendance $attendance) => $attendance->attendance_date->toDateString());

        $notes = $this->notes($leave);
        $now = now();
        $rows = [];
        $touched = 0;

        foreach ($dates as $date) {
            $attendance = $existing->get($date);

            if ($attendance) {
                // Hanya row alpha hasil auto-generate yang boleh diubah.
                if ($attendance->status !== 'alpha' || $attendance->check_in !== null) {
                    continue;
                }

                $attendance->update(['status' => $leave->leave_type, 'notes' => $notes]);
                $touched++;

                continue;
            }

            $rows[] = [
                'employee_id' => $leave->employee_id,
                'attendance_date' => $date,
                'check_in' => null,
                'check_out' => null,
                'status' => $leave->leave_type,
                'late_minutes' => 0,
                'notes' => $notes,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            Attendance::insert($chunk);
        }

        return $touched + count($rows);
    }

    /** Hapus row hasil sinkronisasi cuti ini (dipakai saat leave dihapus admin). */
    public function revert(Leave $leave): int
    {
        $dates = $this->weekdays($leave);

        if ($dates === []) {
            return 0;
        }

        return Attendance::where('employee_id', $leave->employee_id)
            ->whereIn('attendance_date', $dates)
            ->where('status', $leave->leave_type)
            ->whereNull('check_in')
            ->where('notes', 'like', 'Auto-generated:%(approved)%')
            ->delete();
    }

    private function notes(Leave $leave): string
    {
        return "Auto-generated: {$leave->leave_type} (approved) - {$leave->reason}";
    }

    /** @return string[] tanggal (Y-m-d) hari kerja dalam rentang cuti */
    private function weekdays(Leave $leave): array
    {
        $dates = [];
        $cursor = $leave->start_date->copy();
        $last = $leave->end_date->copy();

        for (; $cursor->lte($last); $cursor->addDay()) {
            if ($cursor->isWeekday()) {
                $dates[] = $cursor->toDateString();
            }
        }

        return $dates;
    }
}
