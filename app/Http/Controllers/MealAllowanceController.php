<?php

namespace App\Http\Controllers;

use App\Actions\Services\CreateServiceTransactionAction;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MealAllowanceController extends Controller
{
    /**
     * Menampilkan menu jatah makan harian homestay per kamar yang dapat difilter per tanggal.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('meals.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat menu jatah makan.');
        }

        // 1. Ambil & validasi tanggal filter (default: hari ini di WIB)
        $rawDate = $request->input('date');
        if (! $rawDate || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            $rawDate = Carbon::today('Asia/Jakarta')->toDateString();
        }

        $targetDate = $rawDate;
        $dateCarbon = Carbon::parse($targetDate, 'Asia/Jakarta');
        $prevDate = $dateCarbon->copy()->subDay()->toDateString();
        $nextDate = $dateCarbon->copy()->addDay()->toDateString();
        $todayDate = Carbon::today('Asia/Jakarta')->toDateString();
        $isToday = ($targetDate === $todayDate);

        // 2. Filter tambahan (status & pencarian)
        $filterStatus = $request->input('status', 'all');
        $search = trim($request->input('search', ''));

        // 3. Ambil seluruh kamar homestay
        $rooms = Room::with('roomType')->orderBy('room_number')->get();

        // 4. Ambil reservasi yang aktif pada tanggal filter
        $allocations = ReservationRoom::with([
            'reservation' => function ($q) {
                $q->with('primaryGuest');
            },
            'room.roomType',
        ])
            ->whereHas('reservation', function ($q) {
                $q->whereIn('status', ['checked_in', 'confirmed', 'checked_out']);
            })
            ->whereDate('check_in_date', '<=', $targetDate)
            ->whereDate('check_out_date', '>=', $targetDate)
            ->get();

        // Mapping alokasi per kamar (prioritas: checked_in > confirmed > checked_out)
        $allocationsByRoom = [];
        foreach ($allocations as $alloc) {
            $rId = $alloc->room_id;
            if (! isset($allocationsByRoom[$rId])) {
                $allocationsByRoom[$rId] = $alloc;
            } else {
                $currentStatus = $allocationsByRoom[$rId]->reservation->status->value ?? '';
                $newStatus = $alloc->reservation->status->value ?? '';
                if ($newStatus === 'checked_in' || ($newStatus === 'confirmed' && $currentStatus === 'checked_out')) {
                    $allocationsByRoom[$rId] = $alloc;
                }
            }
        }

        // 5. Ambil kategori layanan F&B (Food & Beverage / Makanan & Minuman)
        $foodCategoryIds = ServiceCategory::where(function ($q) {
            $q->where('name', 'like', '%Food%')
                ->orWhere('name', 'like', '%Makanan%')
                ->orWhere('name', 'like', '%Beverage%')
                ->orWhere('name', 'like', '%Minuman%');
        })->pluck('id');

        // Ambil daftar layanan makanan aktif untuk form pemesanan langsung
        $foodServices = Service::with('category')
            ->whereIn('category_id', $foodCategoryIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Ambil transaksi pesanan layanan pada tanggal target
        $transactions = ServiceTransaction::with(['items.service.category', 'creator'])
            ->where('status', '!=', 'cancelled')
            ->whereDate('transaction_date', $targetDate)
            ->get();

        // 6. Komputasi Jatah Makan & Konsumsi Per Kamar
        $roomRows = [];
        $summary = [
            'total_rooms' => $rooms->count(),
            'occupied_rooms' => 0,
            'total_guests' => 0,
            'total_allowance' => 0,
            'total_consumed' => 0,
            'total_remaining' => 0,
            'total_excess' => 0,
        ];

        foreach ($rooms as $room) {
            /** @var ReservationRoom|null $allocation */
            $allocation = $allocationsByRoom[$room->id] ?? null;
            $hasGuest = ! is_null($allocation);

            // Hanya proses dan tampilkan kamar yang terisi (abaikan kamar kosong)
            if (! $hasGuest) {
                continue;
            }

            $summary['occupied_rooms']++;

            $guestCount = $allocation->guest_count ?? 1;
            $summary['total_guests'] += $guestCount;
            $allowancePerPerson = $allocation->meal_allowance_per_person_snapshot ?? ($room->roomType->meal_allowance ?? 0);
            $dailyAllowance = $allowancePerPerson * $guestCount;
            $summary['total_allowance'] += $dailyAllowance;

            // Kumpulkan item konsumsi makanan untuk kamar ini pada tanggal target
            $roomTransactions = $transactions->where('room_id', $room->id);
            $mealOrders = [];
            $consumedAmount = 0;

            foreach ($roomTransactions as $trx) {
                foreach ($trx->items as $item) {
                    $isFood = in_array($item->service->category_id ?? null, $foodCategoryIds->all())
                        || str_contains(strtolower($item->service->category->name ?? ''), 'food')
                        || str_contains(strtolower($item->service->category->name ?? ''), 'makan');

                    if ($isFood) {
                        $mealOrders[] = [
                            'transaction_id' => $trx->id,
                            'transaction_number' => $trx->transaction_number,
                            'transaction_date' => $trx->transaction_date,
                            'service_name' => $item->service_name_snapshot,
                            'unit_price' => $item->unit_price_snapshot,
                            'quantity' => $item->quantity,
                            'line_total' => $item->line_total,
                            'notes' => $item->notes,
                        ];
                        $consumedAmount += $item->line_total;
                    }
                }
            }

            $summary['total_consumed'] += $consumedAmount;

            $remainingAllowance = max(0, $dailyAllowance - $consumedAmount);
            $excessAmount = max(0, $consumedAmount - $dailyAllowance);

            $summary['total_remaining'] += $remainingAllowance;
            $summary['total_excess'] += $excessAmount;

            // Tentukan status jatah kamar
            if (! $hasGuest) {
                $statusKey = 'vacant';
                $statusLabel = 'Kosong';
            } elseif ($consumedAmount === 0) {
                $statusKey = 'unused';
                $statusLabel = 'Belum Digunakan';
            } elseif ($consumedAmount < $dailyAllowance) {
                $statusKey = 'partial';
                $statusLabel = 'Terpakai Sebagian';
            } elseif ($consumedAmount === $dailyAllowance) {
                $statusKey = 'exact';
                $statusLabel = 'Pagu Pas';
            } else {
                $statusKey = 'over_limit';
                $statusLabel = 'Over Limit';
            }

            $row = [
                'room' => $room,
                'allocation' => $allocation,
                'has_guest' => $hasGuest,
                'guest' => $allocation?->reservation?->primaryGuest,
                'reservation' => $allocation?->reservation,
                'room_type_name' => $allocation->room_type_name_snapshot ?? ($room->roomType->name ?? 'Standard Room'),
                'guest_count' => $guestCount,
                'allowance_per_person' => $allowancePerPerson,
                'daily_allowance' => $dailyAllowance,
                'consumed_amount' => $consumedAmount,
                'remaining_allowance' => $remainingAllowance,
                'excess_amount' => $excessAmount,
                'meal_orders' => $mealOrders,
                'orders_count' => count($mealOrders),
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
            ];

            // Filter pencarian
            $include = true;
            if ($search !== '') {
                $searchLower = strtolower($search);
                $roomMatch = str_contains(strtolower($room->room_number), $searchLower);
                $typeMatch = str_contains(strtolower($row['room_type_name']), $searchLower);
                $guestMatch = $hasGuest && str_contains(strtolower($row['guest']->name ?? ''), $searchLower);
                $resMatch = $hasGuest && str_contains(strtolower($row['reservation']->reservation_number ?? ''), $searchLower);

                if (! $roomMatch && ! $typeMatch && ! $guestMatch && ! $resMatch) {
                    $include = false;
                }
            }

            if ($include) {
                $roomRows[] = $row;
            }
        }

        return view('pages.meals.index', compact(
            'roomRows',
            'summary',
            'targetDate',
            'dateCarbon',
            'prevDate',
            'nextDate',
            'todayDate',
            'isToday',
            'filterStatus',
            'search',
            'foodServices'
        ));
    }

    /**
     * Mencatat pesanan makanan / konsumsi jatah makan tamu pada kamar tertentu.
     */
    public function storeOrder(Request $request, CreateServiceTransactionAction $action): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('meals.usage.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat konsumsi makan.');
        }

        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'reservation_id' => ['required', 'exists:reservations,id'],
            'transaction_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $transaction = $action->execute($validated, $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $dateOnly = Carbon::parse($validated['transaction_date'])->toDateString();

            return redirect()->route('meal-allowances.index', ['date' => $dateOnly])
                ->with('error', $e->validator->errors()->first());
        }

        $dateOnly = Carbon::parse($validated['transaction_date'])->toDateString();

        return redirect()->route('meal-allowances.index', ['date' => $dateOnly])
            ->with('success', "Pesanan makanan kamar berhasil dicatat via #{$transaction->transaction_number} (Total: Rp " . number_format($transaction->total_amount, 0, ',', '.') . ').');
    }
}
