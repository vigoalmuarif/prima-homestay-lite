<?php

use App\Actions\Billing\GenerateReservationInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Reservations\CancelReservationAction;
use App\Actions\Reservations\CheckInReservationAction;
use App\Actions\Reservations\CheckOutReservationAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Actions\Reservations\ExpireReservationAction;
use App\Actions\Reservations\RescheduleReservationAction;
use App\Enums\ReservationStatus;
use App\Enums\RoomOperationalStatus;
use App\Models\Guest;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\ReservationVehicleRental;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->availabilityService = app(AvailabilityService::class);
    $this->createAction = app(CreateReservationAction::class);
    $this->checkInAction = app(CheckInReservationAction::class);
    $this->checkOutAction = app(CheckOutReservationAction::class);
    $this->cancelAction = app(CancelReservationAction::class);
    $this->expireAction = app(ExpireReservationAction::class);
    $this->rescheduleAction = app(RescheduleReservationAction::class);

    $this->guest = Guest::first();
    $this->room101 = Room::where('room_number', '101')->first();
    $this->room102 = Room::where('room_number', '102')->first();
    $this->room201 = Room::where('room_number', '201')->first();
    $this->admin = User::where('email', 'admin@primahomestay.com')->first();
});

test('successful reservation creation snapshots prices, capacity, and meal allowance', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'notes' => 'Tamu VIP',
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
                'guest_count' => 2,
            ],
        ],
    ]);

    expect($reservation->exists)->toBeTrue()
        ->and($reservation->status)->toBe(ReservationStatus::CONFIRMED)
        ->and($reservation->check_in_date->toDateString())->toBe('2026-12-01')
        ->and($reservation->check_out_date->toDateString())->toBe('2026-12-03')
        ->and($reservation->rooms)->toHaveCount(1);

    $alloc = $reservation->rooms->first();
    expect($alloc->room_price_snapshot)->toBe(250000)
        ->and($alloc->meal_allowance_per_person_snapshot)->toBe(15000)
        ->and($alloc->daily_meal_allowance)->toBe(30000) // 15.000 * 2 orang (ADR 0002)
        ->and($alloc->nights)->toBe(2)
        ->and($alloc->total_charge)->toBe(500000); // 250.000 * 2 malam
});

test('creation fails if check_out_date is equal or before check_in_date', function () {
    expect(fn () => $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-05',
                'check_out_date' => '2026-12-05',
            ],
        ],
    ]))->toThrow(ValidationException::class);
});

test('creation fails if guest_count exceeds room max_occupants', function () {
    // Room 101 max_occupants = 2
    expect(fn () => $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
                'guest_count' => 3, // Over capacity!
            ],
        ],
    ]))->toThrow(ValidationException::class);
});

test('availability engine rejects overlapping reservations on same room', function () {
    // Booking 1: Dec 10 to Dec 15
    $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-10',
                'check_out_date' => '2026-12-15',
                'guest_count' => 2,
            ],
        ],
    ]);

    // Booking 2: Dec 12 to Dec 14 (Overlapping!) -> must fail
    expect(fn () => $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-12',
                'check_out_date' => '2026-12-14',
                'guest_count' => 1,
            ],
        ],
    ]))->toThrow(ValidationException::class);
});

test('adjacent check-out and check-in dates do not conflict', function () {
    // Guest A: Dec 10 to Dec 12
    $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-10',
                'check_out_date' => '2026-12-12',
                'guest_count' => 1,
            ],
        ],
    ]);

    // Guest B: Dec 12 to Dec 15 (Check-in on same day Guest A checks out) -> must SUCCEED
    $resB = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-12',
                'check_out_date' => '2026-12-15',
                'guest_count' => 1,
            ],
        ],
    ]);

    expect($resB->exists)->toBeTrue();
});

