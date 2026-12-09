<?php

namespace App\Exports;

use App\Models\Karyawans;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProbationExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    public const DECISION_LABEL = [
        'confirmed'     => 'Diangkat Tetap',
        'auto_promoted' => 'Auto-promosi',
        'failed'        => 'Gagal Probation',
    ];

    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        return Karyawans::query()
            ->probation(
                $this->filters['window'] ?? 'due',
                $this->filters['search'] ?? null,
                $this->filters['department_id'] ?? null
            )
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode',
            'NIK',
            'Nama',
            'Departemen',
            'Jabatan',
            'Tanggal Masuk',
            'Akhir Probation',
            'Sisa Hari',
            'Status Sisa',
            'Keputusan',
            'Tanggal Keputusan',
            'Diputuskan Oleh',
            'Catatan',
            'Status Kerja',
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        $end       = $row->join_date ? \Carbon\Carbon::parse($row->join_date)->addMonths(3) : null;
        $remaining = $end ? (int) today()->diffInDays($end, false) : null;

        return [
            $no,
            $row->employee_code,
            $row->nik ?? '-',
            $row->name,
            $row->department->name ?? '-',
            $row->position->name ?? '-',
            $this->formatDate($row->join_date),
            $end ? $end->format('d/m/Y') : '-',
            $remaining ?? '-',
            $remaining === null ? '-' : ($remaining < 0 ? 'Terlambat ' . abs($remaining) . ' hari' : $remaining . ' hari'),
            self::DECISION_LABEL[$row->probation_decision] ?? '-',
            $this->formatDate($row->probation_decided_at),
            $row->probationDecider->name ?? '-',
            $row->probation_note ?? '-',
            $row->employment_status ?? '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ],
        ];
    }

    private function formatDate($date): string
    {
        if (!$date) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse($date)->format('d/m/Y');
        } catch (\Exception $e) {
            return '-';
        }
    }
}
