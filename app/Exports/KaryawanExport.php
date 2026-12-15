<?php

namespace App\Exports;

use App\Models\Karyawans;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KaryawanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return Karyawans::with(['department', 'subDepartment', 'position', 'workSchedule'])
            ->when(!empty($this->filters['search']), function ($query) {
                $search = $this->filters['search'];
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(!empty($this->filters['department_id']), function ($query) {
                return $query->where('department_id', $this->filters['department_id']);
            })
            ->when(!empty($this->filters['sub_department_id']), function ($query) {
                return $query->where('sub_department_id', $this->filters['sub_department_id']);
            })
            ->when(!empty($this->filters['position_id']), function ($query) {
                return $query->where('position_id', $this->filters['position_id']);
            })
            ->when(!empty($this->filters['status']), function ($query) {
                return $query->where('status', $this->filters['status']);
            })
            ->when(!empty($this->filters['work_schedule_id']), function ($query) {
                return $query->where('work_schedule_id', $this->filters['work_schedule_id']);
            })
            ->when(($this->filters['baju'] ?? '') === 'ya', function ($query) {
                return $query->where('baju_dapat', true);
            })
            ->when(($this->filters['baju'] ?? '') === 'tidak', function ($query) {
                return $query->where('baju_dapat', false);
            })
            ->orderBy('employee_code', 'asc')
            ->get();
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'Kode Karyawan',
            'NIK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Status Perkawinan',
            'Tanggungan Anak',
            'Agama',
            'Bangsa',
            'Status Kependudukan',
            'Nama Ibu Kandung',
            'Kartu Keluarga',
            'Departemen',
            'Sub Departemen',
            'Posisi',
            'Lulusan Sekolah',
            'Tanggal Bergabung',
            'Status Kerja',
            'Status Serikat',
            'Jadwal Kerja',
            'Tanggal Resign/PHK',
            'Rekomendasi',
            'Bank',
            'Nomor Rekening',
            'NPWP',
            'BPJS Kesehatan',
            'BPJS Ketenagakerjaan',
            'Status',
            'Alamat',
            'Provinsi',
            'Kabupaten/Kota',
            'Kecamatan',
            'Desa/Kelurahan',
            'Kota',
            'Kode Pos',
            'No. HP',
            'Email',
            'Kontak Darurat (Nama)',
            'Kontak Darurat (No)',
            'Dapat Baju',
            'Ukuran Baju',
            'Qty Baju',
        ];
    }

    /**
     * @param mixed $karyawan
     * @return array
     */
    public function map($karyawan): array
    {
        return [
            $karyawan->employee_code,
            $karyawan->nik ?? '-',
            $karyawan->name,
            $karyawan->gender === 'L' ? 'Laki-laki' : 'Perempuan',
            $karyawan->birth_place ?? '-',
            $this->formatDate($karyawan->birth_date),
            $karyawan->marital_status ?? '-',
            $karyawan->tanggungan_anak ?? 0,
            $karyawan->agama ?? '-',
            $karyawan->bangsa ?? '-',
            $karyawan->status_kependudukan ?? '-',
            $karyawan->nama_ibu_kandung ?? '-',
            $karyawan->kartu_keluarga ?? '-',
            $karyawan->department ? $karyawan->department->name : '-',
            $karyawan->subDepartment ? $karyawan->subDepartment->name : '-',
            $karyawan->position ? $karyawan->position->name : '-',
            $karyawan->lulusan_sekolah ?? '-',
            $this->formatDate($karyawan->join_date),
            $karyawan->employment_status ?? '-',
            $karyawan->serikat ?? 'Non Serikat',
            $karyawan->workSchedule ? $karyawan->workSchedule->name : '-',
            $this->formatDate($karyawan->status === 'phk' ? $karyawan->tanggal_phk : $karyawan->tanggal_resign),
            $this->getTerminationRecommendationLabel($karyawan->termination_recommendation),
            $karyawan->bank ?? '-',
            $karyawan->nomor_rekening ?? '-',
            $karyawan->tax_npwp ?? '-',
            $karyawan->bpjs_kesehatan ?? '-',
            $karyawan->bpjs_ketenagakerjaan ?? '-',
            $this->getStatusLabel($karyawan->status),
            $karyawan->address ?? '-',
            $karyawan->province ?? '-',
            $karyawan->kabupaten ?? '-',
            $karyawan->kecamatan ?? '-',
            $karyawan->desa ?? '-',
            $karyawan->city ?? '-',
            $karyawan->postal_code ?? '-',
            $karyawan->phone ?? '-',
            $karyawan->email ?? '-',
            $karyawan->emergency_contact_name ?? '-',
            $karyawan->emergency_contact_phone ?? '-',
            $karyawan->baju_dapat ? 'Ya' : 'Tidak',
            $karyawan->baju_ukuran ?? '-',
            $karyawan->baju_qty ?? '-',
        ];
    }

    /**
     * @return array
     */
    public function columnWidths(): array
    {
        return [
            'A' => 15,  // Kode Karyawan
            'B' => 18,  // NIK
            'C' => 25,  // Nama
            'D' => 15,  // Jenis Kelamin
            'E' => 20,  // Tempat Lahir
            'F' => 15,  // Tanggal Lahir
            'G' => 18,  // Status Perkawinan
            'H' => 15,  // Tanggungan Anak
            'I' => 15,  // Agama
            'J' => 15,  // Bangsa
            'K' => 20,  // Status Kependudukan
            'L' => 25,  // Nama Ibu Kandung
            'M' => 18,  // Kartu Keluarga
            'N' => 20,  // Departemen
            'O' => 20,  // Sub Departemen
            'P' => 20,  // Posisi
            'Q' => 20,  // Lulusan Sekolah
            'R' => 18,  // Tanggal Bergabung
            'S' => 15,  // Status Kerja
            'T' => 18,  // Status Serikat
            'U' => 18,  // Jadwal Kerja
            'V' => 15,  // Tanggal Resign/PHK
            'W' => 24,  // Rekomendasi
            'X' => 20,  // Bank
            'Y' => 20,  // Nomor Rekening
            'Z' => 20,  // NPWP
            'AA' => 20, // BPJS Kesehatan
            'AB' => 20, // BPJS Ketenagakerjaan
            'AC' => 12, // Status
            'AD' => 35, // Alamat
            'AE' => 20, // Provinsi
            'AF' => 22, // Kabupaten/Kota
            'AG' => 18, // Kecamatan
            'AH' => 18, // Desa/Kelurahan
            'AI' => 15, // Kota
            'AJ' => 12, // Kode Pos
            'AK' => 15, // No HP
            'AL' => 25, // Email
            'AM' => 25, // Kontak Darurat Nama
            'AN' => 15, // Kontak Darurat No
            'AO' => 12, // Dapat Baju
            'AP' => 12, // Ukuran Baju
            'AQ' => 10, // Qty Baju
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as bold text
            1 => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E8F5E9']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * Format date - handle both string and Carbon object
     */
    private function formatDate($date)
    {
        if (!$date) {
            return '-';
        }
        
        // If already a string in Y-m-d format
        if (is_string($date)) {
            return $date;
        }
        
        // If Carbon object
        if (is_object($date) && method_exists($date, 'format')) {
            return $date->format('Y-m-d');
        }
        
        return '-';
    }

    /**
     * Get status label
     */
    private function getStatusLabel($status)
    {
        $labels = [
            'active' => 'Aktif',
            'inactive' => 'Tidak Aktif',
            'resign' => 'Resign',
            'mangkir' => 'Mangkir',
            'gagal_probation' => 'Gagal Probation',
            'pending' => 'Pending',
            'phk' => 'PHK',
        ];
        return $labels[$status] ?? $status;
    }

    /**
     * Get termination recommendation label
     */
    private function getTerminationRecommendationLabel($value)
    {
        $labels = [
            'can_rehire' => 'DIREKOMENDASIKAN',
            'considered' => 'DI PERTIMBANGKAN',
            'not_recommended' => 'TIDAK DIREKOMENDASIKAN',
            'blacklist' => 'BLACKLIST',
        ];

        return $labels[$value] ?? '-';
    }
}
