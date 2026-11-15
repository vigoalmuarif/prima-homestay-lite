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

class FinancialReportExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected array $breakdown;
    protected string $startDate;
    protected string $endDate;
    protected array $summary;

    public function __construct(array $breakdown, string $startDate, string $endDate, array $summary)
    {
        $this->breakdown = $breakdown;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->summary = $summary;
    }

    public function title(): string
    {
        return 'Laporan Keuangan';
    }

    public function headings(): array
    {
        return [
            ['LAPORAN ARUS KAS & LABA RUGI OPERASIONAL HOMESTAY'],
            ['Periode: ' . Carbon::parse($this->startDate)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($this->endDate)->translatedFormat('d M Y')],
            ['Total Penerimaan: Rp ' . number_format($this->summary['total_inflow'], 0, ',', '.') . ' | Total Pengeluaran: Rp ' . number_format($this->summary['total_outflow'], 0, ',', '.') . ' | Surplus Bersih: Rp ' . number_format($this->summary['net_cash_flow'], 0, ',', '.')],
            [],
            [
                'No.',
                'Tanggal',
                'Kategori / Pos Transaksi',
                'Keterangan / Referensi',
                'Pemasukan / Inflow (Rp)',
                'Pengeluaran / Outflow (Rp)',
                'Saldo Kas Kumulatif (Rp)',
            ],
        ];
    }

    public function array(): array
    {
        $data = [];
        $no = 1;
        $runningBalance = 0;

        foreach ($this->breakdown as $item) {
            $inflow = $item['inflow'] ?? 0;
            $outflow = $item['outflow'] ?? 0;
            $runningBalance += ($inflow - $outflow);

            $data[] = [
                $no++,
                Carbon::parse($item['date'])->translatedFormat('d/m/Y'),
                $item['category'],
                $item['description'],
                $inflow,
                $outflow,
                $runningBalance,
            ];
        }

        // Summary row
        $data[] = [
            '',
            'TOTAL KESELURUHAN',
            '',
            '',
            $this->summary['total_inflow'],
            $this->summary['total_outflow'],
            $this->summary['net_cash_flow'],
        ];

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->breakdown) + 6;

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E293B']],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '475569']],
            ],
            3 => [
                'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '059669']],
            ],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '047857'], // Emerald
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            $lastRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '064E3B']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'ECFDF5'],
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                ],
            ],
        ];
    }
}
