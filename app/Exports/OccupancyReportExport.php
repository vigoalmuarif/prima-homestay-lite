<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OccupancyReportExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected array $rows;
    protected string $startDate;
    protected string $endDate;
    protected array $summary;

    public function __construct(array $rows, string $startDate, string $endDate, array $summary)
    {
        $this->rows = $rows;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->summary = $summary;
    }

    public function title(): string
    {
        return 'Laporan Okupansi';
    }

    public function headings(): array
    {
        return [
            ['LAPORAN TINGKAT OKUPANSI & RESERVASI HOMESTAY'],
            ['Periode: ' . Carbon::parse($this->startDate)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($this->endDate)->translatedFormat('d M Y')],
            ['Total Kamar: ' . $this->summary['total_rooms'] . ' Unit | Total Malam Tersedia: ' . $this->summary['total_available_room_nights'] . ' Malam | Total Malam Terjual: ' . $this->summary['total_sold_room_nights'] . ' Malam | Rata-rata Okupansi: ' . $this->summary['average_occupancy_rate'] . '%'],
            [],
            [
                'No.',
                'Nomor Kamar',
                'Tipe Kamar',
                'Status Fisik',
                'Malam Terjual (Nights)',
                'Malam Tersedia',
                'Tingkat Okupansi (%)',
                'Total Reservasi',
                'Total Tamu Menginap',
                'Estimasi Pendapatan Sewa (Rp)',
            ],
        ];
    }

    public function array(): array
    {
        $data = [];
        $no = 1;

        foreach ($this->rows as $row) {
            $data[] = [
                $no++,
                'Kamar ' . $row['room_number'],
                $row['room_type_name'],
                strtoupper($row['operational_status']),
                $row['sold_nights'],
                $row['available_nights'],
                $row['occupancy_rate'] . '%',
                $row['reservations_count'],
                $row['guests_count'],
                $row['total_revenue'],
            ];
        }

        // Baris Total
        $data[] = [
            '',
            'TOTAL KESELURUHAN',
            '',
            '',
            $this->summary['total_sold_room_nights'],
            $this->summary['total_available_room_nights'],
            $this->summary['average_occupancy_rate'] . '%',
            $this->summary['total_reservations'],
            $this->summary['total_guests'],
            $this->summary['total_room_revenue'],
        ];

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->rows) + 6;

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E293B']],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '475569']],
            ],
            3 => [
                'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '0284C7']],
            ],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4338CA'], // Brand Indigo
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            $lastRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '1E1B4B']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'EEF2FF'],
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                ],
            ],
        ];
    }
}
