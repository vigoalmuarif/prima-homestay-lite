<?php

use App\Actions\Reservations\CreateReservationAction;
use App\Actions\Services\CreateServiceTransactionAction;
use App\Models\Guest;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->admin = User::where('email', 'admin@primahomestay.com')->first();
    $this->frontDesk = User::where('email', 'frontdesk@primahomestay.com')->first();
    $this->guest = Guest::first();
    $this->room101 = Room::where('room_number', '101')->first();
    $this->room102 = Room::where('room_number', '102')->first();

    $this->createReservationAction = app(CreateReservationAction::class);
    $this->createTrxAction = app(CreateServiceTransactionAction::class);

    $this->nasiGoreng = Service::where('name', 'Nasi Goreng Spesial')->first();
    $this->mineralWater = Service::where('name', 'Air Mineral Botol 600ml')->first();
    $this->laundryService = Service::where('name', 'Cuci Kering Regular (kg)')->first();

    // Ensure prices and stock
    $this->nasiGoreng->update(['price' => 25000]);
    $this->mineralWater->update(['price' => 5000, 'manage_stock' => true, 'stock' => 20]);
    $this->laundryService->update(['price' => 10000]);
});

test('it displays the simplified meal allowance table with room+type, guest, guest count, allowance per person, and total', function () {
    // Room 101 has reservation for 2 guests with Rp 15.000/person allowance -> Total Rp 30.000
    $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-11-20 14:00:00',
                'check_out_date' => '2026-11-22 12:00:00',
                'guest_count' => 2,
            ],
        ],
    ]);

    $response = $this->actingAs($this->admin)->get(route('meal-allowances.index', ['date' => '2026-11-21']));

    $response->assertOk();
    $response->assertSee('Jatah Makan Homestay Per Kamar');
    
    // 1. Kamar & Tipe
    $response->assertSee('Kamar 101');
    $response->assertSee($this->room101->roomType->name);
    
    // 2. Tamu
    $response->assertSee($this->guest->name);
    
    // 3. Jumlah Tamu
    $response->assertSee('2 Orang');
    
    // 4. Pagu / Harga Jatah yang Didapat
    $response->assertSee('Rp 15.000');
    
    // 5. Total Jatah Kamar
    $response->assertSee('Rp 30.000');
    
    // Pastikan kamar yang kosong TIDAK ditampilkan!
    $response->assertDontSee('Kamar 102');
    
    // Footer / Summary statistics
    $response->assertSee('TOTAL HOMESTAY');
    $response->assertSee('1 Kamar Terisi');
});

test('it filters meal allowances by specific date and shows room occupancy', function () {
    // Room 101 has reservation from 2026-11-20 to 2026-11-22 (2 guests, allowance = Rp 15.000 * 2 = Rp 30.000)
    $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-11-20 14:00:00',
                'check_out_date' => '2026-11-22 12:00:00',
                'guest_count' => 2,
            ],
        ],
    ]);

    // On 2026-11-21, Room 101 should be occupied with daily allowance Rp 30.000
    $responseActive = $this->actingAs($this->admin)->get(route('meal-allowances.index', ['date' => '2026-11-21']));
    $responseActive->assertOk();
    $responseActive->assertSee('Kamar 101');
    $responseActive->assertSee('Rp 30.000');
    $responseActive->assertSee($this->guest->name);

    // On 2026-11-25, Room 101 should be vacant and NOT listed
    $responseVacant = $this->actingAs($this->admin)->get(route('meal-allowances.index', ['date' => '2026-11-25']));
    $responseVacant->assertOk();
    $responseVacant->assertSee('Tidak ada kamar terisi pada tanggal ini');
    $responseVacant->assertDontSee('Kamar 101');
});

test('it accurately calculates total homestay guests and total meal allowance across multiple rooms', function () {
    // Room 101: 2 guests, allowance Rp 15.000 -> Total Rp 30.000
    $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-11-20 14:00:00',
                'check_out_date' => '2026-11-22 12:00:00',
                'guest_count' => 2,
            ],
            [
                'room_id' => $this->room102->id,
                'check_in_date' => '2026-11-20 14:00:00',
                'check_out_date' => '2026-11-22 12:00:00',
                'guest_count' => 1,
            ],
        ],
    ]);

    $response = $this->actingAs($this->admin)->get(route('meal-allowances.index', ['date' => '2026-11-21']));
    $response->assertOk();

    // Total guests: 2 + 1 = 3 Orang
    // Total allowance: 30.000 + 15.000 = Rp 45.000
    $response->assertSee('3 Orang');
    $response->assertSee('Rp 45.000');
    $response->assertSee('2 Kamar Terisi');
});

test('it records a new meal order via storeOrder endpoint and deducts stock if applicable', function () {
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-11-20 14:00:00',
                'check_out_date' => '2026-11-22 12:00:00',
                'guest_count' => 2,
            ],
        ],
    ]);

    $initialStock = $this->mineralWater->fresh()->stock;

    $orderPayload = [
        'room_id' => $this->room101->id,
        'reservation_id' => $reservation->id,
        'transaction_date' => '2026-11-21 07:30',
        'items' => [
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 3,
            ],
        ],
        'notes' => 'Antar ke kamar untuk sarapan',
    ];

    $response = $this->actingAs($this->admin)->post(route('meal-allowances.store-order'), $orderPayload);

    $response->assertRedirect(route('meal-allowances.index', ['date' => '2026-11-21']));
    $response->assertSessionHas('success');

    // Verify stock deduction
    expect($this->mineralWater->fresh()->stock)->toBe($initialStock - 3);
});

test('front desk staff can access and view meal allowances', function () {
    $response = $this->actingAs($this->frontDesk)->get(route('meal-allowances.index'));
    $response->assertOk();
});
