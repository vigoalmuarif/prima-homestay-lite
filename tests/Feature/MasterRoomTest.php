<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterRoomTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole('Admin');
    }

    public function test_can_render_master_rooms_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('master.rooms.index'));

        $response->assertOk();
        $response->assertSee('Daftar Kamar Homestay');
        $response->assertSee('Tambah Kamar Baru');
    }

    public function test_can_create_new_room(): void
    {
        $roomType = RoomType::first();

        $response = $this->actingAs($this->adminUser)->post(route('master.rooms.store'), [
            'room_number' => '301',
            'room_type_id' => $roomType->id,
            'floor' => '3',
            'operational_status' => 'clean',
            'notes' => 'Kamar baru lantai 3',
        ]);

        $response->assertRedirect(route('master.rooms.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('rooms', [
            'room_number' => '301',
            'room_type_id' => $roomType->id,
            'floor' => '3',
            'operational_status' => 'clean',
        ]);
    }

    public function test_cannot_create_room_with_duplicate_number(): void
    {
        $roomType = RoomType::first();
        // Room 101 sudah ada dari seeder
        $response = $this->actingAs($this->adminUser)->post(route('master.rooms.store'), [
            'room_number' => '101',
            'room_type_id' => $roomType->id,
            'floor' => '1',
            'operational_status' => 'clean',
        ]);

        $response->assertSessionHasErrors('room_number');
    }

    public function test_can_update_existing_room(): void
    {
        $room = Room::where('room_number', '101')->first();
        $deluxeType = RoomType::where('name', 'Deluxe Family Room')->first();

        $response = $this->actingAs($this->adminUser)->put(route('master.rooms.update', $room), [
            'room_number' => '101-A',
            'room_type_id' => $deluxeType->id,
            'floor' => '1',
            'operational_status' => 'maintenance',
            'notes' => 'Sedang renovasi menjadi deluxe',
        ]);

        $response->assertRedirect(route('master.rooms.index'));
        $response->assertSessionHas('success');

        $room->refresh();
        $this->assertEquals('101-A', $room->room_number);
        $this->assertEquals($deluxeType->id, $room->room_type_id);
        $this->assertEquals('maintenance', $room->operational_status);
    }

    public function test_can_update_room_operational_status_quickly(): void
    {
        $room = Room::where('room_number', '102')->first();

        $response = $this->actingAs($this->adminUser)->post(route('master.rooms.update-status', $room), [
            'operational_status' => 'dirty',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $room->refresh();
        $this->assertEquals('dirty', $room->operational_status);
    }

    public function test_can_delete_room_without_reservations(): void
    {
        $roomType = RoomType::first();
        $room = Room::create([
            'room_number' => '999',
            'room_type_id' => $roomType->id,
            'floor' => '9',
            'operational_status' => 'clean',
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.rooms.destroy', $room));

        $response->assertRedirect(route('master.rooms.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('rooms', [
            'id' => $room->id,
        ]);
    }

    public function test_cannot_delete_room_with_reservations(): void
    {
        $room = Room::where('room_number', '101')->first();

        $reservation = Reservation::create([
            'reservation_number' => 'RSV-20261116-0001',
            'primary_guest_id' => 1,
            'check_in_date' => now()->startOfDay(),
            'check_out_date' => now()->addDays(2)->endOfDay(),
            'status' => 'confirmed',
        ]);

        ReservationRoom::create([
            'reservation_id' => $reservation->id,
            'room_id' => $room->id,
            'check_in_date' => now()->startOfDay(),
            'check_out_date' => now()->addDays(2)->endOfDay(),
            'guest_count' => 2,
            'room_type_name_snapshot' => 'Standard Room',
            'room_price_snapshot' => 250000,
            'meal_allowance_per_person_snapshot' => 15000,
            'max_occupants_snapshot' => 2,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.rooms.destroy', $room));

        $response->assertRedirect(route('master.rooms.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
        ]);
    }

    public function test_front_desk_can_update_room_operational_status(): void
    {
        $frontDesk = User::factory()->create();
        $frontDesk->assignRole('Front Desk');

        $room = Room::where('room_number', '101')->first();

        $response = $this->actingAs($frontDesk)->post(route('master.rooms.update-status', $room), [
            'operational_status' => 'dirty',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $room->refresh();
        $this->assertEquals('dirty', $room->operational_status);
    }
}
