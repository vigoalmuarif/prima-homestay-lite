<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceTransaction;
use App\Models\ServiceTransactionItem;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterServiceTest extends TestCase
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

    public function test_can_render_master_services_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('master.services.index'));

        $response->assertOk();
        $response->assertSee('Katalog Produk & Jasa Layanan', false);
        $response->assertSee('Tambah Layanan Baru');
    }

    public function test_can_create_new_service(): void
    {
        $category = ServiceCategory::first();

        $response = $this->actingAs($this->adminUser)->post(route('master.services.store'), [
            'name' => 'Kopi Tubruk Robusta',
            'category_id' => $category->id,
            'item_type' => 'product',
            'price' => 15000,
            'cost_price' => 7000,
            'manage_stock' => '1',
            'stock' => 25,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master.services.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('services', [
            'name' => 'Kopi Tubruk Robusta',
            'category_id' => $category->id,
            'item_type' => 'product',
            'price' => 15000,
            'cost_price' => 7000,
            'manage_stock' => true,
            'stock' => 25,
            'is_active' => true,
        ]);
    }

    public function test_can_update_existing_service(): void
    {
        $service = Service::where('name', 'Nasi Goreng Spesial')->first();

        $response = $this->actingAs($this->adminUser)->put(route('master.services.update', $service), [
            'name' => 'Nasi Goreng Spesial + Telur',
            'category_id' => $service->category_id,
            'item_type' => 'product',
            'price' => 30000,
            'cost_price' => 18000,
            'manage_stock' => '0',
            'stock' => 0,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master.services.index'));
        $response->assertSessionHas('success');

        $service->refresh();
        $this->assertEquals('Nasi Goreng Spesial + Telur', $service->name);
        $this->assertEquals(30000, $service->price);
        $this->assertEquals(18000, $service->cost_price);
    }

    public function test_can_delete_service_without_transactions(): void
    {
        $category = ServiceCategory::first();
        $service = Service::create([
            'name' => 'Layanan Uji Coba',
            'category_id' => $category->id,
            'item_type' => 'service',
            'price' => 50000,
            'manage_stock' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.services.destroy', $service));

        $response->assertRedirect(route('master.services.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('services', [
            'id' => $service->id,
        ]);
    }

    public function test_cannot_delete_service_with_transactions(): void
    {
        $service = Service::where('name', 'Air Mineral Botol 600ml')->first();

        $trx = ServiceTransaction::create([
            'transaction_number' => 'SRV-20261116-0001',
            'transaction_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        ServiceTransactionItem::create([
            'service_transaction_id' => $trx->id,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'unit_price_snapshot' => $service->price,
            'quantity' => 2,
            'line_total' => $service->price * 2,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('master.services.destroy', $service));

        $response->assertRedirect(route('master.services.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
        ]);
    }

    public function test_validation_fails_for_invalid_service_input(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('master.services.store'), [
            'name' => '',
            'category_id' => 999999,
            'price' => -500,
        ]);

        $response->assertSessionHasErrors(['name', 'category_id', 'price']);
    }
}
