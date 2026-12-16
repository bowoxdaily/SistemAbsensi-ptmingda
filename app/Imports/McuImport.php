<?php

namespace App\Imports;

use App\Exports\McuExport;
use App\Models\Karyawans;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class McuImport implements ToCollection, WithHeadingRow
{
    public const MAX_ROWS = 5;

    public int $updated = 0;

    public array $errors = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $code = trim((string) ($row['kode_karyawan'] ?? ''));

            if ($code === '') {
                continue;
            }

            $employee = Karyawans::where('employee_code', $code)->first();

            if (!$employee) {
                $this->errors[] = "Baris {$line}: kode {$code} tidak ditemukan.";
                continue;
            }

            $existing = is_array($employee->mcu) ? array_values($employee->mcu) : [];
            $slots = [];
            for ($i = 0; $i < self::MAX_ROWS; $i++) {
                $slots[$i] = is_array($existing[$i] ?? null) ? $existing[$i] : [];
            }

            $rowErrors = [];

            for ($n = 1; $n <= self::MAX_ROWS; $n++) {
                $tanggalRaw = $row["mcu_{$n}_tanggal"] ?? null;
                $statusRaw = $row["mcu_{$n}_status"] ?? null;
                $klinikRaw = $row["mcu_{$n}_klinik"] ?? null;

                // Baris kosong di Excel: data lama di posisi itu dipertahankan.
                if ($this->isBlank($tanggalRaw) && $this->isBlank($statusRaw) && $this->isBlank($klinikRaw)) {
                    continue;
                }

                $tanggal = $this->parseDate($tanggalRaw);
                if ($tanggal === null) {
                    $rowErrors[] = "Baris {$line}: tanggal MCU {$n} tidak valid.";
                }

                $status = $this->isBlank($statusRaw) ? null : $this->parseStatus($statusRaw);
                if (!$this->isBlank($statusRaw) && $status === null) {
                    $rowErrors[] = "Baris {$line}: status MCU {$n} harus salah satu dari " . implode(', ', McuExport::STATUS_LABEL) . '.';
                }

                $klinik = trim((string) $klinikRaw);
                if (mb_strlen($klinik) > 100) {
                    $rowErrors[] = "Baris {$line}: nama klinik MCU {$n} maksimal 100 karakter.";
                }

                $slots[$n - 1] = [
                    'tanggal' => $tanggal,
                    'status' => $status,
                    'klinik' => $klinik !== '' ? $klinik : null,
                ];
            }

            $merged = $this->normalizeRows($slots);

            $filled = array_map(fn ($slot) => array_filter($slot, fn ($value) => !$this->isBlank($value)) !== [], $slots);
            foreach ($filled as $position => $hasData) {
                if ($hasData && $position > 0 && !$filled[$position - 1]) {
                    $rowErrors[] = "Baris {$line}: MCU " . ($position + 1) . ' terisi tapi MCU ' . $position . ' kosong. Isi MCU ' . $position . ' dulu atau kosongkan MCU ' . ($position + 1) . '.';
                    break;
                }
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $error) {
                    $this->errors[] = $error;
                }

                continue;
            }

            $employee->update(['mcu' => $merged]);
            $this->updated++;
        }
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '';
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($this->isBlank($value)) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            $text = trim((string) $value);

            // dd/mm/yyyy atau dd-mm-yyyy: jangan biarkan Carbon baca sebagai m/d/Y.
            foreach (['d/m/Y', 'd-m-Y'] as $format) {
                $parsed = \DateTime::createFromFormat('!' . $format, $text);
                if ($parsed && $parsed->format($format) === $text) {
                    return $parsed->format('Y-m-d');
                }
            }

            return Carbon::parse($text)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseStatus(mixed $value): ?string
    {
        $normalized = strtolower(str_replace('_', ' ', trim((string) $value)));

        $aliases = [
            'fit' => 'fit',
            'fit to work' => 'fit',
            'fit with note' => 'fit_with_note',
            'fit dengan catatan' => 'fit_with_note',
            'fit with note khusus' => 'fit_with_note_khusus',
            'fit dengan catatan khusus' => 'fit_with_note_khusus',
            'temporary unfit' => 'temporary_unfit',
            'tidak fit' => 'temporary_unfit',
            'unfit' => 'temporary_unfit',
        ];

        return $aliases[$normalized] ?? null;
    }

    /**
     * Buang baris kosong, urutan tetap MCU 1..5.
     */
    private function normalizeRows(array $rows): array
    {
        $clean = array_map(fn ($row) => array_filter([
            'tanggal' => $row['tanggal'] ?? null,
            'status' => $row['status'] ?? null,
            'klinik' => $row['klinik'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''), $rows);

        return array_values(array_filter($clean));
    }
}
