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

class OperationsReportExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected array $services;
    protected string $startDate;
    protected string $endDate;
    protected array $summary;

    public function __construct(array $services, string $startDate, string $endDate, array $summary)
    {
        $this->services = $services;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->summary = $summary;
    }

    public function title(): string
    {
        return 'Konsumsi Layanan & Jatah Makan';
    }

    public function headings(): array
    {
        return [
            ['LAPORAN KONSUMSI JATAH MAKAN & LAYANAN TAMU'],
            ['Periode: ' . Carbon::parse($this->startDate)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($this->endDate)->translatedFormat('d M Y')],
            ['Total Item Layanan Terjual: ' . $this->summary['total_items_sold'] . ' Unit | Omset Layanan/F&B: Rp ' . number_format($this->summary['total_revenue'], 0, ',', '.') . ' | Total Porsi Jatah Makan Terlayani: ' . $this->summary['total_meals_served'] . ' Porsi'],
            [],
            [
                'No.',
                'Nama Produk / Layanan',
                'Kategori',
                'Harga Satuan Rata-rata (Rp)',
                'Jumlah Terjual (Qty)',
                'Total Omset / Nilai Transaksi (Rp)',
                'Jumlah Transaksi Terkait',
            ],
        ];
    }

    public function array(): array
    {
        $data = [];
        $no = 1;

        foreach ($this->services as $s) {
            $data[] = [
                $no++,
                $s['name'],
                $s['category_name'],
                $s['unit_price'],
                $s['quantity_sold'],
                $s['total_revenue'],
                $s['transactions_count'],
            ];
        }

        // Summary row
        $data[] = [
            '',
            'TOTAL KESELURUHAN',
            '',
            '',
            $this->summary['total_items_sold'],
            $this->summary['total_revenue'],
            $this->summary['total_transactions'],
        ];

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->services) + 6;

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E293B']],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '475569']],
            ],
            3 => [
                'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '2563EB']],
            ],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1D4ED8'], // Blue
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            $lastRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '1E3A8A']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'EFF6FF'],
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                ],
            ],
        ];
    }
}
