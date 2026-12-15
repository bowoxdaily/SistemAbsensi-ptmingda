<?php

namespace App\Imports;

use App\Models\Karyawans;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BajuImport implements ToCollection, WithHeadingRow
{
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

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

            $employee = Karyawans::with('position')
                ->where('employee_code', $code)
                ->first();

            if (!$employee || $employee->status !== 'active') {
                $this->errors[] = "Baris {$line}: kode {$code} tidak ditemukan atau tidak aktif.";
                continue;
            }

            if (!$employee->position?->isBajuEligible()) {
                $this->errors[] = "Baris {$line}: {$code} bukan jabatan pengawas ke atas.";
                continue;
            }

            $dapat = $this->parseDapat($row['dapat_baju'] ?? '');
            if ($dapat === null) {
                $this->errors[] = "Baris {$line}: Dapat Baju harus Ya atau Tidak.";
                continue;
            }

            if (!$dapat) {
                $employee->update([
                    'baju_dapat' => false,
                    'baju_ukuran' => null,
                    'baju_qty' => null,
                ]);
                $this->updated++;
                continue;
            }

            $ukuran = strtoupper(trim((string) ($row['ukuran'] ?? $row['ukuran_baju'] ?? '')));
            if (!in_array($ukuran, self::SIZES, true)) {
                $this->errors[] = "Baris {$line}: ukuran harus salah satu dari " . implode(', ', self::SIZES) . '.';
                continue;
            }

            $qtyRaw = $row['qty'] ?? $row['qty_baju'] ?? null;
            $qty = is_numeric($qtyRaw) ? (int) $qtyRaw : 0;
            if (!is_numeric($qtyRaw) || (float) $qty !== (float) $qtyRaw || $qty < 1 || $qty > 999) {
                $this->errors[] = "Baris {$line}: qty harus bilangan bulat 1-999.";
                continue;
            }

            $employee->update([
                'baju_dapat' => true,
                'baju_ukuran' => $ukuran,
                'baju_qty' => $qty,
            ]);
            $this->updated++;
        }
    }

    private function parseDapat(mixed $value): ?bool
    {
        $value = strtolower(trim((string) $value));

        if (in_array($value, ['ya', 'y', '1', 'true', 'dapat', 'yes'], true)) {
            return true;
        }

        if (in_array($value, ['tidak', 't', '0', 'false', 'belum', 'no'], true)) {
            return false;
        }

        return null;
    }
}
