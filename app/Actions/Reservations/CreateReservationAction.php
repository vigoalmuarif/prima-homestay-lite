<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\ReservationVehicleRental;
use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateReservationAction
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Membuat reservasi baru secara atomik di dalam database transaction.
     *
     * @param  array  $data  [
     *   'primary_guest_id' => int,
     *   'notes' => string|null,
     *   'created_by' => int|null,
     *   'rooms' => [
     *      ['room_id' => int, 'check_in_date' => string, 'check_out_date' => string, 'guest_count' => int, 'notes' => string|null]
     *   ],
     *   'vehicle_rental' => [ // optional
     *      'provider_name' => string|null,
     *      'vehicle_description' => string,
     *      'rental_start_at' => string,
     *      'rental_end_at' => string,
     *      'agreed_price' => int,
     *      'notes' => string|null,
     *   ]|null
     * ]
     */
    public function execute(array $data): Reservation
    {
        return DB::transaction(function () use ($data) {
            // 1. Validasi input dasar alokasi kamar
            if (empty($data['rooms'])) {
                throw ValidationException::withMessages([
                    'rooms' => 'Minimal satu kamar harus dialokasikan untuk reservasi.',
                ]);
            }

            $earliestCheckIn = null;
            $latestCheckOut = null;
            $roomsToAllocate = [];

            foreach ($data['rooms'] as $index => $roomInput) {
                $rawIn = trim((string) $roomInput['check_in_date']);
                $checkIn = strlen($rawIn) <= 10
                    ? Carbon::parse($rawIn, 'Asia/Jakarta')->setTime(14, 0, 0)
                    : Carbon::parse($rawIn, 'Asia/Jakarta');

                $rawOut = trim((string) $roomInput['check_out_date']);
                $checkOut = strlen($rawOut) <= 10
                    ? Carbon::parse($rawOut, 'Asia/Jakarta')->setTime(12, 0, 0)
                    : Carbon::parse($rawOut, 'Asia/Jakarta');

                // BR-RES-01: Check-out harus setelah check-in
                if ($checkOut->lte($checkIn)) {
                    throw ValidationException::withMessages([
                        "rooms.{$index}.check_out_date" => 'Waktu check-out harus lebih besar dari waktu check-in.',
                    ]);
                }

                // Ambil data kamar & tipe kamar untuk snapshot & kapasitas
                $room = Room::with('roomType')->find($roomInput['room_id']);
                if (! $room) {
                    throw ValidationException::withMessages([
                        "rooms.{$index}.room_id" => 'Kamar tidak ditemukan.',
                    ]);
                }

                $guestCount = (int) ($roomInput['guest_count'] ?? 1);
                $maxOccupants = (int) $room->roomType->max_occupants;

                // BR-RES-08: Validasi kapasitas kamar
                if ($guestCount > $maxOccupants) {
                    throw ValidationException::withMessages([
                        "rooms.{$index}.guest_count" => "Jumlah tamu ({$guestCount}) melebihi kapasitas maksimum kamar {$room->room_number} ({$maxOccupants} orang).",
                    ]);
                }

                // Hitung rentang header reservasi
                if ($earliestCheckIn === null || $checkIn->lt($earliestCheckIn)) {
                    $earliestCheckIn = $checkIn;
                }
                if ($latestCheckOut === null || $checkOut->gt($latestCheckOut)) {
                    $latestCheckOut = $checkOut;
                }

                $roomsToAllocate[] = [
                    'room' => $room,
                    'check_in_date' => $checkIn->format('Y-m-d H:i:s'),
                    'check_out_date' => $checkOut->format('Y-m-d H:i:s'),
                    'check_in_time' => $checkIn,
                    'guest_count' => $guestCount,
                    'notes' => $roomInput['notes'] ?? null,
                ];
            }

            // 2. Validasi ketersediaan kamar dengan pessimistic lock
            $allocationsToCheck = array_map(fn ($item) => [
                'room_id' => $item['room']->id,
                'check_in_date' => $item['check_in_date'],
                'check_out_date' => $item['check_out_date'],
            ], $roomsToAllocate);

            $this->availabilityService->validateRoomAvailabilityWithLock($allocationsToCheck);

            // 3. Generate Nomor Reservasi Unik
            $datePrefix = Carbon::now()->format('Ymd');
            $randomSuffix = strtoupper(Str::random(4));
            $reservationNumber = "RES-{$datePrefix}-{$randomSuffix}";

            // 4. Simpan Header Reservasi
            $reservation = Reservation::create([
                'reservation_number' => $reservationNumber,
                'primary_guest_id' => $data['primary_guest_id'],
                'check_in_date' => $earliestCheckIn->format('Y-m-d H:i:s'),
                'check_out_date' => $latestCheckOut->format('Y-m-d H:i:s'),
                'status' => ReservationStatus::CONFIRMED,
                'notes' => $data['notes'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            // 5. Simpan Alokasi Kamar beserta Snapshots
            foreach ($roomsToAllocate as $item) {
                $room = $item['room'];
                $roomType = $room->roomType;

                // Evaluasi early check-in dari jadwal booking jika jam < 08:00 WIB
                $isEarly = $item['check_in_time']->format('H:i') < '08:00';
                $earlySurcharge = $isEarly ? (int) round($roomType->base_price * 0.5) : 0;

                ReservationRoom::create([
                    'reservation_id' => $reservation->id,
                    'room_id' => $room->id,
                    'check_in_date' => $item['check_in_date'],
                    'check_out_date' => $item['check_out_date'],
                    'guest_count' => $item['guest_count'],
                    'room_type_name_snapshot' => $roomType->name,
                    'room_price_snapshot' => $roomType->base_price,
                    'meal_allowance_per_person_snapshot' => $roomType->meal_allowance,
                    'max_occupants_snapshot' => $roomType->max_occupants,
                    'early_checkin_surcharge' => $earlySurcharge,
                    'notes' => $item['notes'],
                ]);
            }

            // 6. Simpan Sewa Kendaraan Homestay (Mendukung multiple tipe kendaraan berbeda)
            $vehicleRentalsData = [];
            if (! empty($data['vehicle_rentals']) && is_array($data['vehicle_rentals'])) {
                $vehicleRentalsData = $data['vehicle_rentals'];
            } elseif (! empty($data['vehicle_rental']) && is_array($data['vehicle_rental'])) {
                $vehicleRentalsData = [$data['vehicle_rental']];
            }

            foreach ($vehicleRentalsData as $vr) {
                if (empty($vr['service_id']) && empty($vr['vehicle_description']) && empty($vr['vehicle_name_snapshot'])) {
                    continue;
                }
                $service = ! empty($vr['service_id']) ? \App\Models\Service::find($vr['service_id']) : null;
                $dailyRate = $service ? (int) $service->price : (int) ($vr['daily_rate_snapshot'] ?? $vr['agreed_price'] ?? 0);
                $quantity = (int) ($vr['quantity'] ?? 1);
                $rentalDays = (int) ($vr['rental_days'] ?? 1);
                $subtotal = (int) ($vr['agreed_price'] ?? ($dailyRate * $quantity * $rentalDays));
                $vehicleName = $service ? $service->name : ($vr['vehicle_name_snapshot'] ?? $vr['vehicle_description'] ?? 'Sewa Kendaraan Homestay');

                ReservationVehicleRental::create([
                    'reservation_id' => $reservation->id,
                    'service_id' => $service?->id,
                    'vehicle_name_snapshot' => $vehicleName,
                    'daily_rate_snapshot' => $dailyRate,
                    'quantity' => $quantity,
                    'rental_days' => $rentalDays,
                    'rental_start_at' => $vr['rental_start_at'] ?? $earliestCheckIn,
                    'rental_end_at' => $vr['rental_end_at'] ?? $latestCheckOut,
                    'agreed_price' => $subtotal,
                    'status' => 'active',
                    'notes' => $vr['notes'] ?? null,
                    'created_by' => $data['created_by'] ?? null,
                ]);
            }

            return $reservation->load(['rooms.room', 'vehicleRental', 'vehicleRentals', 'primaryGuest']);
        });
    }
}

