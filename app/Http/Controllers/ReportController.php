<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportExport;
use App\Exports\InvoiceReportExport;
use App\Exports\OccupancyReportExport;
use App\Exports\OperationsReportExport;
use App\Models\Invoice;
use App\Models\OperationalTransaction;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceTransaction;
use App\Models\ServiceTransactionItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Parsing dan sanitasi filter tanggal laporan (default: awal bulan ini s/d hari ini).
     */
    protected function parseDates(Request $request): array
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if (! $startDate || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = Carbon::today('Asia/Jakarta')->startOfMonth()->toDateString();
        }

        if (! $endDate || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = Carbon::today('Asia/Jakarta')->toDateString();
        }

        if ($startDate > $endDate) {
            $temp = $startDate;
            $startDate = $endDate;
            $endDate = $temp;
        }

        return [$startDate, $endDate];
    }

    /**
     * 1. Laporan Okupansi & Reservasi (FR-RPT-01)
     */
    public function occupancy(Request $request): View|BinaryFileResponse
    {
        if (auth()->check() && ! auth()->user()->can('reports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat laporan.');
        }

        [$startDate, $endDate] = $this->parseDates($request);

        $startCarbon = Carbon::parse($startDate)->startOfDay();
        $endCarbon = Carbon::parse($endDate)->endOfDay();
        $daysCount = max(1, $startCarbon->diffInDays($endCarbon) + 1);

        $rooms = Room::with('roomType')->orderBy('room_number')->get();

        // Ambil semua alokasi kamar reservasi yang aktif (tidak dibatalkan) pada rentang tanggal ini
        $reservations = ReservationRoom::whereHas('reservation', function ($q) {
            $q->where('status', '!=', 'cancelled');
        })
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereDate('check_in_date', '<=', $endDate)
                    ->whereDate('check_out_date', '>=', $startDate);
            })
            ->with(['reservation.primaryGuest', 'room.roomType'])
            ->get();

        $rows = [];
        $totalSoldNights = 0;
        $totalAvailableNights = 0;
        $totalRevenue = 0;
        $totalGuests = 0;

        foreach ($rooms as $room) {
            $roomReservations = $reservations->where('room_id', $room->id);
            $soldNights = 0;
            $roomRevenue = 0;
            $roomGuests = 0;

            foreach ($roomReservations as $alloc) {
                $checkIn = Carbon::parse($alloc->check_in_date)->startOfDay();
                $checkOut = Carbon::parse($alloc->check_out_date)->startOfDay();

                // Hitung malam yang beririsan dengan periode laporan
                $stayStart = $checkIn->max($startCarbon);
                $stayEnd = $checkOut->min($endCarbon);

                $overlapNights = max(0, $stayStart->diffInDays($stayEnd));
                if ($overlapNights === 0 && $stayStart->isSameDay($stayEnd) && $stayStart->betweenIncluded($startCarbon, $endCarbon)) {
                    // Day use / 1 day
                    $overlapNights = 1;
                }

                $soldNights += $overlapNights;
                $roomRevenue += ($alloc->room_price_snapshot * $overlapNights);
                $roomGuests += $alloc->guest_count;
            }

            $availableNights = $daysCount;
            $rate = $availableNights > 0 ? round(($soldNights / $availableNights) * 100, 1) : 0;

            $rows[] = [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'room_type_name' => $room->roomType->name ?? '-',
                'operational_status' => $room->operational_status,
                'sold_nights' => $soldNights,
                'available_nights' => $availableNights,
                'occupancy_rate' => $rate,
                'reservations_count' => $roomReservations->count(),
                'guests_count' => $roomGuests,
                'total_revenue' => $roomRevenue,
            ];

            $totalSoldNights += $soldNights;
            $totalAvailableNights += $availableNights;
            $totalRevenue += $roomRevenue;
            $totalGuests += $roomGuests;
        }

        $overallOccupancyRate = $totalAvailableNights > 0 ? round(($totalSoldNights / $totalAvailableNights) * 100, 1) : 0;

        $summary = [
            'total_rooms' => $rooms->count(),
            'period_days' => $daysCount,
            'total_sold_room_nights' => $totalSoldNights,
            'total_available_room_nights' => $totalAvailableNights,
            'average_occupancy_rate' => $overallOccupancyRate,
            'total_reservations' => $reservations->pluck('reservation_id')->unique()->count(),
            'total_guests' => $totalGuests,
            'total_room_revenue' => $totalRevenue,
        ];

        // Export Excel
        if ($request->input('export') === 'excel') {
            $fileName = 'Laporan-Okupansi-' . $startDate . '-sd-' . $endDate . '.xlsx';
            return Excel::download(new OccupancyReportExport($rows, $startDate, $endDate, $summary), $fileName);
        }

        return view('pages.reports.occupancy', compact('rows', 'summary', 'startDate', 'endDate'));
    }

    /**
     * 2. Laporan Arus Kas & Keuangan Homestay (FR-RPT-03)
     */
    public function financial(Request $request): View|BinaryFileResponse
    {
        if (auth()->check() && ! auth()->user()->hasRole('Admin') && ! auth()->user()->can('reports.financial')) {
            abort(403, 'Laporan arus kas dan keuangan hanya dapat diakses oleh Administrator/Owner.');
        }

        [$startDate, $endDate] = $this->parseDates($request);

        // A. Pemasukan dari Pembayaran Tamu (Payments) yang completed
        $payments = Payment::where('status', 'completed')
            ->whereDate('paid_at', '>=', $startDate)
            ->whereDate('paid_at', '<=', $endDate)
            ->with(['paymentMethod', 'invoice.reservation.primaryGuest'])
            ->orderBy('paid_at')
            ->get();

        // B. Transaksi Kas Operasional (Pemasukan & Pengeluaran) yang completed
        $opsTransactions = OperationalTransaction::where('status', 'completed')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate)
            ->with('category')
            ->orderBy('transaction_date')
            ->get();

        $breakdown = [];

        // Gabungkan Pembayaran Tamu sebagai Inflow
        foreach ($payments as $pay) {
            $guestName = $pay->invoice->reservation->primaryGuest->name ?? 'Tamu';
            $breakdown[] = [
                'date' => Carbon::parse($pay->paid_at)->toDateString(),
                'category' => 'Pembayaran Tamu (' . ($pay->paymentMethod->name ?? 'Kasir') . ')',
                'description' => "Invoice #{$pay->invoice->invoice_number} a.n {$guestName}",
                'inflow' => $pay->amount,
                'outflow' => 0,
            ];
        }

        // Gabungkan Kas Operasional
        foreach ($opsTransactions as $ops) {
            $breakdown[] = [
                'date' => Carbon::parse($ops->transaction_date)->toDateString(),
                'category' => $ops->category->name ?? 'Kas Operasional',
                'description' => $ops->description . " ({$ops->transaction_number})",
                'inflow' => $ops->transaction_type === 'income' ? $ops->amount : 0,
                'outflow' => $ops->transaction_type === 'expense' ? $ops->amount : 0,
            ];
        }

        // Urutkan berdasarkan tanggal transaksi
        usort($breakdown, function ($a, $b) {
            return strcmp($a['date'], $b['date']);
        });

        $totalGuestPayments = $payments->sum('amount');
        $totalOpsIncome = $opsTransactions->where('transaction_type', 'income')->sum('amount');
        $totalOpsExpense = $opsTransactions->where('transaction_type', 'expense')->sum('amount');

        $totalInflow = $totalGuestPayments + $totalOpsIncome;
        $totalOutflow = $totalOpsExpense;
        $netCashFlow = $totalInflow - $totalOutflow;

        $summary = [
            'total_guest_payments' => $totalGuestPayments,
            'total_ops_income' => $totalOpsIncome,
            'total_ops_expense' => $totalOpsExpense,
            'total_inflow' => $totalInflow,
            'total_outflow' => $totalOutflow,
            'net_cash_flow' => $netCashFlow,
        ];

        // Export Excel
        if ($request->input('export') === 'excel') {
            $fileName = 'Laporan-Keuangan-' . $startDate . '-sd-' . $endDate . '.xlsx';
            return Excel::download(new FinancialReportExport($breakdown, $startDate, $endDate, $summary), $fileName);
        }

        return view('pages.reports.financial', compact('breakdown', 'summary', 'startDate', 'endDate'));
    }

    /**
     * 3. Laporan Tagihan & Piutang (FR-RPT-02)
     */
    public function invoices(Request $request): View|BinaryFileResponse
    {
        if (auth()->check() && ! auth()->user()->can('reports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat laporan.');
        }

        [$startDate, $endDate] = $this->parseDates($request);
        $statusFilter = $request->input('status');

        $query = Invoice::where('status', '!=', 'void')
            ->whereDate('invoice_date', '>=', $startDate)
            ->whereDate('invoice_date', '<=', $endDate)
            ->with(['reservation.primaryGuest'])
            ->orderBy('invoice_date', 'desc');

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $invoicesData = $query->get();

        $rows = [];
        $totalSubtotal = 0;
        $totalDiscount = 0;
        $totalBilled = 0;
        $totalPaid = 0;
        $totalOutstanding = 0;

        foreach ($invoicesData as $inv) {
            $rows[] = [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'invoice_date' => $inv->invoice_date,
                'guest_name' => $inv->reservation->primaryGuest->name ?? 'Tamu',
                'reservation_number' => $inv->reservation->reservation_number ?? '-',
                'status' => $inv->status->value ?? (string) $inv->status,
                'subtotal' => $inv->subtotal,
                'discount_total' => $inv->discount_total,
                'grand_total' => $inv->grand_total,
                'paid_amount' => $inv->paid_amount,
                'outstanding_balance' => $inv->outstanding_balance,
            ];

            $totalSubtotal += $inv->subtotal;
            $totalDiscount += $inv->discount_total;
            $totalBilled += $inv->grand_total;
            $totalPaid += $inv->paid_amount;
            $totalOutstanding += $inv->outstanding_balance;
        }

        $summary = [
            'total_invoices' => count($rows),
            'total_subtotal' => $totalSubtotal,
            'total_discount' => $totalDiscount,
            'total_billed' => $totalBilled,
            'total_paid' => $totalPaid,
            'total_outstanding' => $totalOutstanding,
        ];

        // Export Excel
        if ($request->input('export') === 'excel') {
            $fileName = 'Laporan-Tagihan-' . $startDate . '-sd-' . $endDate . '.xlsx';
            return Excel::download(new InvoiceReportExport($rows, $startDate, $endDate, $summary), $fileName);
        }

        return view('pages.reports.invoices', compact('rows', 'summary', 'startDate', 'endDate', 'statusFilter'));
    }

    /**
     * 4. Laporan Konsumsi Jatah Makan & Penjualan Layanan (FR-RPT-04)
     */
    public function operations(Request $request): View|BinaryFileResponse
    {
        if (auth()->check() && ! auth()->user()->can('reports.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat laporan.');
        }

        [$startDate, $endDate] = $this->parseDates($request);

        // Agregasi penjualan layanan dan makanan/minuman
        $serviceItems = ServiceTransactionItem::whereHas('serviceTransaction', function ($q) use ($startDate, $endDate) {
            $q->where('status', 'completed')
                ->whereDate('transaction_date', '>=', $startDate)
                ->whereDate('transaction_date', '<=', $endDate);
        })
            ->with(['service.category'])
            ->get();

        $groupedServices = [];
        $totalItemsSold = 0;
        $totalRevenue = 0;

        foreach ($serviceItems as $item) {
            $serviceId = $item->service_id;
            if (! isset($groupedServices[$serviceId])) {
                $groupedServices[$serviceId] = [
                    'service_id' => $serviceId,
                    'name' => $item->service_name_snapshot,
                    'category_name' => $item->service->category->name ?? 'Layanan',
                    'unit_price' => $item->unit_price_snapshot,
                    'quantity_sold' => 0,
                    'total_revenue' => 0,
                    'transactions_count' => 0,
                ];
            }

            $groupedServices[$serviceId]['quantity_sold'] += $item->quantity;
            $groupedServices[$serviceId]['total_revenue'] += $item->line_total;
            $groupedServices[$serviceId]['transactions_count']++;

            $totalItemsSold += $item->quantity;
            $totalRevenue += $item->line_total;
        }

        // Urutkan item terlaris (quantity terbanyak)
        uasort($groupedServices, function ($a, $b) {
            return $b['quantity_sold'] <=> $a['quantity_sold'];
        });

        // Hitung total tamu yang berhak jatah makan pada periode ini
        $totalMealsServed = ReservationRoom::whereHas('reservation', function ($q) {
            $q->where('status', '!=', 'cancelled');
        })
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereDate('check_in_date', '<=', $endDate)
                    ->whereDate('check_out_date', '>=', $startDate);
            })
            ->where('meal_allowance_per_person_snapshot', '>', 0)
            ->sum('guest_count');

        $summary = [
            'total_items_sold' => $totalItemsSold,
            'total_revenue' => $totalRevenue,
            'total_transactions' => count($serviceItems),
            'total_meals_served' => $totalMealsServed,
        ];

        $servicesList = array_values($groupedServices);

        // Export Excel
        if ($request->input('export') === 'excel') {
            $fileName = 'Laporan-Layanan-Makan-' . $startDate . '-sd-' . $endDate . '.xlsx';
            return Excel::download(new OperationsReportExport($servicesList, $startDate, $endDate, $summary), $fileName);
        }

        return view('pages.reports.operations', compact('servicesList', 'summary', 'startDate', 'endDate'));
    }
}