test('multi-room reservation supports different stay dates per room and optional vehicle rental', function () {
    // ADR 0003 & ADR 0004
    $vehicleService = \App\Models\Service::where('name', 'like', '%Motor%')->first();

    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03', // 2 nights
                'guest_count' => 2,
            ],
            [
                'room_id' => $this->room201->id,
                'check_in_date' => '2026-12-02',
                'check_out_date' => '2026-12-05', // 3 nights (different dates!)
                'guest_count' => 4,
            ],
        ],
        'vehicle_rental' => [
            'service_id' => $vehicleService?->id,
            'vehicle_name_snapshot' => $vehicleService?->name ?? 'Sewa Motor Matic',
            'quantity' => 1,
            'rental_days' => 2,
            'rental_start_at' => '2026-12-01 10:00:00',
            'rental_end_at' => '2026-12-03 18:00:00',
            'agreed_price' => 150000,
        ],
    ]);

    expect($reservation->check_in_date->toDateString())->toBe('2026-12-01')
        ->and($reservation->check_out_date->toDateString())->toBe('2026-12-05')
        ->and($reservation->rooms)->toHaveCount(2)
        ->and($reservation->vehicleRental)->not->toBeNull()
        ->and($reservation->vehicleRental->service_id)->toBe($vehicleService?->id)
        ->and($reservation->vehicleRental->agreed_price)->toBe(150000);
});

test('reservation supports multiple vehicle rentals of different types', function () {
    $vehicleService1 = \App\Models\Service::where('name', 'like', '%Motor%')->first()
        ?? \App\Models\Service::create(['name' => 'Sewa Motor Matic', 'type' => 'service', 'price' => 75000, 'manage_stock' => true, 'stock' => 5]);
    $vehicleService2 = \App\Models\Service::where('name', 'like', '%Mobil%')->first()
        ?? \App\Models\Service::create(['name' => 'Sewa Mobil Avanza', 'type' => 'service', 'price' => 350000, 'manage_stock' => true, 'stock' => 2]);

    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
                'guest_count' => 2,
            ],
        ],
        'vehicle_rentals' => [
            [
                'service_id' => $vehicleService1->id,
                'vehicle_name_snapshot' => $vehicleService1->name,
                'quantity' => 1,
                'rental_days' => 2,
                'rental_start_at' => '2026-12-01 10:00:00',
                'rental_end_at' => '2026-12-03 10:00:00',
                'agreed_price' => 150000,
            ],
            [
                'service_id' => $vehicleService2->id,
                'vehicle_name_snapshot' => $vehicleService2->name,
                'quantity' => 1,
                'rental_days' => 1,
                'rental_start_at' => '2026-12-01 10:00:00',
                'rental_end_at' => '2026-12-02 10:00:00',
                'agreed_price' => 350000,
            ],
        ],
    ]);

    expect($reservation->vehicleRentals)->toHaveCount(2)
        ->and($reservation->vehicleRentals->sum('agreed_price'))->toBe(500000);
});

test('early check-in before 08:00 applies 50% surcharge per room', function () {
    // BR-RES-09 & BR-RES-10
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id, // price 250.000
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
                'guest_count' => 2,
            ],
        ],
    ]);

    // Check-in at 06:30 morning (< 08:00 WIB)
    $earlyTime = Carbon::parse('2026-12-01 06:30:00', 'Asia/Jakarta');
    $checkedIn = $this->checkInAction->execute($reservation, $this->admin->id, $earlyTime);

    $roomAlloc = $checkedIn->rooms->first();
    expect($checkedIn->status)->toBe(ReservationStatus::CHECKED_IN)
        ->and($roomAlloc->early_checkin_surcharge)->toBe(125000) // 50% of 250.000
        ->and($roomAlloc->total_charge)->toBe(625000); // (250.000 * 2) + 125.000
});

test('normal check-in at or after 08:00 does not apply early check-in surcharge', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
                'guest_count' => 2,
            ],
        ],
    ]);

    // Check-in at 08:15 morning (>= 08:00 WIB)
    $normalTime = Carbon::parse('2026-12-01 08:15:00', 'Asia/Jakarta');
    $checkedIn = $this->checkInAction->execute($reservation, $this->admin->id, $normalTime);

    $roomAlloc = $checkedIn->rooms->first();
    expect($checkedIn->status)->toBe(ReservationStatus::CHECKED_IN)
        ->and($roomAlloc->early_checkin_surcharge)->toBe(0)
        ->and($roomAlloc->total_charge)->toBe(500000);
});

