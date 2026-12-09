<?php

namespace App\Console\Commands;

use App\Models\Karyawans;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PromoteOverdueProbation extends Command
{
    protected $signature = 'karyawan:promote-overdue-probation
                            {--months=1 : Toleransi keterlambatan setelah masa percobaan 3 bulan}
                            {--dry-run : Tampilkan saja, tanpa update}';

    protected $description = 'Ubah karyawan probation yang terlambat lebih dari N bulan menjadi karyawan tetap.';

    public function handle(): int
    {
        $months = max(0, (int) $this->option('months'));
        $dryRun = (bool) $this->option('dry-run');

        // Akhir probation = join_date + 3 bulan. Terlambat > N bulan berarti
        // join_date lebih lama dari (hari ini - 3 bulan - N bulan).
        $cutoff = today()->subMonths(3 + $months)->toDateString();

        $query = Karyawans::query()
            ->where('employment_status', 'Probation')
            ->where('status', 'active')
            ->whereNotNull('join_date')
            ->whereDate('join_date', '<', $cutoff);

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Tidak ada karyawan probation yang terlambat.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn("[dry-run] {$total} karyawan akan diubah menjadi Tetap (join_date < {$cutoff}).");

            (clone $query)->orderBy('join_date')
                ->get(['id', 'employee_code', 'name', 'join_date', 'employment_status'])
                ->each(function (Karyawans $e) {
                    $end = Carbon::parse($e->join_date)->addMonths(3)->toDateString();
                    $this->line("  {$e->employee_code}  {$e->name}  masuk={$e->join_date} berakhir={$end}");
                });

            return self::SUCCESS;
        }

        $updated = 0;

        (clone $query)->orderBy('id')->chunkById(200, function ($rows) use (&$updated, $months) {
            foreach ($rows as $e) {
                $e->update([
                    'employment_status'   => 'Tetap',
                    'probation_decision'  => 'auto_promoted',
                    'probation_decided_at'=> now(),
                    'probation_note'      => "Auto: terlambat lebih dari {$months} bulan",
                ]);

                $updated++;
            }
        });

        $this->info("{$updated} karyawan diubah menjadi Tetap.");

        return self::SUCCESS;
    }
}
