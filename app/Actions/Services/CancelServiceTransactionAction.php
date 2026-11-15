<?php

namespace App\Actions\Services;

use App\Models\Service;
use App\Models\ServiceTransaction;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelServiceTransactionAction
{
    /**
     * Membatalkan transaksi layanan dan mengembalikan stok fisik secara otomatis (BR-SVC-06).
     */
    public function execute(ServiceTransaction $transaction, string $reason, ?int $userId = null): ServiceTransaction
    {
        if ($transaction->status === 'cancelled') {
            throw ValidationException::withMessages([
                'status' => 'Transaksi layanan ini sudah berstatus dibatalkan.',
            ]);
        }

        $reason = trim($reason);
        if (empty($reason)) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan transaksi layanan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $reason, $userId) {
            $now = Carbon::now('Asia/Jakarta');

            // BR-SVC-06: Lakukan stock reversal untuk setiap item bertipe manage_stock
            foreach ($transaction->items as $item) {
                if ($item->service && $item->service->manage_stock) {
                    $service = Service::lockForUpdate()->find($item->service_id);

                    if ($service) {
                        $stockBefore = $service->stock;
                        $stockAfter = $stockBefore + $item->quantity;

                        $service->update(['stock' => $stockAfter]);

                        StockMovement::create([
                            'service_id' => $service->id,
                            'movement_type' => 'reversal',
                            'quantity' => $item->quantity,
                            'stock_before' => $stockBefore,
                            'stock_after' => $stockAfter,
                            'service_transaction_id' => $transaction->id,
                            'movement_date' => $now,
                            'reason' => "Reversal Pembatalan Transaksi #{$transaction->transaction_number}: {$reason}",
                            'created_by' => $userId,
                        ]);
                    }
                }
            }

            $transaction->update([
                'status' => 'cancelled',
                'cancelled_at' => $now,
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason,
            ]);

            // Auto-sync bill tagihan reservasi secara otomatis jika transaksi yang dibatalkan sebelumnya dibebankan ke kamar
            if ($transaction->reservation_id && $transaction->billing_type === 'charge_to_room') {
                $reservation = $transaction->reservation ?? \App\Models\Reservation::find($transaction->reservation_id);
                if ($reservation && $reservation->activeInvoice) {
                    app(\App\Actions\Billing\GenerateReservationInvoiceAction::class)->execute($reservation, $userId, true);
                }
            }

            return $transaction->fresh(['items.service', 'reservation', 'room', 'stockMovements', 'cancelledBy']);
        });
    }
}