test('check-in on day two of multi-day reservation before 08:00 does not apply early check-in surcharge', function () {
    // BR-RES-09: Reservasi 14 - 16, tamu check-in tanggal 15 pukul 07:00 (sebelum 08:00 WIB)
    // Surcharge TIDAK berlaku karena malam 14-15 sudah termasuk masa sewa reservasi berjalan.
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id, // price 250.000/night
                'check_in_date' => '2026-11-14 14:00:00',
                'check_out_date' => '2026-11-16 12:00:00',
                'guest_count' => 2,
            ],
        ],
    ]);

    // Tamu tiba dan check-in pada tanggal 15 pukul 07:00 WIB
    $dayTwoArrival = Carbon::parse('2026-11-15 07:00:00', 'Asia/Jakarta');
    $checkedIn = $this->checkInAction->execute($reservation, $this->admin->id, $dayTwoArrival);

    $roomAlloc = $checkedIn->rooms->first();
    expect($checkedIn->status)->toBe(ReservationStatus::CHECKED_IN)
        ->and($roomAlloc->early_checkin_surcharge)->toBe(0) // Tidak kena surcharge!
        ->and($roomAlloc->total_charge)->toBe(500000); // 2 malam x 250.000 = 500.000 (tanpa surcharge)
});

test('check-out marks status as checked_out and sets room status to dirty', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
            ],
        ],
    ]);

    $this->checkInAction->execute($reservation, $this->admin->id);

    // Settle invoice to satisfy BR-BIL-08 (Check-out Settlement Gate)
    $invoice = app(GenerateReservationInvoiceAction::class)->execute($reservation, $this->admin->id);
    app(RecordPaymentAction::class)->execute($invoice, [
        'payment_method_id' => PaymentMethod::first()->id,
        'amount' => $invoice->grand_total,
    ], $this->admin->id);

    $checkedOut = $this->checkOutAction->execute($reservation, $this->admin->id);

    expect($checkedOut->status)->toBe(ReservationStatus::CHECKED_OUT)
        ->and($this->room101->fresh()->operational_status)->toBe(RoomOperationalStatus::DIRTY->value);
});

test('check-out fails if reservation has unpaid balance and succeeds after settlement', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
            ],
        ],
    ]);

    $this->checkInAction->execute($reservation, $this->admin->id);

    // 1. Check-out must fail when invoice is unpaid
    expect(fn () => $this->checkOutAction->execute($reservation, $this->admin->id))
        ->toThrow(ValidationException::class);

    // 2. Settle the invoice
    $invoice = app(GenerateReservationInvoiceAction::class)->execute($reservation, $this->admin->id);
    app(RecordPaymentAction::class)->execute($invoice, [
        'payment_method_id' => PaymentMethod::first()->id,
        'amount' => $invoice->grand_total,
    ], $this->admin->id);

    // 3. Now check-out must succeed
    $checkedOut = $this->checkOutAction->execute($reservation, $this->admin->id);
    expect($checkedOut->status)->toBe(ReservationStatus::CHECKED_OUT)
        ->and($this->room101->fresh()->operational_status)->toBe(RoomOperationalStatus::DIRTY->value);
});

test('cancellation records timestamp, reason, user, and releases room availability', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-20',
                'check_out_date' => '2026-12-25',
            ],
        ],
    ]);

    $cancelled = $this->cancelAction->execute($reservation, 'Tamu berhalangan hadir', $this->admin->id);

    expect($cancelled->status)->toBe(ReservationStatus::CANCELLED)
        ->and($cancelled->cancellation_reason)->toBe('Tamu berhalangan hadir')
        ->and($cancelled->cancelled_by)->toBe($this->admin->id);

    // Room should now be available again for the same dates
    expect($this->availabilityService->isRoomAvailable($this->room101->id, '2026-12-20', '2026-12-25'))->toBeTrue();
});

