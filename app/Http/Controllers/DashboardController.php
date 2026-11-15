<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\OperationalTransaction;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard operasional homestay.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('dashboard.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat dashboard operasional.');
        }

        $today = now()->toDateString();
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        // 1. Kamar & Okupansi
        $activeReservationRooms = ReservationRoom::with(['reservation.primaryGuest', 'room.roomType'])
            ->whereHas('reservation', function ($query) {
                $query->where('status', 'checked_in');
            })
            ->where('check_in_date', '<=', now())
            ->where('check_out_date', '>=', now())
            ->get()
            ->keyBy('room_id');

        $rooms = Room::with('roomType')->orderBy('floor')->orderBy('room_number')->get();
        $totalRooms = $rooms->count();
        $occupiedCount = $activeReservationRooms->count();
        $dirtyCount = $rooms->where('operational_status', 'dirty')->count();
        $maintenanceCount = $rooms->where('operational_status', 'maintenance')->count();
        $cleanCount = $rooms->where('operational_status', 'clean')
            ->filter(fn ($room) => ! $activeReservationRooms->has($room->id))
            ->count();

        $occupancyRate = $totalRooms > 0 ? round(($occupiedCount / $totalRooms) * 100, 1) : 0;

        // 2. Arus Tamu Hari Ini (Arrivals & Departures)
        $arrivalsToday = Reservation::with(['primaryGuest', 'rooms.room.roomType'])
            ->whereDate('check_in_date', $today)
            ->whereIn('status', ['confirmed', 'pending', 'checked_in'])
            ->orderBy('check_in_date')
            ->get();

        $departuresToday = Reservation::with(['primaryGuest', 'rooms.room.roomType', 'invoices'])
            ->whereDate('check_out_date', $today)
            ->whereIn('status', ['checked_in', 'checked_out'])
            ->orderBy('check_out_date')
            ->get();

        // 3. Ringkasan Finansial Bulan Ini & Piutang Aktif
        $monthlyRevenue = (int) Payment::where('status', 'completed')
            ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyExpenses = (int) OperationalTransaction::where('status', 'completed')
            ->where('transaction_type', 'expense')
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('amount');

        $monthlyOpsIncome = (int) OperationalTransaction::where('status', 'completed')
            ->where('transaction_type', 'income')
            ->whereBetween('transaction_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->sum('amount');

        $totalOutstanding = (int) Invoice::whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->sum('outstanding_balance');

        // 4. Aktivitas Terkini
        $recentReservations = Reservation::with(['primaryGuest', 'rooms.room.roomType'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $recentOpsTransactions = OperationalTransaction::with(['category', 'creator'])
            ->where('status', 'completed')
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('pages.dashboard.index', compact(
            'rooms',
            'activeReservationRooms',
            'totalRooms',
            'occupiedCount',
            'cleanCount',
            'dirtyCount',
            'maintenanceCount',
            'occupancyRate',
            'arrivalsToday',
            'departuresToday',
            'monthlyRevenue',
            'monthlyExpenses',
            'monthlyOpsIncome',
            'totalOutstanding',
            'recentReservations',
            'recentOpsTransactions'
        ));
    }
}
