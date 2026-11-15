<?php

namespace App\Actions\Reservations;

use App\Actions\Billing\GenerateReservationInvoiceAction;
use App\Models\ReservationVehicleRental;
use App\Models\Service;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelReservationVehicleRentalAction
{
    public function __construct(
        protected GenerateReservationInvoiceAction $generateInvoiceAction
    ) {}

    /**
     * Membatalkan pesanan sewa kendaraan, mengembalikan stok fisik, dan meregenerasi bill aktif secara otomatis.
     */
    public function execute(ReservationVehicleRental $rental, ?string $reason = null, ?int $userId = null): ReservationVehicleRental
    {
        if ($rental->status === 'cancelled') {
            throw ValidationException::withMessages([
                'status' => 'Pesanan sewa kendaraan ini sudah berstatus dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($rental, $reason, $userId) {
            $now = Carbon::now('Asia/Jakarta');

            // Kembalikan stok fisik jika manage_stock = true
            if ($rental->service_id && $rental->service && $rental->service->manage_stock) {
                $service = Service::lockForUpdate()->find($rental->service_id);
                if ($service) {
                    $stockBefore = $service->stock;
                    $stockAfter = $stockBefore + $rental->quantity;
                    $service->update(['stock' => $stockAfter]);

                    StockMovement::create([
                        'service_id' => $service->id,
                        'movement_type' => 'reversal',
                        'quantity' => $rental->quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'movement_date' => $now,
                        'reason' => "Reversal Pembatalan Sewa Kendaraan #{$rental->id}: " . ($reason ?? 'Dibatalkan oleh staf'),
                        'created_by' => $userId,
                    ]);
                }
            }

            $rental->update([
                'status' => 'cancelled',
                'notes' => trim(($rental->notes ? $rental->notes . ' | ' : '') . "Dibatalkan: " . ($reason ?? 'Dibatalkan staf')),
            ]);

            // Auto-sync bill tagihan jika reservasi sudah memiliki bill aktif dan sewa ini dibebankan ke kamar
            if ($rental->billing_type === 'charge_to_room' && $rental->reservation && $rental->reservation->activeInvoice) {
                $this->generateInvoiceAction->execute($rental->reservation, $userId, true);
            }

            return $rental->fresh(['service', 'reservation']);
        });
    }
}
