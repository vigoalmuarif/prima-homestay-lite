<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterRoomTypeTest extends TestCase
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

    public function test_can_render_master_room_types_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('master.room-types.index'));

        $response->assertOk();
        $response->assertSee('Tipe Kamar');
        $response->assertSee('Tambah Tipe Kamar');
        $response->assertDontSee('step="1000"', false);
        $response->assertSee('min="1" step="1"', false);
    }

    public function test_can_create_new_room_type(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.room-types.store'), [
            'name' => 'Presidential Suite',
            'base_price' => 850000,
            'meal_allowance' => 35000,
            'max_occupants' => 4,
            'is_active' => '1',
            'description' => 'Kamar termewah dengan jacuzzi pribadi.',
        ]);

        $response->assertRedirect(route('master.room-types.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('room_types', [
            'name' => 'Presidential Suite',
            'base_price' => 850000,
            'meal_allowance' => 35000,
            'max_occupants' => 4,
            'is_active' => true,
        ]);
    }

    public function test_cannot_create_room_type_with_duplicate_name(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.room-types.store'), [
            'name' => 'Standard Room', // Sudah ada dari seeder
            'base_price' => 300000,
            'meal_allowance' => 15000,
            'max_occupants' => 2,
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_can_update_existing_room_type(): void
    {
        $type = RoomType::where('name', 'Standard Room')->first();

        $response = $this->actingAs($this->adminUser)->put(route('master.room-types.update', $type), [
            'name' => 'Standard Room Renovation',
            'base_price' => 280000,
            'meal_allowance' => 17500,
            'max_occupants' => 2,
            'is_active' => '1',
            'description' => 'Updated description',
        ]);

        $response->assertRedirect(route('master.room-types.index'));
        $response->assertSessionHas('success');

        $type->refresh();
        $this->assertEquals('Standard Room Renovation', $type->name);
        $this->assertEquals(280000, $type->base_price);
        $this->assertEquals(17500, $type->meal_allowance);
    }

    public function test_can_delete_room_type_without_attached_rooms(): void
    {
        $type = RoomType::create([
            'name' => 'Tipe Kosong',
            'base_price' => 200000,
            'meal_allowance' => 10000,
            'max_occupants' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.room-types.destroy', $type));

        $response->assertRedirect(route('master.room-types.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('room_types', [
            'id' => $type->id,
        ]);
    }

    public function test_cannot_delete_room_type_with_attached_rooms(): void
    {
        $type = RoomType::where('name', 'Standard Room')->first();

        // Standard Room memiliki kamar 101, 102, 103 dari seeder
        $response = $this->actingAs($this->adminUser)->delete(route('master.room-types.destroy', $type));

        $response->assertRedirect(route('master.room-types.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('room_types', [
            'id' => $type->id,
        ]);
    }

    public function test_validation_fails_for_invalid_input(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.room-types.store'), [
            'name' => '',
            'base_price' => -100,
            'max_occupants' => 0,
        ]);

        $response->assertSessionHasErrors(['name', 'base_price', 'max_occupants']);
    }
}
