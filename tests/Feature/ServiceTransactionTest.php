<?php

use App\Actions\Reservations\CreateReservationAction;
use App\Actions\Services\AdjustStockAction;
use App\Actions\Services\CancelServiceTransactionAction;
use App\Actions\Services\CreateServiceTransactionAction;
use App\Models\Guest;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->admin = User::where('email', 'admin@primahomestay.com')->first();
    $this->guest = Guest::first();
    $this->room101 = Room::where('room_number', '101')->first();

    $this->createReservationAction = app(CreateReservationAction::class);
    $this->createTrxAction = app(CreateServiceTransactionAction::class);
    $this->cancelTrxAction = app(CancelServiceTransactionAction::class);
    $this->adjustStockAction = app(AdjustStockAction::class);

    $this->mineralWater = Service::where('name', 'Air Mineral Botol 600ml')->first();
    $this->laundryService = Service::where('name', 'Cuci Kering Regular (kg)')->first();

    // Ensure mineral water has stock 10
    $this->mineralWater->update([
        'manage_stock' => true,
        'stock' => 10,
        'price' => 5000,
    ]);
});

test('service transaction creates record with snapshots, deducts stock, and records stock movement', function () {
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    $transaction = $this->createTrxAction->execute([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'items' => [
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 3,
                'notes' => 'Dingin',
            ],
            [
                'service_id' => $this->laundryService->id,
                'quantity' => 2,
            ],
        ],
    ], $this->admin->id);

    expect($transaction->status)->toBe('completed')
        ->and($transaction->items)->toHaveCount(2)
        ->and($transaction->total_amount)->toBe((3 * 5000) + (2 * (int) $this->laundryService->price));

    // Verify stock reduction (10 - 3 = 7)
    $this->mineralWater->refresh();
    expect($this->mineralWater->stock)->toBe(7);

    // Verify stock movement recorded
    expect($transaction->stockMovements)->toHaveCount(1);
    $movement = $transaction->stockMovements->first();
    expect($movement->movement_type)->toBe('out')
        ->and($movement->quantity)->toBe(-3)
        ->and($movement->stock_before)->toBe(10)
        ->and($movement->stock_after)->toBe(7);
});

test('service transaction fails when stock is insufficient for manage_stock item', function () {
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Stok hanya 10, minta 15
    expect(fn () => $this->createTrxAction->execute([
        'reservation_id' => $reservation->id,
        'items' => [
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 15,
            ],
        ],
    ]))->toThrow(ValidationException::class);

    // Stok tidak boleh berkurang
    $this->mineralWater->refresh();
    expect($this->mineralWater->stock)->toBe(10);
});

test('cancelling service transaction marks it cancelled and reverses stock movement', function () {
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    $transaction = $this->createTrxAction->execute([
        'reservation_id' => $reservation->id,
        'items' => [
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 4,
            ],
        ],
    ], $this->admin->id);

    $this->mineralWater->refresh();
    expect($this->mineralWater->stock)->toBe(6);

    // Batalkan transaksi
    $cancelled = $this->cancelTrxAction->execute($transaction, 'Tamu salah pesan', $this->admin->id);

    expect($cancelled->status)->toBe('cancelled')
        ->and($cancelled->cancellation_reason)->toBe('Tamu salah pesan');

    // Stok fisik harus kembali menjadi 10
    $this->mineralWater->refresh();
    expect($this->mineralWater->stock)->toBe(10);

    // Cek ada mutasi reversal
    $reversal = $cancelled->stockMovements()->where('movement_type', 'reversal')->first();
    expect($reversal)->not->toBeNull()
        ->and($reversal->quantity)->toBe(4)
        ->and($reversal->stock_after)->toBe(10);
});

test('stock adjustment updates on-hand stock and records movement', function () {
    $adjusted = $this->adjustStockAction->execute(
        $this->mineralWater,
        25,
        'Stok Opname Awal Bulan',
        'adjustment',
        $this->admin->id
    );

    expect($adjusted->stock)->toBe(25);

    $movement = $adjusted->stockMovements->first();
    expect($movement->movement_type)->toBe('adjustment')
        ->and($movement->stock_before)->toBe(10)
        ->and($movement->stock_after)->toBe(25)
        ->and($movement->quantity)->toBe(15);
});

test('reservation show view renders ordered services and includes them in financial summary', function () {
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    // Tambah pesanan 2 mineral water @ 5.000 = 10.000
    $this->createTrxAction->execute([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'items' => [
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 2,
            ],
        ],
    ], $this->admin->id);

    $response = $this->actingAs($this->admin)->get(route('reservations.show', $reservation));

    $response->assertOk()
        ->assertSee('Pesanan Layanan &amp; Produk Kamar', false)
        ->assertSee('Air Mineral Botol 600ml')
        ->assertSee('Layanan &amp; Produk Kamar:', false)
        ->assertSee('Rp 10.000');
});

test('service transaction rejects duplicate items in the same order', function () {
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'check_in_date' => '2026-12-01 14:00:00',
                'check_out_date' => '2026-12-03 12:00:00',
            ],
        ],
    ]);

    expect(fn () => $this->createTrxAction->execute([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'items' => [
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 2,
            ],
            [
                'service_id' => $this->mineralWater->id,
                'quantity' => 1,
            ],
        ],
    ], $this->admin->id))->toThrow(ValidationException::class);
});

test('catalog endpoint supports server-side search query for select2', function () {
    $response = $this->actingAs($this->admin)->getJson(route('service-transactions.catalog', ['q' => 'Mineral']));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonFragment([
            'id' => $this->mineralWater->id,
            'name' => 'Air Mineral Botol 600ml',
        ]);
});
