<?php

namespace App\Actions\Reservations;

use App\Actions\Billing\GenerateReservationInvoiceAction;
use App\Models\Reservation;
use App\Models\ReservationVehicleRental;
use App\Models\Service;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddReservationVehicleRentalAction
{
    public function __construct(
        protected GenerateReservationInvoiceAction $generateInvoiceAction
    ) {}

    /**
     * Menambahkan pesanan sewa kendaraan ke reservasi yang sedang berjalan secara transaksional.
     * Mengurangi stok fisik jika manage_stock = true dan meregenerasi bill aktif secara otomatis.
     */
    public function execute(Reservation $reservation, array $data, ?int $userId = null): ReservationVehicleRental
    {
        if (in_array($reservation->status->value, ['cancelled', 'expired', 'checked_out'])) {
            throw ValidationException::withMessages([
                'reservation' => 'Tidak dapat menambahkan sewa kendaraan pada reservasi yang sudah selesai atau dibatalkan.',
            ]);
        }

        $start = Carbon::parse($data['rental_start_at'], 'Asia/Jakarta');
        $end = Carbon::parse($data['rental_end_at'], 'Asia/Jakarta');

        if ($end->lessThan($start)) {
            throw ValidationException::withMessages([
                'rental_end_at' => 'Waktu selesai sewa tidak boleh sebelum waktu mulai sewa.',
            ]);
        }

        // Hitung durasi hari sewa (minimal 1 hari)
        $diffHours = $start->diffInHours($end, false);
        $rentalDays = max(1, (int) ceil(max(1, $diffHours) / 24));
        $quantity = max(1, (int) ($data['quantity'] ?? 1));

        return DB::transaction(function () use ($reservation, $data, $start, $end, $rentalDays, $quantity, $userId) {
            $service = Service::lockForUpdate()->findOrFail($data['service_id']);

            if (! $service->is_active) {
                throw ValidationException::withMessages([
                    'service_id' => "Layanan kendaraan '{$service->name}' sedang non-aktif.",
                ]);
            }

            // Validasi & kurangi stok fisik jika manage_stock = true
            if ($service->manage_stock) {
                if ($service->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => "Sisa unit untuk '{$service->name}' tidak mencukupi (Tersedia: {$service->stock}, Diminta: {$quantity}).",
                    ]);
                }

                $stockBefore = $service->stock;
                $stockAfter = $stockBefore - $quantity;
                $service->update(['stock' => $stockAfter]);

                StockMovement::create([
                    'service_id' => $service->id,
                    'movement_type' => 'out',
                    'quantity' => -$quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'movement_date' => $start,
                    'reason' => "Sewa Kendaraan ({$rentalDays} Hari) pada Reservasi #{$reservation->reservation_number}",
                    'created_by' => $userId,
                ]);
            }

            $dailyRate = (int) $service->price;
            $agreedPrice = $dailyRate * $quantity * $rentalDays;
            $billingType = $data['billing_type'] ?? 'charge_to_room';

            $rental = ReservationVehicleRental::create([
                'reservation_id' => $reservation->id,
                'service_id' => $service->id,
                'vehicle_name_snapshot' => $service->name,
                'daily_rate_snapshot' => $dailyRate,
                'quantity' => $quantity,
                'rental_days' => $rentalDays,
                'rental_start_at' => $start,
                'rental_end_at' => $end,
                'agreed_price' => $agreedPrice,
                'status' => 'active',
                'billing_type' => $billingType,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            // Auto-sync bill tagihan jika reservasi sudah memiliki bill aktif dan metode adalah charge_to_room
            if ($billingType === 'charge_to_room' && $reservation->activeInvoice) {
                $this->generateInvoiceAction->execute($reservation, $userId, true);
            }

            return $rental->fresh(['service', 'reservation', 'creator']);
        });
    }
}
