<?php

namespace App\Actions\Reservations;

use App\Actions\Billing\GenerateReservationInvoiceAction;
use App\Enums\ReservationStatus;
use App\Enums\RoomOperationalStatus;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckOutReservationAction
{
    public function __construct(
        protected GenerateReservationInvoiceAction $generateInvoiceAction
    ) {}

    /**
     * Memproses check-out tamu dan mengubah status operasional kamar menjadi perlu dibersihkan (dirty).
     * Menerapkan validasi wajib lunas (Strict Check-out Settlement Gate / BR-BIL-07).
     */
    public function execute(Reservation $reservation, ?int $userId = null, ?Carbon $checkOutTime = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $userId, $checkOutTime) {
            if ($reservation->status !== ReservationStatus::CHECKED_IN) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya reservasi yang sedang aktif (Check-in) yang dapat di-check-out.',
                ]);
            }

            // Validasi Pelunasan Tagihan (BR-BIL-07 & BR-BIL-08)
            $invoice = $reservation->activeInvoice;
            if (! $invoice) {
                $invoice = $this->generateInvoiceAction->execute($reservation, $userId);
            } else {
                // Selalu pastikan rincian bill sinkron otomatis sebelum memverifikasi saldo akhir
                $invoice = $this->generateInvoiceAction->execute($reservation, $userId, true);
            }

            if ($invoice->outstanding_balance > 0) {
                throw ValidationException::withMessages([
                    'checkout' => 'Check-out tidak dapat diselesaikan karena masih terdapat sisa tagihan sebesar Rp '
                        . number_format($invoice->outstanding_balance, 0, ',', '.')
                        . '. Silakan lakukan pelunasan tagihan terlebih dahulu.',
                ]);
            }

            $actualTime = ($checkOutTime ?? Carbon::now())->timezone('Asia/Jakarta');

            $reservation->update([
                'status' => ReservationStatus::CHECKED_OUT,
                'checked_out_at' => $actualTime,
                'checked_out_by' => $userId,
            ]);

            // Ubah status kamar fisik menjadi 'dirty' untuk jadwal housekeeping
            foreach ($reservation->rooms as $roomAllocation) {
                $roomAllocation->room->update([
                    'operational_status' => RoomOperationalStatus::DIRTY->value,
                ]);
            }

            return $reservation->fresh(['rooms.room', 'vehicleRental', 'primaryGuest', 'invoice']);
        });
    }
}