test('check-in and check-out support exact datetime including hours and minutes', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 06:15:00', // Early check-in with exact time
                'check_out_date' => '2026-12-03 11:45:00', // Exact check-out time
                'guest_count' => 1,
            ],
        ],
    ]);

    expect($reservation->check_in_date->format('Y-m-d H:i:s'))->toBe('2026-12-01 06:15:00')
        ->and($reservation->check_out_date->format('Y-m-d H:i:s'))->toBe('2026-12-03 11:45:00');

    $roomAlloc = $reservation->rooms->first();
    expect($roomAlloc->check_in_date->format('Y-m-d H:i:s'))->toBe('2026-12-01 06:15:00')
        ->and($roomAlloc->check_out_date->format('Y-m-d H:i:s'))->toBe('2026-12-03 11:45:00')
        ->and($roomAlloc->early_checkin_surcharge)->toBe(125000) // Surcharge automatically calculated for < 08:00
        ->and($roomAlloc->nights)->toBe(2);
});

test('reservation automatically transitions to expired when current time passes check_out_date without check-in', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Waktu saat ini melewati jadwal check-out (misal 2026-12-03 15:00:00)
    $overdueTime = Carbon::parse('2026-12-03 15:00:00', 'Asia/Jakarta');
    $expired = $this->expireAction->execute($reservation, $overdueTime);

    expect($expired->status)->toBe(ReservationStatus::EXPIRED)
        ->and($expired->expired_at->format('Y-m-d H:i:s'))->toBe('2026-12-03 15:00:00');
});

test('checking in an overdue reservation after check_out_date fails and automatically marks it expired', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Coba check-in setelah check-out date (tamu baru datang setelah tanggal checkout terlewat)
    $overdueTime = Carbon::parse('2026-12-04 10:00:00', 'Asia/Jakarta');

    expect(fn () => $this->checkInAction->execute($reservation, $this->admin->id, $overdueTime))
        ->toThrow(ValidationException::class);

    $reservation->refresh();
    expect($reservation->status)->toBe(ReservationStatus::EXPIRED)
        ->and($reservation->expired_at)->not->toBeNull();
});

test('expired reservation releases room availability for other guests', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-10 14:00:00',
                'check_out_date' => '2026-12-15 12:00:00',
            ],
        ],
    ]);

    // Sebelum expired, kamar tidak tersedia
    expect($this->availabilityService->isRoomAvailable($this->room101->id, '2026-12-10 14:00:00', '2026-12-15 12:00:00'))->toBeFalse();

    // Tandai expired
    $this->expireAction->execute($reservation, Carbon::parse('2026-12-15 13:00:00', 'Asia/Jakarta'));

    // Setelah expired, kamar kembali tersedia
    expect($this->availabilityService->isRoomAvailable($this->room101->id, '2026-12-10 14:00:00', '2026-12-15 12:00:00'))->toBeTrue();
});

test('check-out after scheduled check_out_date succeeds and records actual check-out time', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Check-in terlebih dahulu
    $this->checkInAction->execute($reservation, $this->admin->id, Carbon::parse('2026-12-01 14:00:00', 'Asia/Jakarta'));

    // Settle invoice to satisfy BR-BIL-08 (Check-out Settlement Gate)
    $invoice = app(GenerateReservationInvoiceAction::class)->execute($reservation, $this->admin->id);
    app(RecordPaymentAction::class)->execute($invoice, [
        'payment_method_id' => PaymentMethod::first()->id,
        'amount' => $invoice->grand_total,
    ], $this->admin->id);

    // Tamu check-out terlambat (misal 14:30 WIB)
    $lateCheckOutTime = Carbon::parse('2026-12-03 14:30:00', 'Asia/Jakarta');
    $checkedOut = $this->checkOutAction->execute($reservation, $this->admin->id, $lateCheckOutTime);

    expect($checkedOut->status)->toBe(ReservationStatus::CHECKED_OUT)
        ->and($checkedOut->checked_out_at->format('Y-m-d H:i:s'))->toBe('2026-12-03 14:30:00')
        ->and($this->room101->fresh()->operational_status)->toBe(RoomOperationalStatus::DIRTY->value);
});

