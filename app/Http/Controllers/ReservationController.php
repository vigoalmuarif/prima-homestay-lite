<?php

namespace App\Http\Controllers;

use App\Actions\Reservations\AddReservationVehicleRentalAction;
use App\Actions\Reservations\CancelReservationAction;
use App\Actions\Reservations\CancelReservationVehicleRentalAction;
use App\Actions\Reservations\CheckInReservationAction;
use App\Actions\Reservations\CheckOutReservationAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Actions\Reservations\ExpireReservationAction;
use App\Actions\Reservations\RescheduleReservationAction;
use App\Enums\ReservationStatus;
use App\Http\Requests\Reservations\RescheduleReservationRequest;
use App\Http\Requests\Reservations\StoreReservationRequest;
use App\Http\Requests\Reservations\StoreVehicleRentalRequest;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\ReservationVehicleRental;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Menampilkan daftar reservasi homestay dengan filter status & tanggal.
     */
    public function index(Request $request, ExpireReservationAction $expireAction): View
    {
        // Otomatis tandai hangus reservasi pending/confirmed yang telah melewati check_out_date
        $expireAction->expireAllOverdue();

        $status = $request->input('status');
        $date = $request->input('date');
        $search = $request->input('search');
        $filterType = $request->input('filter_type', 'all');

        $query = Reservation::with(['primaryGuest', 'rooms.room.roomType', 'vehicleRental', 'vehicleRentals'])
            ->latest('id');

        if ($filterType === 'checkin_today') {
            $query->whereDate('check_in_date', today());
        } elseif ($filterType === 'checkout_today') {
            $query->whereDate('check_out_date', today());
        } elseif ($filterType === 'staying_today') {
            $query->where('status', 'checked_in');
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($date) {
            $query->where(function ($q) use ($date) {
                $q->whereDate('check_in_date', '<=', $date)
                  ->whereDate('check_out_date', '>=', $date);
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reservation_number', 'like', "%{$search}%")
                  ->orWhereHas('primaryGuest', function ($g) use ($search) {
                      $g->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $reservations = $query->paginate(15)->withQueryString();
        $statuses = ReservationStatus::cases();

        $todayCounts = [
            'all' => Reservation::count(),
            'checkin_today' => Reservation::whereDate('check_in_date', today())->count(),
            'checkout_today' => Reservation::whereDate('check_out_date', today())->count(),
            'staying_today' => Reservation::where('status', 'checked_in')->count(),
        ];

        return view('pages.reservations.index', compact('reservations', 'statuses', 'status', 'date', 'search', 'filterType', 'todayCounts'));
    }

    /**
     * Form pembuatan reservasi baru.
     */
    public function create(): View
    {
        $roomTypes = RoomType::where('is_active', true)->with('rooms')->get();
        $rooms = Room::with('roomType')->where('operational_status', '!=', 'maintenance')->get();
        $vehicleServices = \App\Models\Service::whereHas('category', function ($q) {
            $q->where('name', 'like', '%Kendaraan%')
              ->orWhere('name', 'like', '%Vehicle%');
        })->where('is_active', true)->get();

        return view('pages.reservations.create', compact('roomTypes', 'rooms', 'vehicleServices'));
    }

    /**
     * Menyimpan reservasi baru via Action.
     */
    public function store(StoreReservationRequest $request, CreateReservationAction $action): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        $reservation = $action->execute($data);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', "Reservasi {$reservation->reservation_number} berhasil dibuat.");
    }

    /**
     * Menampilkan detail reservasi.
     */
    public function show(Reservation $reservation, ExpireReservationAction $expireAction): View
    {
        // Auto-expire jika waktu sekarang sudah melewati check_out_date dan status masih pending/confirmed
        if (in_array($reservation->status, [ReservationStatus::PENDING, ReservationStatus::CONFIRMED])) {
            if (Carbon::now('Asia/Jakarta')->greaterThan($reservation->check_out_date)) {
                $reservation = $expireAction->execute($reservation);
            }
        }

        // Auto-reconcile / pastikan bill aktif selalu sinkron otomatis sebelum ditampilkan
        if ($reservation->activeInvoice && $reservation->activeInvoice->status !== \App\Enums\InvoiceStatus::VOID && $reservation->activeInvoice->status !== \App\Enums\InvoiceStatus::PAID) {
            app(\App\Actions\Billing\GenerateReservationInvoiceAction::class)->execute($reservation, auth()->id(), true);
            $reservation->unsetRelation('activeInvoice')->unsetRelation('invoice');
        }

        $reservation->load([
            'primaryGuest',
            'rooms.room.roomType',
            'vehicleRental',
            'vehicleRentals',
            'creator',
            'checkedInBy',
            'checkedOutBy',
            'rescheduleLogs.creator',
            'serviceTransactions.items.service',
            'serviceTransactions.creator',
            'invoice.payments',
            'activeInvoice.payments',
            'invoices',
        ]);

        $activeServices = Service::with('category')
            ->where('is_active', true)
            ->whereDoesntHave('category', function ($cat) {
                $cat->where('name', 'like', '%Sewa Kendaraan%');
            })
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $vehicleServices = Service::with('category')
            ->where('is_active', true)
            ->whereHas('category', function ($cat) {
                $cat->where('name', 'like', '%Sewa Kendaraan%');
            })
            ->orderBy('name')
            ->get();

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('pages.reservations.show', compact('reservation', 'activeServices', 'vehicleServices', 'paymentMethods'));
    }

    /**
     * Memproses Check-in.
     */
    public function checkIn(Request $request, Reservation $reservation, CheckInReservationAction $action): RedirectResponse
    {
        try {
            $action->execute($reservation, $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', $e->validator->errors()->first());
        }

        $surchargeMsg = '';
        $firstRoom = $reservation->rooms->first();
        if ($firstRoom && $firstRoom->early_checkin_surcharge > 0) {
            $surchargeMsg = ' (Termasuk Early Check-in Surcharge 50% karena check-in sebelum pukul 08:00 WIB)';
        }

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', "Tamu berhasil di-check-in{$surchargeMsg}.");
    }

    /**
     * Memproses Check-out.
     */
    public function checkOut(Request $request, Reservation $reservation, CheckOutReservationAction $action): RedirectResponse
    {
        try {
            $action->execute($reservation, $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', $e->validator->errors()->first());
        }

        $lateMsg = '';
        if (Carbon::now('Asia/Jakarta')->greaterThan($reservation->check_out_date)) {
            $lateMsg = ' Waktu selesai aktual dicatat sesuai jam saat ini.';
        }

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', "Reservasi berhasil diselesaikan (Check-out).{$lateMsg} Status kamar beralih ke perlu dibersihkan.");
    }

    /**
     * Memproses Pembatalan Reservasi.
     */
    public function cancel(Request $request, Reservation $reservation, CancelReservationAction $action): RedirectResponse
    {
        $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        $action->execute($reservation, $request->input('cancellation_reason'), $request->user()?->id);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('info', "Reservasi {$reservation->reservation_number} telah dibatalkan.");
    }

    /**
     * Memproses Penjadwalan Ulang (Reschedule) Reservasi.
     */
    public function reschedule(RescheduleReservationRequest $request, Reservation $reservation, RescheduleReservationAction $action): RedirectResponse
    {
        try {
            $action->execute($reservation, $request->validated(), $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', $e->validator->errors()->first());
        }

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', "Jadwal reservasi {$reservation->reservation_number} berhasil diperbarui (Reschedule).");
    }

    /**
     * Mengambil daftar kamar yang tersedia untuk modal reschedule reservasi.
     */
    public function getRescheduleAvailableRooms(Request $request, Reservation $reservation): JsonResponse
    {
        $checkIn = $request->query('check_in_date');
        $checkOut = $request->query('check_out_date');

        if (! $checkIn || ! $checkOut) {
            return response()->json(['success' => false, 'rooms' => []]);
        }

        $availableRooms = $this->availabilityService->getAvailableRooms($checkIn, $checkOut, null, $reservation->id);

        return response()->json([
            'success' => true,
            'rooms' => $availableRooms->map(fn ($r) => [
                'id' => $r->id,
                'room_number' => $r->room_number,
                'room_type_id' => $r->room_type_id,
                'room_type_name' => $r->roomType->name,
                'price' => $r->roomType->base_price,
                'formatted_price' => 'Rp ' . number_format($r->roomType->base_price, 0, ',', '.'),
                'max_occupants' => $r->roomType->max_occupants,
            ]),
        ]);
    }

    /**
     * Endpoint AJAX untuk cek ketersediaan kamar secara interaktif dari form.
     */
    public function checkAvailability(Request $request): JsonResponse
    {
        $checkIn = $request->input('check_in_date');
        $checkOut = $request->input('check_out_date');
        $roomTypeId = $request->input('room_type_id');
        $roomId = $request->input('room_id');

        if (! $checkIn || ! $checkOut) {
            return response()->json([
                'available_rooms' => [],
                'is_available' => true,
            ]);
        }

        $isRoomAvailable = true;
        if ($roomId) {
            $isRoomAvailable = $this->availabilityService->isRoomAvailable(
                (int) $roomId,
                (string) $checkIn,
                (string) $checkOut
            );
        }

        $availableRooms = $this->availabilityService->getAvailableRooms(
            (string) $checkIn,
            (string) $checkOut,
            $roomTypeId ? (int) $roomTypeId : null
        );

        return response()->json([
            'room_id' => $roomId ? (int) $roomId : null,
            'is_available' => $isRoomAvailable,
            'available_rooms' => $availableRooms->map(fn ($r) => [
                'id' => $r->id,
                'room_number' => $r->room_number,
                'room_type_name' => $r->roomType->name,
                'base_price' => $r->roomType->base_price,
                'max_occupants' => $r->roomType->max_occupants,
            ]),
        ]);
    }

    /**
     * Menambahkan pesanan sewa kendaraan ke reservasi yang sedang berjalan.
     */
    public function addVehicleRental(
        StoreVehicleRentalRequest $request,
        Reservation $reservation,
        AddReservationVehicleRentalAction $action
    ): RedirectResponse {
        if (auth()->check()
            && ! auth()->user()->can('reservations.update')
            && ! auth()->user()->can('reservations.create')
            && ! auth()->user()->can('services.usage.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambahkan sewa kendaraan.');
        }

        try {
            $rental = $action->execute($reservation, $request->validated(), $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', $e->validator->errors()->first());
        }

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', "Sewa kendaraan '{$rental->vehicle_name_snapshot}' ({$rental->rental_days} hari) berhasil ditambahkan (Total: Rp " . number_format($rental->agreed_price, 0, ',', '.') . ').');
    }

    /**
     * Membatalkan pesanan sewa kendaraan pada reservasi.
     */
    public function cancelVehicleRental(
        Request $request,
        Reservation $reservation,
        ReservationVehicleRental $vehicleRental,
        CancelReservationVehicleRentalAction $action
    ): RedirectResponse {
        if (auth()->check()
            && ! auth()->user()->can('reservations.update')
            && ! auth()->user()->can('reservations.cancel')
            && ! auth()->user()->can('services.usage.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan sewa kendaraan.');
        }

        $reason = $request->input('cancellation_reason', 'Dibatalkan oleh staf via detail reservasi');

        try {
            $action->execute($vehicleRental, $reason, $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', $e->validator->errors()->first());
        }

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', "Pesanan sewa kendaraan '{$vehicleRental->vehicle_name_snapshot}' berhasil dibatalkan dan stok telah dikembalikan.");
    }
}

