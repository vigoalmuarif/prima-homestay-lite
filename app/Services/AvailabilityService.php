<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\ReservationRoom;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    /**
     * Memeriksa apakah kamar tertentu tersedia pada interval [check_in_date, check_out_date).
     * Rule BR-RES-02: Tamu check-out pada tanggal X tidak memblokir tamu yang check-in pada tanggal X.
     * Kondisi overlap terjadi jika: (check_in < existing_check_out) AND (check_out > existing_check_in).
     */
    public function isRoomAvailable(
        int $roomId,
        string $checkInDate,
        string $checkOutDate,
        ?int $excludeReservationId = null,
        bool $lockRows = false
    ): bool {
        $rawIn = trim($checkInDate);
        $checkIn = strlen($rawIn) <= 10
            ? Carbon::parse($rawIn)->setTime(14, 0, 0)->format('Y-m-d H:i:s')
            : Carbon::parse($rawIn)->format('Y-m-d H:i:s');

        $rawOut = trim($checkOutDate);
        $checkOut = strlen($rawOut) <= 10
            ? Carbon::parse($rawOut)->setTime(12, 0, 0)->format('Y-m-d H:i:s')
            : Carbon::parse($rawOut)->format('Y-m-d H:i:s');

        $query = ReservationRoom::where('room_id', $roomId)
            ->whereHas('reservation', function ($q) use ($excludeReservationId) {
                $q->whereNotIn('status', [ReservationStatus::CANCELLED->value, ReservationStatus::EXPIRED->value]);
                if ($excludeReservationId) {
                    $q->where('id', '!=', $excludeReservationId);
                }
            })
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->where('check_in_date', '<', $checkOut)
                  ->where('check_out_date', '>', $checkIn);
            });

        if ($lockRows) {
            $query->lockForUpdate();
        }

        return ! $query->exists();
    }

    /**
     * Mengambil daftar kamar yang tersedia untuk rentang waktu tertentu, opsional difilter berdasarkan tipe kamar.
     */
    public function getAvailableRooms(string $checkInDate, string $checkOutDate, ?int $roomTypeId = null, ?int $excludeReservationId = null): Collection
    {
        $rawIn = trim($checkInDate);
        $checkIn = strlen($rawIn) <= 10
            ? Carbon::parse($rawIn)->setTime(14, 0, 0)->format('Y-m-d H:i:s')
            : Carbon::parse($rawIn)->format('Y-m-d H:i:s');

        $rawOut = trim($checkOutDate);
        $checkOut = strlen($rawOut) <= 10
            ? Carbon::parse($rawOut)->setTime(12, 0, 0)->format('Y-m-d H:i:s')
            : Carbon::parse($rawOut)->format('Y-m-d H:i:s');

        $bookedRoomIds = ReservationRoom::whereHas('reservation', function ($q) use ($excludeReservationId) {
                $q->whereNotIn('status', [ReservationStatus::CANCELLED->value, ReservationStatus::EXPIRED->value]);
                if ($excludeReservationId) {
                    $q->where('id', '!=', $excludeReservationId);
                }
            })
            ->where('check_in_date', '<', $checkOut)
            ->where('check_out_date', '>', $checkIn)
            ->pluck('room_id');

        $query = Room::with('roomType')
            ->whereNotIn('id', $bookedRoomIds)
            ->where('operational_status', '!=', 'maintenance');

        if ($roomTypeId) {
            $query->where('room_type_id', $roomTypeId);
        }

        return $query->get();
    }

    /**
     * Memvalidasi ketersediaan beberapa alokasi kamar dalam satu transaksi database dengan pessimistic lock.
     * Melempar ValidationException jika ada kamar yang bentrok.
     */
    public function validateRoomAvailabilityWithLock(array $allocations, ?int $excludeReservationId = null): void
    {
        foreach ($allocations as $allocation) {
            $roomId = $allocation['room_id'];
            $checkIn = $allocation['check_in_date'];
            $checkOut = $allocation['check_out_date'];

            // Lock baris master kamar untuk mencegah concurrent update
            $room = Room::where('id', $roomId)->lockForUpdate()->first();
            if (! $room) {
                throw ValidationException::withMessages([
                    'room_id' => "Kamar dengan ID {$roomId} tidak ditemukan.",
                ]);
            }

            if (! $this->isRoomAvailable($roomId, $checkIn, $checkOut, $excludeReservationId, lockRows: true)) {
                throw ValidationException::withMessages([
                    'rooms' => "Kamar {$room->room_number} sudah dipesan pada rentang tanggal {$checkIn} s.d. {$checkOut}.",
                ]);
            }
        }
    }
}