test('reschedule updates dates, recalculates nights and vehicle rentals, and writes audit log', function () {
    $vehicleService = \App\Models\Service::where('name', 'Sewa Motor Matic (Honda Beat / Vario)')->first();

    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
                'guest_count' => 2,
            ],
        ],
        'vehicle_rentals' => [
            [
                'service_id' => $vehicleService->id,
                'vehicle_name_snapshot' => $vehicleService->name,
                'daily_rate_snapshot' => 100000,
                'quantity' => 1,
                'rental_days' => 2,
                'rental_start_at' => '2026-12-01 14:00:00',
                'rental_end_at' => '2026-12-03 12:00:00',
                'agreed_price' => 200000,
            ],
        ],
    ]);

    // Reschedule ke 10-15 Des (5 malam, 5 hari sewa)
    $rescheduled = $this->rescheduleAction->execute($reservation, [
        'check_in_date' => '2026-12-10 14:00:00',
        'check_out_date' => '2026-12-15 12:00:00',
        'reschedule_reason' => 'Perubahan jadwal tiket pesawat tamu',
    ], $this->admin->id);

    expect($rescheduled->check_in_date->format('Y-m-d H:i:s'))->toBe('2026-12-10 14:00:00')
        ->and($rescheduled->check_out_date->format('Y-m-d H:i:s'))->toBe('2026-12-15 12:00:00');

    // Cek kalkulasi malam kamar baru
    $roomAlloc = $rescheduled->rooms->first();
    expect($roomAlloc->nights)->toBe(5)
        ->and($roomAlloc->check_in_date->format('Y-m-d H:i:s'))->toBe('2026-12-10 14:00:00');

    // Cek kalkulasi ulang sewa kendaraan (5 hari @ 75.000 = 375.000)
    $rental = $rescheduled->vehicleRentals->first();
    expect($rental->rental_days)->toBe(5)
        ->and($rental->agreed_price)->toBe(375000)
        ->and($rental->rental_start_at->format('Y-m-d H:i:s'))->toBe('2026-12-10 14:00:00');

    // Cek audit log riwayat reschedule
    expect($rescheduled->rescheduleLogs)->toHaveCount(1);
    $log = $rescheduled->rescheduleLogs->first();
    expect($log->reason)->toBe('Perubahan jadwal tiket pesawat tamu')
        ->and($log->created_by)->toBe($this->admin->id);
});

test('reschedule allows moving to another available room and updates snapshot prices', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id, // Standard Room (250.000)
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
                'guest_count' => 2,
            ],
        ],
    ]);

    // Reschedule pindah ke Room 201 (Deluxe Family Room: 450.000)
    $rescheduled = $this->rescheduleAction->execute($reservation, [
        'check_in_date' => '2026-12-05 14:00:00',
        'check_out_date' => '2026-12-07 12:00:00',
        'rooms' => [
            [
                'room_id' => $this->room201->id,
                'guest_count' => 3,
            ],
        ],
        'reschedule_reason' => 'Upgrade ke Family Room',
    ], $this->admin->id);

    $roomAlloc = $rescheduled->rooms->first();
    expect($roomAlloc->room_id)->toBe($this->room201->id)
        ->and($roomAlloc->room_type_name_snapshot)->toBe('Deluxe Family Room')
        ->and($roomAlloc->room_price_snapshot)->toBe(450000)
        ->and($roomAlloc->guest_count)->toBe(3);
});

test('reschedule fails when target room is already booked by another reservation', function () {
    // Reservasi lain sudah memesan Room 101 pada 20-25 Des
    $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-20 14:00:00',
                'check_out_date' => '2026-12-25 12:00:00',
            ],
        ],
    ]);

    // Reservasi tamu A yang ingin di-reschedule
    $reservationA = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Coba reschedule ke 22-26 Des pada Room 101 -> harus gagal
    expect(fn () => $this->rescheduleAction->execute($reservationA, [
        'check_in_date' => '2026-12-22 14:00:00',
        'check_out_date' => '2026-12-26 12:00:00',
        'reschedule_reason' => 'Maju mundur tanggal',
    ]))->toThrow(ValidationException::class);
});

