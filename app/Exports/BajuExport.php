<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BajuExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    public function __construct(private Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Kode Karyawan',
            'Nama',
            'Departemen',
            'Sub Departemen',
            'Posisi',
            'Dapat Baju',
            'Ukuran',
            'Qty',
        ];
    }

    public function map($employee): array
    {
        return [
            $employee->employee_code,
            $employee->name,
            $employee->department->name ?? '',
            $employee->subDepartment->name ?? '',
            $employee->position->name ?? '',
            $employee->baju_dapat ? 'Ya' : 'Tidak',
            $employee->baju_dapat ? $employee->baju_ukuran : '',
            $employee->baju_dapat ? $employee->baju_qty : '',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,
            'B' => 28,
            'C' => 22,
            'D' => 22,
            'E' => 22,
            'F' => 12,
            'G' => 10,
            'H' => 8,
        ];
    }
}
