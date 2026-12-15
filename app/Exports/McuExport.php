<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class McuExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithColumnFormatting, WithEvents
{
    public const STATUS_LABEL = [
        'fit' => 'Fit',
        'fit_with_note' => 'Fit dengan Catatan',
        'unfit' => 'Tidak Fit',
    ];

    private const TANGGAL_COLUMNS = ['F', 'I', 'L', 'O', 'R'];

    public function __construct(private Collection $rows)
    {
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        $headings = ['Kode Karyawan', 'Nama', 'Departemen', 'Sub Departemen', 'Posisi'];

        for ($i = 1; $i <= 5; $i++) {
            $headings[] = "MCU {$i} Tanggal";
            $headings[] = "MCU {$i} Status";
            $headings[] = "MCU {$i} Klinik";
        }

        return $headings;
    }

    public function map($employee): array
    {
        $mcuRows = array_values(array_filter(
            is_array($employee->mcu) ? $employee->mcu : [],
            fn ($row) => is_array($row) && array_filter($row, fn ($value) => $value !== null && $value !== '')
        ));

        $data = [
            $employee->employee_code,
            $employee->name,
            $employee->department->name ?? '',
            $employee->subDepartment->name ?? '',
            $employee->position->name ?? '',
        ];

        for ($i = 0; $i < 5; $i++) {
            $row = $mcuRows[$i] ?? [];
            $status = $row['status'] ?? '';
            $tanggal = (string) ($row['tanggal'] ?? '');

            $data[] = $tanggal !== '' ? Carbon::parse($tanggal) : '';
            $data[] = self::STATUS_LABEL[$status] ?? '';
            $data[] = $row['klinik'] ?? '';
        }

        return $data;
    }

    public function columnFormats(): array
    {
        return array_fill_keys(self::TANGGAL_COLUMNS, 'dd/mm/yyyy');
    }

    /**
     * Validasi tanggal + picker di Excel Web/WPS.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                foreach (self::TANGGAL_COLUMNS as $column) {
                    $validation = new DataValidation();
                    $validation->setType(DataValidation::TYPE_DATE);
                    $validation->setOperator(DataValidation::OPERATOR_BETWEEN);
                    $validation->setFormula1('DATE(1950,1,1)');
                    $validation->setFormula2('DATE(2100,12,31)');
                    $validation->setAllowBlank(true);
                    $validation->setShowErrorMessage(true);
                    $validation->setErrorTitle('Tanggal tidak valid');
                    $validation->setError('Masukkan tanggal yang valid (dd/mm/yyyy).');

                    $sheet->setDataValidation("{$column}2:{$column}1000", $validation);
                }
            },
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
        $widths = [
            'A' => 18,
            'B' => 28,
            'C' => 22,
            'D' => 22,
            'E' => 22,
        ];

        for ($i = 0; $i < 5; $i++) {
            $widths[chr(70 + $i * 3)] = 14; // tanggal
            $widths[chr(71 + $i * 3)] = 20; // status
            $widths[chr(72 + $i * 3)] = 20; // klinik
        }

        return $widths;
    }
}
