<?php

namespace App\Jobs;

use App\Http\Controllers\Admin\AttendanceController;
use App\Models\ExportFile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBulkCheckOut implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    public function __construct(
        public int $exportFileId,
        public string $date,
        public ?string $notes,
        public array $filters = [],
    ) {}

    public function handle(AttendanceController $controller): void
    {
        $record = ExportFile::find($this->exportFileId);
        if (!$record) {
            return;
        }

        // Bersihkan riwayat bulk checkout lama agar tabel tidak menumpuk.
        ExportFile::where('type', 'bulk_checkout')
            ->where('created_at', '<', now()->subDay())
            ->delete();

        $record->update(['status' => 'processing']);

        try {
            $result = $controller->processBulkCheckOut($this->date, $this->notes, $this->filters);
            $record->update(['status' => 'done', 'result' => $result]);
        } catch (\Throwable $exception) {
            $record->update(['status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 2000)]);
            throw $exception;
        }
    }

    public function failed(\Throwable $exception): void
    {
        ExportFile::whereKey($this->exportFileId)
            ->where('status', '!=', 'failed')
            ->update(['status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 2000)]);
    }
}