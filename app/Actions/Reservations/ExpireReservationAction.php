<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExpireReservationAction
{
    /**
     * Menandai reservasi sebagai hangus (expired/no-show) karena waktu saat ini melewati jadwal check-out tanpa check-in.
     */
    public function execute(Reservation $reservation, ?Carbon $now = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $now) {
            // Hanya reservasi pending atau confirmed yang dapat kedaluwarsa/hangus
            if (! in_array($reservation->status, [ReservationStatus::PENDING, ReservationStatus::CONFIRMED])) {
                return $reservation;
            }

            $now = ($now ?? Carbon::now())->timezone('Asia/Jakarta');

            $reservation->update([
                'status' => ReservationStatus::EXPIRED,
                'expired_at' => $now,
            ]);

            return $reservation->fresh(['rooms.room', 'vehicleRental', 'vehicleRentals', 'primaryGuest']);
        });
    }

    /**
     * Memeriksa dan menandai semua reservasi pending/confirmed yang telah melewati check_out_date sebagai hangus.
     */
    public function expireAllOverdue(?Carbon $now = null): int
    {
        $now = ($now ?? Carbon::now())->timezone('Asia/Jakarta');

        return Reservation::whereIn('status', [ReservationStatus::PENDING->value, ReservationStatus::CONFIRMED->value])
            ->where('check_out_date', '<', $now)
            ->update([
                'status' => ReservationStatus::EXPIRED->value,
                'expired_at' => $now,
            ]);
    }
}