test('reschedule fails when reservation status is not pending or confirmed', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Check-in reservasi
    $this->checkInAction->execute($reservation, $this->admin->id, Carbon::parse('2026-12-01 14:00:00'));

    // Coba reschedule yang sudah checked_in -> harus gagal
    expect(fn () => $this->rescheduleAction->execute($reservation, [
        'check_in_date' => '2026-12-05 14:00:00',
        'check_out_date' => '2026-12-07 12:00:00',
        'reschedule_reason' => 'Perpanjang',
    ]))->toThrow(ValidationException::class);
});

test('reschedule HTTP endpoint successfully handles reschedule request', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    $response = $this->actingAs($this->admin)->post(route('reservations.reschedule', $reservation), [
        'check_in_date' => '2026-12-10 14:00:00',
        'check_out_date' => '2026-12-13 12:00:00',
        'reschedule_reason' => 'Panggilan dinas luar kota',
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 2,
            ],
        ],
    ]);

    $response->assertRedirect(route('reservations.show', $reservation))
        ->assertSessionHas('success');

    $reservation->refresh();
    expect($reservation->check_in_date->format('Y-m-d H:i:s'))->toBe('2026-12-10 14:00:00');
});

test('staff can add vehicle rental to reservation and it auto syncs to active bill and manages stock', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-05',
                'guest_count' => 2,
            ],
        ],
    ]);

    // Generate invoice awal
    $invoice = app(GenerateReservationInvoiceAction::class)->execute($reservation);
    $initialTotal = $invoice->grand_total;

    $vehicle = Service::where('name', 'like', '%Innova%')->first();
    $initialStock = $vehicle->stock;

    $response = $this->actingAs($this->admin)->post(route('reservations.vehicle-rentals.store', $reservation), [
        'service_id' => $vehicle->id,
        'quantity' => 1,
        'rental_start_at' => '2026-12-01 10:00:00',
        'rental_end_at' => '2026-12-03 10:00:00', // 2 hari = 48 jam
        'billing_type' => 'charge_to_room',
        'notes' => 'Innova Reborn Hitam',
    ]);

    $response->assertRedirect(route('reservations.show', $reservation))
        ->assertSessionHas('success');

    // 1. Pastikan rental record tersimpan dengan kalkulasi 2 hari
    $rental = ReservationVehicleRental::where('reservation_id', $reservation->id)->first();
    expect($rental)->not->toBeNull()
        ->and($rental->rental_days)->toBe(2)
        ->and($rental->daily_rate_snapshot)->toBe($vehicle->price)
        ->and($rental->agreed_price)->toBe($vehicle->price * 2)
        ->and($rental->billing_type)->toBe('charge_to_room')
        ->and($rental->status)->toBe('active');

    // 2. Pastikan stok unit berkurang 1 dan tercatat di StockMovement
    $vehicle->refresh();
    expect($vehicle->stock)->toBe($initialStock - 1);

    $movement = StockMovement::where('service_id', $vehicle->id)->latest('id')->first();
    expect($movement)->not->toBeNull()
        ->and($movement->movement_type)->toBe('out')
        ->and($movement->quantity)->toBe(-1);

    // 3. Pastikan bill tersinkronisasi otomatis (tagihan kamar + sewa kendaraan)
    $invoice->refresh();
    expect($invoice->grand_total)->toBe($initialTotal + ($vehicle->price * 2))
        ->and($invoice->outstanding_balance)->toBe($initialTotal + ($vehicle->price * 2));

    // 4. Test Pembatalan Sewa Kendaraan
    $cancelResponse = $this->actingAs($this->admin)->post(route('reservations.vehicle-rentals.cancel', [$reservation, $rental]));
    $cancelResponse->assertRedirect(route('reservations.show', $reservation))
        ->assertSessionHas('success');

    $rental->refresh();
    expect($rental->status)->toBe('cancelled');

    // 5. Pastikan stok dipulihkan dan bill berkurang kembali
    $vehicle->refresh();
    expect($vehicle->stock)->toBe($initialStock);

    $reversalMovement = StockMovement::where('service_id', $vehicle->id)->latest('id')->first();
    expect($reversalMovement->movement_type)->toBe('reversal')
        ->and($reversalMovement->quantity)->toBe(1);

    $invoice->refresh();
    expect($invoice->grand_total)->toBe($initialTotal)
        ->and($invoice->outstanding_balance)->toBe($initialTotal);
});

