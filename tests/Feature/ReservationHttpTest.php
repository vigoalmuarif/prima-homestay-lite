<?php

use App\Enums\ReservationStatus;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->admin = User::where('email', 'admin@primahomestay.com')->first();
    $this->guest = Guest::first();
    $this->room101 = Room::where('room_number', '101')->first();
});

test('guest select2 endpoint returns formatted json results', function () {
    $response = $this->actingAs($this->admin)->getJson(route('guests.select2', ['q' => 'Budi']));

    $response->assertOk()
        ->assertJsonStructure([
            'results' => [
                '*' => ['id', 'text', 'name', 'phone'],
            ],
            'pagination' => ['more'],
        ]);

    expect($response->json('results.0.name'))->toBe('Budi Santoso');
});

test('check availability endpoint returns available rooms and specific room availability', function () {
    $response = $this->actingAs($this->admin)->getJson(route('reservations.availability.check', [
        'room_id' => $this->room101->id,
        'check_in_date' => '2026-12-01',
        'check_out_date' => '2026-12-05',
    ]));

    $response->assertOk()
        ->assertJsonStructure([
            'room_id',
            'is_available',
            'available_rooms' => [
                '*' => ['id', 'room_number', 'room_type_name', 'base_price'],
            ],
        ]);

    expect($response->json('is_available'))->toBeTrue();

    $roomNumbers = collect($response->json('available_rooms'))->pluck('room_number');
    expect($roomNumbers)->toContain('101', '102', '103', '201', '202');
});

test('store reservation endpoint validates and creates reservation', function () {
    $response = $this->actingAs($this->admin)->post(route('reservations.store'), [
        'primary_guest_id' => $this->guest->id,
        'notes' => 'Catatan tamu',
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01',
                'check_out_date' => '2026-12-03',
                'guest_count' => 2,
            ],
        ],
    ]);

    $reservation = Reservation::latest('id')->first();
    expect($reservation)->not->toBeNull();

    $response->assertRedirect(route('reservations.show', $reservation));
    expect($reservation->status)->toBe(ReservationStatus::CONFIRMED);
});

test('check in endpoint transitions reservation to checked_in', function () {
    $reservation = Reservation::create([
        'reservation_number' => 'RES-20261201-TEST',
        'primary_guest_id' => $this->guest->id,
        'check_in_date' => '2026-12-01',
        'check_out_date' => '2026-12-03',
        'status' => ReservationStatus::CONFIRMED,
    ]);

    $reservation->rooms()->create([
        'room_id' => $this->room101->id,
        'check_in_date' => '2026-12-01',
        'check_out_date' => '2026-12-03',
        'guest_count' => 1,
        'room_type_name_snapshot' => 'Standard Room',
        'room_price_snapshot' => 250000,
        'meal_allowance_per_person_snapshot' => 15000,
        'max_occupants_snapshot' => 2,
    ]);

    $response = $this->actingAs($this->admin)->post(route('reservations.check-in', $reservation));

    $response->assertRedirect(route('reservations.show', $reservation));
    expect($reservation->fresh()->status)->toBe(ReservationStatus::CHECKED_IN);
});

test('cancel endpoint requires cancellation reason and updates status', function () {
    $reservation = Reservation::create([
        'reservation_number' => 'RES-20261201-CNCL',
        'primary_guest_id' => $this->guest->id,
        'check_in_date' => '2026-12-01',
        'check_out_date' => '2026-12-03',
        'status' => ReservationStatus::CONFIRMED,
    ]);

    $response = $this->actingAs($this->admin)->post(route('reservations.cancel', $reservation), [
        'cancellation_reason' => 'Perubahan rencana perjalanan',
    ]);

    $response->assertRedirect(route('reservations.show', $reservation));
    expect($reservation->fresh()->status)->toBe(ReservationStatus::CANCELLED)
        ->and($reservation->fresh()->cancellation_reason)->toBe('Perubahan rencana perjalanan');
});

test('reservations index can filter check-in and check-out today', function () {
    $todayCheckin = Reservation::create([
        'reservation_number' => 'RES-CHK-IN-TODAY',
        'primary_guest_id' => $this->guest->id,
        'check_in_date' => now()->toDateString(),
        'check_out_date' => now()->addDays(2)->toDateString(),
        'status' => ReservationStatus::CONFIRMED,
    ]);

    $todayCheckout = Reservation::create([
        'reservation_number' => 'RES-CHK-OUT-TODAY',
        'primary_guest_id' => $this->guest->id,
        'check_in_date' => now()->subDays(2)->toDateString(),
        'check_out_date' => now()->toDateString(),
        'status' => ReservationStatus::CHECKED_IN,
    ]);

    // Test filter checkin today
    $resIn = $this->actingAs($this->admin)->get(route('reservations.index', ['filter_type' => 'checkin_today']));
    $resIn->assertOk();
    $resIn->assertSee('RES-CHK-IN-TODAY');
    $resIn->assertDontSee('RES-CHK-OUT-TODAY');

    // Test filter checkout today
    $resOut = $this->actingAs($this->admin)->get(route('reservations.index', ['filter_type' => 'checkout_today']));
    $resOut->assertOk();
    $resOut->assertSee('RES-CHK-OUT-TODAY');
    $resOut->assertDontSee('RES-CHK-IN-TODAY');
});

