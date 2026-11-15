<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterGuestTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole('Admin');

        $this->staffUser = User::factory()->create();
    }

    public function test_can_render_master_guests_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('master.guests.index'));

        $response->assertOk();
        $response->assertSee('Buku Tamu Homestay');
        $response->assertSee('Tambah Tamu Baru');
    }

    public function test_can_create_new_guest_via_form(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.guests.store'), [
            'name' => 'Siti Aminah',
            'phone' => '081298765432',
            'email' => 'siti.aminah@example.com',
            'identity_type' => 'KTP',
            'identity_number' => '3201024508900002',
            'address' => 'Jl. Dago No. 12, Bandung',
            'notes' => 'Tamu VIP referensi Owner',
        ]);

        $response->assertRedirect(route('master.guests.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('guests', [
            'name' => 'Siti Aminah',
            'phone' => '081298765432',
            'email' => 'siti.aminah@example.com',
            'identity_type' => 'KTP',
            'identity_number' => '3201024508900002',
        ]);
    }

    public function test_can_update_existing_guest(): void
    {
        $guest = Guest::create([
            'name' => 'Rian Hidayat',
            'phone' => '087811223344',
            'identity_type' => 'SIM',
            'identity_number' => 'SIM-998877',
        ]);

        $response = $this->actingAs($this->adminUser)->put(route('master.guests.update', $guest), [
            'name' => 'Rian Hidayat Updated',
            'phone' => '087899998888',
            'email' => 'rian.updated@example.com',
            'identity_type' => 'Passport',
            'identity_number' => 'PASS-123456',
            'address' => 'Surabaya, Jawa Timur',
            'notes' => 'Updated notes',
        ]);

        $response->assertRedirect(route('master.guests.index'));
        $response->assertSessionHas('success');

        $guest->refresh();
        $this->assertEquals('Rian Hidayat Updated', $guest->name);
        $this->assertEquals('087899998888', $guest->phone);
        $this->assertEquals('rian.updated@example.com', $guest->email);
        $this->assertEquals('Passport', $guest->identity_type);
    }

    public function test_can_delete_guest_without_reservations(): void
    {
        $guest = Guest::create([
            'name' => 'Tamu Sementara',
            'phone' => '085512345678',
            'identity_type' => 'KTP',
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.guests.destroy', $guest));

        $response->assertRedirect(route('master.guests.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('guests', [
            'id' => $guest->id,
        ]);
    }

    public function test_cannot_delete_guest_with_reservations(): void
    {
        $guest = Guest::create([
            'name' => 'Tamu Berreservasi',
            'phone' => '085588889999',
            'identity_type' => 'KTP',
        ]);

        // Hubungkan tamu dengan reservasi
        Reservation::create([
            'reservation_number' => 'RSV-20261115-9999',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->startOfDay(),
            'check_out_date' => now()->addDays(2)->endOfDay(),
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.guests.destroy', $guest));

        $response->assertRedirect(route('master.guests.index'));
        $response->assertSessionHas('error');

        // Pastikan tamu tidak terhapus
        $this->assertDatabaseHas('guests', [
            'id' => $guest->id,
        ]);
    }

    public function test_validation_fails_for_invalid_guest_input(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.guests.store'), [
            'name' => '',
            'phone' => '',
            'identity_type' => 'INVALID_TYPE',
        ]);

        $response->assertSessionHasErrors(['name', 'phone', 'identity_type']);
    }
}