test('staff can add vehicle rental with paid_direct and it is excluded from room invoice', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-05',
                'guest_count' => 2,
            ],
        ],
    ]);

    $invoice = app(GenerateReservationInvoiceAction::class)->execute($reservation);
    $initialTotal = $invoice->grand_total;

    $vehicle = Service::where('name', 'like', '%Innova%')->first();
    $initialStock = $vehicle->stock;

    $response = $this->actingAs($this->admin)->post(route('reservations.vehicle-rentals.store', $reservation), [
        'service_id' => $vehicle->id,
        'quantity' => 1,
        'rental_start_at' => '2026-12-01 10:00:00',
        'rental_end_at' => '2026-12-02 10:00:00', // 1 hari
        'billing_type' => 'paid_direct',
        'notes' => 'Bayar tunai di kasir',
    ]);

    $response->assertRedirect(route('reservations.show', $reservation))
        ->assertSessionHas('success');

    $rental = ReservationVehicleRental::where('reservation_id', $reservation->id)->first();
    expect($rental)->not->toBeNull()
        ->and($rental->billing_type)->toBe('paid_direct')
        ->and($rental->rental_days)->toBe(1)
        ->and($rental->agreed_price)->toBe($vehicle->price);

    // Stok tetap berkurang
    $vehicle->refresh();
    expect($vehicle->stock)->toBe($initialStock - 1);

    // Bill kamar TIDAK berubah karena dibayar langsung
    $invoice->refresh();
    expect($invoice->grand_total)->toBe($initialTotal)
        ->and($invoice->outstanding_balance)->toBe($initialTotal);
});

test('service catalog endpoint excludes vehicle rentals', function () {
    $response = $this->actingAs($this->admin)->getJson(route('service-transactions.catalog'));

    $response->assertOk();
    $data = $response->json('results');

    $vehicleNames = Service::whereHas('category', function ($q) {
        $q->where('name', 'Sewa Kendaraan');
    })->pluck('name')->all();

    foreach ($data as $item) {
        expect($vehicleNames)->not->toContain($item['name']);
    }
});

test('authorized admin or front desk staff can submit vehicle rental without 403 unauthorized error', function () {
    $reservation = $this->createAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-05',
                'guest_count' => 2,
            ],
        ],
    ]);

    $vehicle = Service::where('name', 'like', '%Innova%')->first();
    $vehicle->update(['stock' => 5]);

    // 1. Simpan sewa kendaraan dengan user admin
    $response = $this->actingAs($this->admin)->post(route('reservations.vehicle-rentals.store', $reservation), [
        'service_id' => $vehicle->id,
        'quantity' => 1,
        'rental_start_at' => '2026-12-01 10:00:00',
        'rental_end_at' => '2026-12-02 10:00:00',
        'billing_type' => 'charge_to_room',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('reservations.show', $reservation));
    $response->assertSessionHas('success');

    // 2. Simpan sewa kendaraan dengan user ber-role Front Desk
    $frontDeskUser = \App\Models\User::factory()->create();
    $frontDeskUser->assignRole('Front Desk');

    $responseAuth = $this->actingAs($frontDeskUser)->post(route('reservations.vehicle-rentals.store', $reservation), [
        'service_id' => $vehicle->id,
        'quantity' => 1,
        'rental_start_at' => '2026-12-02 10:00:00',
        'rental_end_at' => '2026-12-03 10:00:00',
        'billing_type' => 'paid_direct',
    ]);

    $responseAuth->assertSessionHasNoErrors();
    $responseAuth->assertRedirect(route('reservations.show', $reservation));
    $responseAuth->assertSessionHas('success');
});


