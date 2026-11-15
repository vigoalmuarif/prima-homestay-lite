<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelReservationAction
{
    /**
     * Membatalkan reservasi dengan alasan tertulis dan jejak audit staf yang membatalkan.
     */
    public function execute(Reservation $reservation, string $reason, ?int $userId = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $reason, $userId) {
            if ($reservation->status === ReservationStatus::CHECKED_OUT) {
                throw ValidationException::withMessages([
                    'status' => 'Reservasi yang sudah selesai check-out tidak dapat dibatalkan.',
                ]);
            }

            if ($reservation->status === ReservationStatus::CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'Reservasi ini sudah berstatus dibatalkan.',
                ]);
            }

            if ($reservation->status === ReservationStatus::EXPIRED) {
                throw ValidationException::withMessages([
                    'status' => 'Reservasi yang sudah hangus (No-Show) tidak dapat dibatalkan.',
                ]);
            }

            $reservation->update([
                'status' => ReservationStatus::CANCELLED,
                'cancelled_at' => Carbon::now()->timezone('Asia/Jakarta'),
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason,
            ]);

            return $reservation->fresh(['rooms.room', 'vehicleRental', 'primaryGuest']);
        });
    }
}

