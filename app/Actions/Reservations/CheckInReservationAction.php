<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckInReservationAction
{
    /**
     * Memproses check-in tamu beserta evaluasi otomatis Early Check-in Surcharge (50% tarif kamar jika < 08:00 WIB).
     */
    public function execute(Reservation $reservation, ?int $userId = null, ?Carbon $checkInTime = null): Reservation
    {
        // Validasi status awal
        if ($reservation->status === ReservationStatus::CHECKED_IN) {
            throw ValidationException::withMessages([
                'status' => 'Reservasi ini sudah berstatus Check-in.',
            ]);
        }

        if ($reservation->status === ReservationStatus::CANCELLED) {
            throw ValidationException::withMessages([
                'status' => 'Reservasi yang sudah dibatalkan tidak dapat di-check-in.',
            ]);
        }

        if ($reservation->status === ReservationStatus::EXPIRED) {
            throw ValidationException::withMessages([
                'status' => 'Reservasi ini telah hangus (No-Show) dan tidak dapat di-check-in.',
            ]);
        }

        if ($reservation->status === ReservationStatus::CHECKED_OUT) {
            throw ValidationException::withMessages([
                'status' => 'Reservasi yang sudah check-out tidak dapat di-check-in kembali.',
            ]);
        }

        $actualTime = ($checkInTime ?? Carbon::now())->timezone('Asia/Jakarta');

        // Cek apakah waktu saat ini telah melewati batas waktu check-out -> otomatis hangus
        if ($actualTime->greaterThan($reservation->check_out_date)) {
            $reservation->update([
                'status' => ReservationStatus::EXPIRED,
                'expired_at' => $actualTime,
            ]);

            throw ValidationException::withMessages([
                'status' => "Waktu saat ini ({$actualTime->format('d/m/Y H:i')}) telah melewati jadwal check-out ({$reservation->check_out_date->format('d/m/Y H:i')}). Reservasi otomatis ditandai hangus (No-Show).",
            ]);
        }

        return DB::transaction(function () use ($reservation, $userId, $actualTime) {
            $actualDate = $actualTime->toDateString();
            $timeString = $actualTime->format('H:i');
            $isBeforeEightAm = $timeString < '08:00';

            foreach ($reservation->rooms as $roomAllocation) {
                // BR-RES-09: Early check-in surcharge (50%) hanya berlaku jika check-in dilakukan
                // pada hari pertama jadwal menginap (atau sebelumnya) dan jam kedatangan < 08:00 WIB.
                // Jika tamu tiba pada hari ke-2 dst dari masa menginap, surcharge tidak berlaku.
                $scheduledCheckInDate = $roomAllocation->check_in_date->toDateString();
                $isCheckInDayOrEarlier = $actualDate <= $scheduledCheckInDate;
                $isEarlyCheckIn = $isCheckInDayOrEarlier && $isBeforeEightAm;

                if ($isEarlyCheckIn) {
                    $surcharge = (int) round($roomAllocation->room_price_snapshot * 0.5);
                    $roomAllocation->update([
                        'early_checkin_surcharge' => $surcharge,
                    ]);
                } else {
                    $roomAllocation->update([
                        'early_checkin_surcharge' => 0,
                    ]);
                }
            }

            $reservation->update([
                'status' => ReservationStatus::CHECKED_IN,
                'checked_in_at' => $actualTime,
                'checked_in_by' => $userId,
            ]);

            // Auto-sync bill tagihan reservasi secara otomatis jika sudah ada bill aktif (misal ada early check-in surcharge)
            if ($reservation->activeInvoice) {
                app(\App\Actions\Billing\GenerateReservationInvoiceAction::class)->execute($reservation, $userId, true);
            }

            return $reservation->fresh(['rooms.room', 'vehicleRental', 'primaryGuest']);
        });
    }
}

