<?php

namespace App\Imports;

use App\Models\Karyawans;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BpjsImport implements ToCollection, WithHeadingRow
{
    public const FIELDS = [
        'bpjs_kesehatan' => ['heading' => 'bpjs_kesehatan', 'aliases' => [], 'label' => 'BPJS Kesehatan', 'max' => 20],
        'bpjs_ketenagakerjaan' => ['heading' => 'bpjs_ketenagakerjaan', 'aliases' => [], 'label' => 'BPJS Ketenagakerjaan', 'max' => 20],
        'bpjs_faskes' => ['heading' => 'faskes_1', 'aliases' => ['bpjs_faskes', 'faskes_tingkat_1'], 'label' => 'Faskes 1', 'max' => 100],
    ];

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

            $rowErrors = [];
            $data = [];

            foreach (self::FIELDS as $field => $meta) {
                $source = $this->resolveSource($row, $field, $meta['heading'], $meta['aliases']);

                // Kolom tidak ada di file = tidak mengubah data lama.
                if ($source === null) {
                    continue;
                }

                $value = trim((string) $row[$source]);
                $value = $value === '' ? null : $value;

                if ($value !== null && mb_strlen($value) > $meta['max']) {
                    $rowErrors[] = "Baris {$line}: {$meta['label']} maksimal {$meta['max']} karakter.";
                }

                $data[$field] = $value;
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $error) {
                    $this->errors[] = $error;
                }
                continue;
            }

            // Kolom kosong di Excel = tidak mengubah data lama.
            $data = array_filter($data, fn ($value) => $value !== null);

            if ($data === []) {
                continue;
            }

            $now = now();

            if (!empty($data['bpjs_kesehatan']) && blank($employee->bpjs_kesehatan)) {
                $data['bpjs_kesehatan_registered_at'] = $now;
            }
            if (!empty($data['bpjs_ketenagakerjaan']) && blank($employee->bpjs_ketenagakerjaan)) {
                $data['bpjs_ketenagakerjaan_registered_at'] = $now;
            }

            $data['bpjs_updated_at'] = $now;
            $data['bpjs_updated_by'] = Auth::id();

            $employee->update($data);
            $this->updated++;
        }
    }

    /**
     * Cari kolom sumber di baris Excel: heading utama lalu alias.
     * Null = kolom tidak ada sama sekali di file.
     */
    private function resolveSource(Collection $row, string $field, string $heading, array $aliases): ?string
    {
        foreach (array_merge([$heading], $aliases, [$field]) as $candidate) {
            if ($row->has($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
