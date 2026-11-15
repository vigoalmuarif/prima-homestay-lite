<?php

use App\Models\Guest;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(MasterDataSeeder::class);
});

test('admin user has all permissions assigned', function () {
    $admin = User::where('email', 'admin@primahomestay.com')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('Admin'))->toBeTrue()
        ->and($admin->can('master.rooms.manage'))->toBeTrue()
        ->and($admin->can('users.manage'))->toBeTrue();
});

test('front desk user has limited permissions according to matrix', function () {
    $frontDesk = User::where('email', 'frontdesk@primahomestay.com')->first();
    expect($frontDesk)->not->toBeNull()
        ->and($frontDesk->hasRole('Front Desk'))->toBeTrue()
        ->and($frontDesk->can('master.guests.manage'))->toBeTrue()
        ->and($frontDesk->can('reservations.create'))->toBeTrue()
        ->and($frontDesk->can('users.manage'))->toBeFalse();
});

test('room types are seeded with integer rupiah and maximum occupants', function () {
    $standard = RoomType::where('name', 'Standard Room')->first();
    expect($standard)->not->toBeNull()
        ->and($standard->base_price)->toBe(250000)
        ->and($standard->meal_allowance)->toBe(15000)
        ->and($standard->max_occupants)->toBe(2)
        ->and($standard->is_active)->toBeTrue();
});

test('rooms belong to room types and have operational status', function () {
    $room101 = Room::where('room_number', '101')->first();
    expect($room101)->not->toBeNull()
        ->and($room101->roomType)->not->toBeNull()
        ->and($room101->roomType->name)->toBe('Standard Room')
        ->and($room101->operational_status)->toBe('clean');
});

test('services store integer rupiah prices and track stock flag', function () {
    $water = Service::where('name', 'Air Mineral Botol 600ml')->first();
    expect($water)->not->toBeNull()
        ->and($water->price)->toBe(5000)
        ->and($water->manage_stock)->toBeTrue()
        ->and($water->stock)->toBe(50);
});

test('guest model creates records correctly', function () {
    $guest = Guest::create([
        'name' => 'Dewi Lestari',
        'phone' => '089876543210',
        'email' => 'dewi@example.com',
        'identity_type' => 'KTP',
        'identity_number' => '3201019999990001',
    ]);

    expect($guest->exists)->toBeTrue()
        ->and($guest->name)->toBe('Dewi Lestari');
});

