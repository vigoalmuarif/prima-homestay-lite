<?php

namespace App\Actions\Services;

use App\Models\Reservation;
use App\Models\Service;
use App\Models\ServiceTransaction;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateServiceTransactionAction
{
    /**
     * Mencatat transaksi pesanan layanan atau penjualan produk homestay secara transaksional.
     * Mengurangi stok fisik otomatis dan mencatat stock_movement jika manage_stock = true (BR-SVC-03 & BR-SVC-04).
     */
    public function execute(array $data, ?int $userId = null): ServiceTransaction
    {
        if (empty($data['items']) || ! is_array($data['items'])) {
            throw ValidationException::withMessages([
                'items' => 'Minimal harus memilih 1 layanan atau produk yang dipesan.',
            ]);
        }

        $serviceIds = array_filter(array_column($data['items'], 'service_id'));
        if (count($serviceIds) !== count(array_unique($serviceIds))) {
            throw ValidationException::withMessages([
                'items' => 'Terdapat produk atau layanan yang duplikat pada pesanan. Gabungkan jumlah pesanan pada satu baris.',
            ]);
        }

        return DB::transaction(function () use ($data, $userId) {
            $date = isset($data['transaction_date'])
                ? Carbon::parse($data['transaction_date'], 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            // Generate nomor transaksi unik TRX-SVC-YYYYMMDD-XXXX
            $todayPrefix = 'TRX-SVC-' . $date->format('Ymd') . '-';
            $lastTrx = ServiceTransaction::where('transaction_number', 'like', "{$todayPrefix}%")
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $nextSeq = 1;
            if ($lastTrx && preg_match('/-(\d+)$/', $lastTrx->transaction_number, $matches)) {
                $nextSeq = ((int) $matches[1]) + 1;
            }
            $trxNumber = $todayPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $reservationId = $data['reservation_id'] ?? null;
            $roomId = $data['room_id'] ?? null;

            // Jika ada reservation_id, pastikan statusnya valid (misal: tidak dibatalkan / expired)
            if ($reservationId) {
                $reservation = Reservation::findOrFail($reservationId);
                if (in_array($reservation->status->value, ['cancelled', 'expired'])) {
                    throw ValidationException::withMessages([
                        'reservation_id' => 'Tidak dapat menambahkan transaksi layanan pada reservasi yang sudah dibatalkan atau hangus.',
                    ]);
                }
            }

            $transaction = ServiceTransaction::create([
                'transaction_number' => $trxNumber,
                'reservation_id' => $reservationId,
                'room_id' => $roomId,
                'transaction_date' => $date,
                'status' => 'completed',
                'billing_type' => $data['billing_type'] ?? 'charge_to_room',
                'total_amount' => 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $totalAmount = 0;

            foreach ($data['items'] as $itemData) {
                $serviceId = (int) $itemData['service_id'];
                $quantity = max(1, (int) ($itemData['quantity'] ?? 1));

                // Lock baris master service untuk mencegah concurrent stock race-condition
                $service = Service::lockForUpdate()->findOrFail($serviceId);

                if (! $service->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "Layanan atau produk '{$service->name}' sedang non-aktif.",
                    ]);
                }

                // BR-SVC-03: Cek ketersediaan stok jika manage_stock = true
                if ($service->manage_stock) {
                    if ($service->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => "Sisa stok untuk '{$service->name}' tidak mencukupi (Tersedia: {$service->stock}, Diminta: {$quantity}).",
                        ]);
                    }

                    $stockBefore = $service->stock;
                    $stockAfter = $stockBefore - $quantity;

                    // Kurangkan stok fisik
                    $service->update(['stock' => $stockAfter]);

                    // BR-SVC-04: Catat pergerakan stok dalam transaksi database yang sama
                    StockMovement::create([
                        'service_id' => $service->id,
                        'movement_type' => 'out',
                        'quantity' => -$quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'service_transaction_id' => $transaction->id,
                        'movement_date' => $date,
                        'reason' => "Penjualan/Pemakaian pada Transaksi #{$trxNumber}",
                        'created_by' => $userId,
                    ]);
                }

                // BR-SVC-05: Snapshot harga dan deskripsi saat transaksi
                $unitPrice = (int) $service->price;
                $costPrice = $service->cost_price !== null ? (int) $service->cost_price : null;
                $lineTotal = $unitPrice * $quantity;

                $transaction->items()->create([
                    'service_id' => $service->id,
                    'service_name_snapshot' => $service->name,
                    'unit_price_snapshot' => $unitPrice,
                    'cost_price_snapshot' => $costPrice,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                $totalAmount += $lineTotal;
            }

            $transaction->update(['total_amount' => $totalAmount]);

            // Auto-sync bill tagihan reservasi secara otomatis jika dibebankan ke kamar (charge_to_room)
            if ($reservationId && ($data['billing_type'] ?? 'charge_to_room') === 'charge_to_room') {
                $reservation = Reservation::find($reservationId);
                if ($reservation && $reservation->activeInvoice) {
                    app(\App\Actions\Billing\GenerateReservationInvoiceAction::class)->execute($reservation, $userId, true);
                }
            }

            return $transaction->fresh(['items.service', 'reservation', 'room', 'stockMovements', 'creator']);
        });
    }
}
