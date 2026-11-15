<?php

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

test('reservations index view renders successfully with table and filters', function () {
    $response = $this->actingAs($this->admin)->get(route('reservations.index'));

    $response->assertOk()
        ->assertSee('Daftar Reservasi Kamar')
        ->assertSee('Buat Reservasi Baru');
});

test('reservations create view renders with guest select2 and dynamic room section', function () {
    $response = $this->actingAs($this->admin)->get(route('reservations.create'));

    $response->assertOk()
        ->assertSee('Form Reservasi Homestay')
        ->assertSee('Tamu Pemesan (Tamu Utama)')
        ->assertSee('Alokasi Kamar Menginap')
        ->assertSee('Sewa Kendaraan')
        ->assertSee('Ringkasan Estimasi Booking')
        ->assertSee('Pagu Jatah Makan Homestay');
});

test('reservations show view renders room details, financials, and audit trail', function () {
    $reservation = Reservation::create([
        'reservation_number' => 'RES-20261201-VIEW',
        'primary_guest_id' => $this->guest->id,
        'check_in_date' => '2026-12-01 14:00:00',
        'check_out_date' => '2026-12-03 12:00:00',
        'status' => 'confirmed',
    ]);

    $reservation->rooms()->create([
        'room_id' => $this->room101->id,
        'check_in_date' => '2026-12-01 14:00:00',
        'check_out_date' => '2026-12-03 12:00:00',
        'guest_count' => 2,
        'room_type_name_snapshot' => 'Standard Room',
        'room_price_snapshot' => 250000,
        'meal_allowance_per_person_snapshot' => 15000,
        'max_occupants_snapshot' => 2,
        'early_checkin_surcharge' => 0,
    ]);

    $response = $this->actingAs($this->admin)->get(route('reservations.show', $reservation));

    $response->assertOk()
        ->assertSee('RES-20261201-VIEW')
        ->assertSee('Budi Santoso')
        ->assertSee('Kamar 101')
        ->assertSee('Standard Room')
        ->assertSee('Reschedule Jadwal')
        ->assertSee('Check-in Tamu')
        ->assertSee('Batalkan Reservasi');
});

test('master rooms view renders room cards with operational statuses', function () {
    $response = $this->actingAs($this->admin)->get(route('master.rooms.index'));

    $response->assertOk()
        ->assertSee('Daftar Kamar Homestay')
        ->assertSee('Kamar 101')
        ->assertSee('Bersih &amp; Siap', false);
});

test('master room types view renders cards with rates, occupancy, and meal allowances', function () {
    $response = $this->actingAs($this->admin)->get(route('master.room-types.index'));

    $response->assertOk()
        ->assertSee('Tipe Kamar')
        ->assertSee('Standard Room')
        ->assertSee('Deluxe Family Room');
});

test('master guests view renders guest book table', function () {
    $response = $this->actingAs($this->admin)->get(route('master.guests.index'));

    $response->assertOk()
        ->assertSee('Buku Tamu Homestay')
        ->assertSee('Budi Santoso')
        ->assertSee('081234567890');
});

test('master services view renders catalog with price and stock management', function () {
    $response = $this->actingAs($this->admin)->get(route('master.services.index'));

    $response->assertOk()
        ->assertSee('Katalog Produk')
        ->assertSee('Nasi Goreng Spesial')
        ->assertSee('Air Mineral Botol 600ml');
});

test('application layout displays prima homestay branding, copyright by agus setiawan, and clean header', function () {
    $response = $this->actingAs($this->admin)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Prima Homestay')
        ->assertSee('Agus Setiawan')
        ->assertSee((string) date('Y'))
        ->assertDontSee('TailAdmin')
        ->assertDontSee('#1 Tailwind CSS Dashboard')
        ->assertDontSee('searchPlaceholder');
});


