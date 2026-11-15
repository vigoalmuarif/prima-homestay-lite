<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invoice;
use App\Models\OperationalCategory;
use App\Models\OperationalTransaction;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $guestUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole('Admin');

        $this->guestUser = User::factory()->create();
        // guestUser has no roles/permissions
    }

    public function test_can_render_dashboard_index_successfully(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Operasional Homestay');
        $response->assertSee('Papan Status Kamar Homestay');
        $response->assertSee('Okupansi Kamar');
        $response->assertSee('Kedatangan Hari Ini');
        $response->assertSee('Kepulangan Hari Ini');
    }

    public function test_shows_room_occupancy_metrics(): void
    {
        $room = Room::first();
        $guest = Guest::first();

        // Buat reservasi aktif sedang menginap (checked_in)
        $reservation = Reservation::create([
            'reservation_number' => 'RES-DASH-001',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->subDay()->toDateTimeString(),
            'check_out_date' => now()->addDay()->toDateTimeString(),
            'status' => 'checked_in',
        ]);

        ReservationRoom::create([
            'reservation_id' => $reservation->id,
            'room_id' => $room->id,
            'check_in_date' => now()->subDay()->toDateTimeString(),
            'check_out_date' => now()->addDay()->toDateTimeString(),
            'guest_count' => 2,
            'room_type_name_snapshot' => $room->roomType->name,
            'room_price_snapshot' => $room->roomType->base_price,
            'meal_allowance_per_person_snapshot' => 25000,
            'max_occupants_snapshot' => 2,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Occupied');
        $response->assertSee($guest->name);
    }

    public function test_shows_today_arrivals_and_departures(): void
    {
        $guest = Guest::first();
        $room = Room::first();

        // Kedatangan hari ini
        $arrival = Reservation::create([
            'reservation_number' => 'RES-ARR-TODAY',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->startOfDay()->addHours(14)->toDateTimeString(),
            'check_out_date' => now()->addDays(2)->toDateTimeString(),
            'status' => 'confirmed',
        ]);

        ReservationRoom::create([
            'reservation_id' => $arrival->id,
            'room_id' => $room->id,
            'check_in_date' => $arrival->check_in_date,
            'check_out_date' => $arrival->check_out_date,
            'guest_count' => 1,
            'room_type_name_snapshot' => $room->roomType->name,
            'room_price_snapshot' => $room->roomType->base_price,
            'meal_allowance_per_person_snapshot' => 25000,
            'max_occupants_snapshot' => 2,
        ]);

        // Kepulangan hari ini
        $departure = Reservation::create([
            'reservation_number' => 'RES-DEP-TODAY',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->subDays(2)->toDateTimeString(),
            'check_out_date' => now()->startOfDay()->addHours(12)->toDateTimeString(),
            'status' => 'checked_in',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('RES-ARR-TODAY');
        $response->assertSee('RES-DEP-TODAY');
    }

    public function test_shows_financial_and_outstanding_metrics(): void
    {
        $guest = Guest::first();

        $reservation = Reservation::create([
            'reservation_number' => 'RES-FIN-001',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->toDateTimeString(),
            'check_out_date' => now()->addDays(2)->toDateTimeString(),
            'status' => 'confirmed',
        ]);

        // Invoice dengan piutang belum lunas
        $invoice = Invoice::create([
            'invoice_number' => 'INV-20261116-0001',
            'reservation_id' => $reservation->id,
            'subtotal' => 500000,
            'grand_total' => 500000,
            'paid_amount' => 200000,
            'status' => 'partially_paid',
            'invoice_date' => now()->toDateString(),
        ]);

        // Pengeluaran operasional
        $opsCat = OperationalCategory::firstOrCreate(
            ['name' => 'Operasional Kantor'],
            ['category_type' => 'expense', 'is_active' => true]
        );

        OperationalTransaction::create([
            'transaction_number' => 'OPS-20261116-0001',
            'category_id' => $opsCat->id,
            'transaction_type' => 'expense',
            'amount' => 150000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Beli perlengkapan kebersihan',
            'created_by' => $this->adminUser->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Rp 300.000'); // Sisa piutang
        $response->assertSee('Rp 150.000'); // Pengeluaran
    }

    public function test_unauthorized_user_cannot_access_dashboard(): void
    {
        $response = $this->actingAs($this->guestUser)->get(route('dashboard'));

        $response->assertForbidden();
    }
}
