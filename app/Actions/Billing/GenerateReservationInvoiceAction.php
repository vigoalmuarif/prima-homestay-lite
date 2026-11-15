<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Reservation;
use App\Models\ServiceCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateReservationInvoiceAction
{
    /**
     * Membuat atau memperbarui faktur tagihan lengkap untuk reservasi homestay.
     * Mengumpulkan sewa kamar, early check-in surcharge, sewa kendaraan, layanan, dan kelebihan jatah makan (ADR 0002 & ADR 0004).
     */
    public function execute(Reservation $reservation, ?int $userId = null, bool $forceRegenerate = false): Invoice
    {
        // Pastikan relasi data transaksi terbaru termuat
        $reservation->load([
            'rooms.room',
            'vehicleRentals',
            'serviceTransactions.items.service',
        ]);

        // 1. Cek apakah reservasi sudah memiliki faktur aktif
        $existingInvoice = Invoice::where('reservation_id', $reservation->id)
            ->where('status', '!=', InvoiceStatus::VOID)
            ->latest('id')
            ->first();

        // Jika sudah ada faktur dan sudah lunas penuh, tidak boleh diregenerasi sembarangan
        if ($existingInvoice && $existingInvoice->status === InvoiceStatus::PAID && ! $forceRegenerate) {
            return $existingInvoice;
        }

        return DB::transaction(function () use ($reservation, $userId, $existingInvoice, $forceRegenerate) {
            $now = Carbon::now('Asia/Jakarta');

            $invoice = $existingInvoice;

            if (! $invoice) {
                // Generate nomor faktur unik: INV-YYYYMMDD-XXXX
                $todayPrefix = 'INV-' . $now->format('Ymd') . '-';
                $lastInv = Invoice::where('invoice_number', 'like', "{$todayPrefix}%")
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                $nextSeq = 1;
                if ($lastInv && preg_match('/-(\d+)$/', $lastInv->invoice_number, $matches)) {
                    $nextSeq = ((int) $matches[1]) + 1;
                }
                $invoiceNumber = $todayPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

                $invoice = Invoice::create([
                    'invoice_number' => $invoiceNumber,
                    'reservation_id' => $reservation->id,
                    'invoice_date' => $now->toDateString(),
                    'due_date' => $reservation->check_out_date->toDateString(),
                    'status' => InvoiceStatus::UNPAID,
                    'subtotal' => 0,
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'grand_total' => 0,
                    'paid_amount' => 0,
                    'notes' => "Faktur tagihan reservasi #{$reservation->reservation_number}",
                    'created_by' => $userId,
                ]);
            } else {
                // Hapus item lama jika sedang meregenerasi faktur yang belum lunas
                $invoice->items()->delete();
            }

            $itemsData = [];

            // A. Biaya Sewa Kamar (room_charge)
            foreach ($reservation->rooms as $roomAlloc) {
                $nights = $roomAlloc->nights;
                $unitPrice = $roomAlloc->room_price_snapshot;
                $lineTotal = $nights * $unitPrice;

                $itemsData[] = [
                    'invoice_id' => $invoice->id,
                    'source_type' => 'room_charge',
                    'source_id' => $roomAlloc->id,
                    'description_snapshot' => "Sewa Kamar {$roomAlloc->room->room_number} ({$roomAlloc->room_type_name_snapshot}) — {$nights} Malam",
                    'quantity' => $nights,
                    'unit_price_snapshot' => $unitPrice,
                    'discount_amount' => 0,
                    'line_total' => $lineTotal,
                    'notes' => "Check-in: {$roomAlloc->check_in_date->format('d/m/Y H:i')} s/d {$roomAlloc->check_out_date->format('d/m/Y H:i')}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // B. Surcharge Early Check-in (jika ada)
                if ($roomAlloc->early_checkin_surcharge > 0) {
                    $itemsData[] = [
                        'invoice_id' => $invoice->id,
                        'source_type' => 'early_checkin_surcharge',
                        'source_id' => $roomAlloc->id,
                        'description_snapshot' => "Early Check-in Surcharge (50%) — Kamar {$roomAlloc->room->room_number}",
                        'quantity' => 1,
                        'unit_price_snapshot' => $roomAlloc->early_checkin_surcharge,
                        'discount_amount' => 0,
                        'line_total' => $roomAlloc->early_checkin_surcharge,
                        'notes' => 'Tiba sebelum pukul 08:00 WIB pada hari pertama jadwal menginap',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // C. Sewa Kendaraan (vehicle_rental - ADR 0004, hanya yang dibebankan ke kamar)
            foreach ($reservation->vehicleRentals as $rental) {
                if ($rental->status !== 'cancelled' && ($rental->billing_type ?? 'charge_to_room') === 'charge_to_room') {
                    $itemsData[] = [
                        'invoice_id' => $invoice->id,
                        'source_type' => 'vehicle_rental',
                        'source_id' => $rental->id,
                        'description_snapshot' => "Sewa Kendaraan: " . ($rental->vehicle_name_snapshot ?? $rental->vehicle_description ?? 'Motor/Mobil'),
                        'quantity' => 1,
                        'unit_price_snapshot' => $rental->agreed_price,
                        'discount_amount' => 0,
                        'line_total' => $rental->agreed_price,
                        'notes' => $rental->notes ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // D. Layanan & Pesanan Kamar (Makanan, Minuman, Laundry, Extra Bed, dll.)
            // Sesuai aturan: Uang makan berdiri sendiri dan tidak memotong pesanan makan tamu.
            // Seluruh pesanan layanan kamar yang dibebankan ke kamar (charge to room) ditagihkan penuh ke bill.
            foreach ($reservation->serviceTransactions as $trx) {
                if ($trx->status !== 'completed' || $trx->billing_type === 'paid_direct') {
                    continue;
                }

                foreach ($trx->items as $item) {
                    $categoryName = $item->service?->category?->name ?? 'Layanan';
                    $itemsData[] = [
                        'invoice_id' => $invoice->id,
                        'source_type' => 'service_order',
                        'source_id' => $item->id,
                        'description_snapshot' => "{$categoryName}: {$item->service_name_snapshot}",
                        'quantity' => $item->quantity,
                        'unit_price_snapshot' => $item->unit_price_snapshot,
                        'discount_amount' => 0,
                        'line_total' => $item->line_total,
                        'notes' => "Pesanan #{$trx->transaction_number}" . ($item->notes ? " ({$item->notes})" : ''),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Simpan seluruh item faktur
            foreach ($itemsData as $itemRow) {
                InvoiceItem::create($itemRow);
            }

            // Hitung subtotal dan grand total di server (BR-BIL-01)
            $subtotal = InvoiceItem::where('invoice_id', $invoice->id)->sum('line_total');
            $grandTotal = max(0, $subtotal - $invoice->discount_total + $invoice->tax_total);

            // Re-evaluasi status berdasarkan pembayaran yang sudah ada
            $paidAmount = $invoice->payments()->where('status', 'completed')->sum('amount');
            $status = $invoice->status;

            if ($status !== InvoiceStatus::VOID) {
                if ($paidAmount >= $grandTotal && $grandTotal > 0) {
                    $status = InvoiceStatus::PAID;
                } elseif ($paidAmount > 0) {
                    $status = InvoiceStatus::PARTIALLY_PAID;
                } else {
                    $status = InvoiceStatus::UNPAID;
                }
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'status' => $status,
            ]);

            return $invoice->fresh(['items', 'payments.paymentMethod', 'reservation.primaryGuest']);
        });
    }
}
