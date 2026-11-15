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

class InvoiceReportExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected array $invoices;
    protected string $startDate;
    protected string $endDate;
    protected array $summary;

    public function __construct(array $invoices, string $startDate, string $endDate, array $summary)
    {
        $this->invoices = $invoices;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->summary = $summary;
    }

    public function title(): string
    {
        return 'Laporan Tagihan & Piutang';
    }

    public function headings(): array
    {
        return [
            ['LAPORAN TAGIHAN & PIUTANG HOMESTAY'],
            ['Periode: ' . Carbon::parse($this->startDate)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($this->endDate)->translatedFormat('d M Y')],
            ['Total Tertagih: Rp ' . number_format($this->summary['total_billed'], 0, ',', '.') . ' | Total Terbayar: Rp ' . number_format($this->summary['total_paid'], 0, ',', '.') . ' | Sisa Piutang: Rp ' . number_format($this->summary['total_outstanding'], 0, ',', '.')],
            [],
            [
                'No.',
                'Nomor Invoice',
                'Tanggal Faktur',
                'Nama Tamu',
                'No. Reservasi',
                'Status Pelunasan',
                'Subtotal (Rp)',
                'Diskon (Rp)',
                'Grand Total (Rp)',
                'Sudah Dibayar (Rp)',
                'Sisa Piutang (Rp)',
            ],
        ];
    }

    public function array(): array
    {
        $data = [];
        $no = 1;

        foreach ($this->invoices as $inv) {
            $data[] = [
                $no++,
                $inv['invoice_number'],
                Carbon::parse($inv['invoice_date'])->translatedFormat('d/m/Y'),
                $inv['guest_name'],
                $inv['reservation_number'],
                strtoupper(str_replace('_', ' ', $inv['status'])),
                $inv['subtotal'],
                $inv['discount_total'],
                $inv['grand_total'],
                $inv['paid_amount'],
                $inv['outstanding_balance'],
            ];
        }

        // Summary row
        $data[] = [
            '',
            'TOTAL KESELURUHAN',
            '',
            '',
            '',
            '',
            $this->summary['total_subtotal'],
            $this->summary['total_discount'],
            $this->summary['total_billed'],
            $this->summary['total_paid'],
            $this->summary['total_outstanding'],
        ];

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->invoices) + 6;

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E293B']],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '475569']],
            ],
            3 => [
                'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => 'D97706']],
            ],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'B45309'], // Amber
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            $lastRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '78350F']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFFBEB'],
                ],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                ],
            ],
        ];
    }
}
