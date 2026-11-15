<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\ReservationRescheduleLog;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RescheduleReservationAction
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Memproses Reschedule (Perubahan Jadwal & Alokasi Kamar) Reservasi secara transaksional.
     *
     * @param Reservation $reservation
     * @param array $data ['check_in_date', 'check_out_date', 'rooms' => [...], 'reschedule_reason', 'created_by']
     * @return Reservation
     */
    public function execute(Reservation $reservation, array $data, ?int $userId = null): Reservation
    {
        // 1. Validasi Status Reservasi
        if (! in_array($reservation->status, [ReservationStatus::PENDING, ReservationStatus::CONFIRMED])) {
            throw ValidationException::withMessages([
                'status' => "Reservasi berstatus '{$reservation->status->label()}' tidak dapat dijadwalkan ulang.",
            ]);
        }

        // 2. Parse & Validasi Tanggal Baru
        $newCheckIn = Carbon::parse($data['check_in_date'], 'Asia/Jakarta');
        $newCheckOut = Carbon::parse($data['check_out_date'], 'Asia/Jakarta');

        if ($newCheckOut->lessThanOrEqualTo($newCheckIn)) {
            throw ValidationException::withMessages([
                'check_out_date' => 'Waktu check-out baru harus lebih besar daripada waktu check-in.',
            ]);
        }

        $reason = trim($data['reschedule_reason'] ?? '');
        if (empty($reason)) {
            throw ValidationException::withMessages([
                'reschedule_reason' => 'Alasan penjadwalan ulang wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($reservation, $newCheckIn, $newCheckOut, $data, $reason, $userId) {
            // Catat snapshot lama untuk audit log
            $oldCheckIn = $reservation->check_in_date;
            $oldCheckOut = $reservation->check_out_date;

            $oldRoomsSummary = $reservation->rooms->map(fn ($r) => [
                'room_id' => $r->room_id,
                'room_number' => $r->room->room_number ?? null,
                'room_type' => $r->room_type_name_snapshot,
                'price' => $r->room_price_snapshot,
                'nights' => $r->nights,
                'guest_count' => $r->guest_count,
                'surcharge' => $r->early_checkin_surcharge,
            ])->toArray();

            $oldVehicleSummary = $reservation->vehicleRentals->map(fn ($v) => [
                'vehicle_name' => $v->vehicle_name_snapshot,
                'quantity' => $v->quantity,
                'rental_days' => $v->rental_days,
                'agreed_price' => $v->agreed_price,
            ])->toArray();

            // 3. Evaluasi & Validasi Alokasi Kamar Baru
            // Jika data['rooms'] disediakan, gunakan kamar baru. Jika tidak, pertahankan kamar sebelumnya.
            $requestedRooms = ! empty($data['rooms']) ? $data['rooms'] : $reservation->rooms->map(fn ($r) => [
                'room_id' => $r->room_id,
                'guest_count' => $r->guest_count,
            ])->toArray();

            $newAllocations = [];
            $newRoomsSummary = [];

            foreach ($requestedRooms as $reqRoom) {
                $roomId = (int) $reqRoom['room_id'];
                $guestCount = (int) ($reqRoom['guest_count'] ?? 1);

                $room = Room::with('roomType')->findOrFail($roomId);
                $roomType = $room->roomType;

                // Cek kapasitas
                if ($guestCount > $roomType->max_occupants) {
                    throw ValidationException::withMessages([
                        'rooms' => "Jumlah tamu ({$guestCount}) melebihi kapasitas maksimal Kamar {$room->room_number} ({$roomType->max_occupants} orang).",
                    ]);
                }

                // Cek ketersediaan kamar pada tanggal baru (kecualikan reservasi ini)
                $inStr = $newCheckIn->format('Y-m-d H:i:s');
                $outStr = $newCheckOut->format('Y-m-d H:i:s');

                $isAvailable = $this->availabilityService->isRoomAvailable(
                    $roomId,
                    $inStr,
                    $outStr,
                    $reservation->id,
                    true
                );

                if (! $isAvailable) {
                    throw ValidationException::withMessages([
                        'rooms' => "Kamar {$room->room_number} ({$roomType->name}) tidak tersedia pada tanggal yang dipilih ({$newCheckIn->format('d/m/Y H:i')} s.d. {$newCheckOut->format('d/m/Y H:i')}).",
                    ]);
                }

                // Hitung durasi malam
                $nights = max(1, (int) $newCheckIn->diffInDays($newCheckOut));

                // Hitung early check-in surcharge jika check-in < 08:00 WIB
                $isEarly = $newCheckIn->format('H:i') < '08:00';
                $surcharge = $isEarly ? (int) round($roomType->base_price * 0.5) : 0;

                $newAllocations[] = [
                    'reservation_id' => $reservation->id,
                    'room_id' => $room->id,
                    'check_in_date' => $newCheckIn,
                    'check_out_date' => $newCheckOut,
                    'guest_count' => $guestCount,
                    'room_type_name_snapshot' => $roomType->name,
                    'room_price_snapshot' => $roomType->base_price,
                    'meal_allowance_per_person_snapshot' => $roomType->meal_allowance ?? 0,
                    'max_occupants_snapshot' => $roomType->max_occupants,
                    'early_checkin_surcharge' => $surcharge,
                ];

                $newRoomsSummary[] = [
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                    'room_type' => $roomType->name,
                    'price' => $roomType->base_price,
                    'nights' => $nights,
                    'guest_count' => $guestCount,
                    'surcharge' => $surcharge,
                ];
            }

            // 4. Update Tanggal Reservasi Utama
            $reservation->update([
                'check_in_date' => $newCheckIn,
                'check_out_date' => $newCheckOut,
            ]);

            // 5. Ganti Alokasi Kamar
            $reservation->rooms()->delete();
            foreach ($newAllocations as $alloc) {
                $reservation->rooms()->create($alloc);
            }

            // 6. Penyesuaian & Kalkulasi Ulang Sewa Kendaraan (jika ada)
            $newVehicleSummary = [];
            foreach ($reservation->vehicleRentals as $rental) {
                $rentalStart = $newCheckIn->copy();
                $rentalEnd = $newCheckOut->copy();

                $diffHours = $rentalStart->diffInHours($rentalEnd);
                $rentalDays = max(1, (int) ceil($diffHours / 24));

                $dailyRate = $rental->daily_rate_snapshot > 0
                    ? $rental->daily_rate_snapshot
                    : ($rental->service?->price ?? 0);

                $agreedPrice = $dailyRate * $rental->quantity * $rentalDays;

                $rental->update([
                    'rental_start_at' => $rentalStart,
                    'rental_end_at' => $rentalEnd,
                    'rental_days' => $rentalDays,
                    'agreed_price' => $agreedPrice,
                ]);

                $newVehicleSummary[] = [
                    'vehicle_name' => $rental->vehicle_name_snapshot,
                    'quantity' => $rental->quantity,
                    'rental_days' => $rentalDays,
                    'agreed_price' => $agreedPrice,
                ];
            }

            // 7. Simpan Riwayat Log Reschedule
            ReservationRescheduleLog::create([
                'reservation_id' => $reservation->id,
                'old_check_in_date' => $oldCheckIn,
                'old_check_out_date' => $oldCheckOut,
                'new_check_in_date' => $newCheckIn,
                'new_check_out_date' => $newCheckOut,
                'old_rooms_summary' => $oldRoomsSummary,
                'new_rooms_summary' => $newRoomsSummary,
                'old_vehicle_summary' => $oldVehicleSummary,
                'new_vehicle_summary' => $newVehicleSummary,
                'reason' => $reason,
                'created_by' => $userId,
            ]);

            // Auto-sync bill tagihan reservasi secara otomatis jika sudah ada bill aktif (kamar, malam, atau rental kendaraan berubah)
            if ($reservation->activeInvoice) {
                app(\App\Actions\Billing\GenerateReservationInvoiceAction::class)->execute($reservation, $userId, true);
            }

            return $reservation->fresh(['rooms.room.roomType', 'vehicleRentals', 'primaryGuest', 'rescheduleLogs.creator']);
        });
    }
}
