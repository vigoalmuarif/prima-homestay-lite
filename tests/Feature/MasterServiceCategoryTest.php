<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterServiceCategoryTest extends TestCase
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

    public function test_can_render_master_service_categories_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('master.service-categories.index'));

        $response->assertOk();
        $response->assertSee('Kategori Layanan');
        $response->assertSee('Tambah Kategori Baru');
    }

    public function test_can_create_new_service_category(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.service-categories.store'), [
            'name' => 'Paket Wisata & Tour Guide',
            'description' => 'Layanan paket wisata lokal dan pemandu tur keliling desa.',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master.service-categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('service_categories', [
            'name' => 'Paket Wisata & Tour Guide',
            'description' => 'Layanan paket wisata lokal dan pemandu tur keliling desa.',
            'is_active' => true,
        ]);
    }

    public function test_can_update_existing_service_category(): void
    {
        $category = ServiceCategory::where('name', 'Food & Beverage')->first();

        $response = $this->actingAs($this->adminUser)->put(route('master.service-categories.update', $category), [
            'name' => 'F&B dan Resto Homestay',
            'description' => 'Menu hidangan sarapan, makan siang, makan malam, dan kudapan.',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master.service-categories.index'));
        $response->assertSessionHas('success');

        $category->refresh();
        $this->assertEquals('F&B dan Resto Homestay', $category->name);
        $this->assertEquals('Menu hidangan sarapan, makan siang, makan malam, dan kudapan.', $category->description);
    }

    public function test_can_delete_service_category_without_services(): void
    {
        $category = ServiceCategory::create([
            'name' => 'Kategori Sementara Kosong',
            'description' => 'Tidak ada item produk',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.service-categories.destroy', $category));

        $response->assertRedirect(route('master.service-categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('service_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_cannot_delete_service_category_with_services(): void
    {
        $category = ServiceCategory::where('name', 'Food & Beverage')->first();

        // Pastikan category memiliki setidaknya 1 service
        Service::create([
            'category_id' => $category->id,
            'name' => 'Item Layanan Uji',
            'item_type' => 'product',
            'price' => 20000,
            'manage_stock' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.service-categories.destroy', $category));

        $response->assertRedirect(route('master.service-categories.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('service_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_validation_fails_for_invalid_service_category_input(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.service-categories.store'), [
            'name' => '',
            'is_active' => 'invalid_status',
        ]);

        $response->assertSessionHasErrors(['name', 'is_active']);
    }

    public function test_validation_fails_for_duplicate_service_category_name(): void
    {
        $existing = ServiceCategory::first();

        $response = $this->actingAs($this->adminUser)->post(route('master.service-categories.store'), [
            'name' => $existing->name,
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['name']);
    }
}
