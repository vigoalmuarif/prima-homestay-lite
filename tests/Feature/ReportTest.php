<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Guest;
use App\Models\Invoice;
use App\Models\OperationalCategory;
use App\Models\OperationalTransaction;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceTransaction;
use App\Models\ServiceTransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('reports.view');
        Permission::findOrCreate('reports.financial');

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('reports.view');
        $this->user->givePermissionTo('reports.financial');
    }

    public function test_can_render_occupancy_report_view_and_export_excel(): void
    {
        $roomType = RoomType::create([
            'name' => 'Deluxe Room',
            'base_price' => 350000,
            'meal_allowance' => 50000,
            'max_occupants' => 2,
        ]);

        $room = Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'operational_status' => 'occupied',
        ]);

        $guest = Guest::create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        $reservation = Reservation::create([
            'reservation_number' => 'RSV-RPT-001',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->startOfMonth()->toDateTimeString(),
            'check_out_date' => now()->startOfMonth()->addDays(2)->toDateTimeString(),
            'status' => 'checked_in',
        ]);

        ReservationRoom::create([
            'reservation_id' => $reservation->id,
            'room_id' => $room->id,
            'check_in_date' => $reservation->check_in_date,
            'check_out_date' => $reservation->check_out_date,
            'guest_count' => 2,
            'room_type_name_snapshot' => $roomType->name,
            'room_price_snapshot' => 350000,
            'meal_allowance_per_person_snapshot' => 50000,
            'max_occupants_snapshot' => 2,
        ]);

        // 1. Render View
        $response = $this->actingAs($this->user)->get(route('reports.occupancy'));
        $response->assertStatus(200);
        $response->assertSee('Laporan Tingkat Okupansi');
        $response->assertSee('Kamar 101');

        // 2. Export Excel
        $excelResponse = $this->actingAs($this->user)->get(route('reports.occupancy', ['export' => 'excel']));
        $excelResponse->assertStatus(200);
        $this->assertTrue(
            str_contains($excelResponse->headers->get('content-disposition'), '.xlsx')
        );
    }

    public function test_can_render_financial_report_view_and_export_excel(): void
    {
        $guest = Guest::create(['name' => 'Andi Wijaya', 'phone' => '0811111111']);
        $reservation = Reservation::create([
            'reservation_number' => 'RSV-RPT-002',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'status' => 'checked_in',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-RPT-001',
            'reservation_id' => $reservation->id,
            'invoice_date' => now()->toDateString(),
            'subtotal' => 700000,
            'grand_total' => 700000,
            'paid_amount' => 700000,
            'status' => InvoiceStatus::PAID,
        ]);

        $paymentMethod = PaymentMethod::create(['name' => 'Transfer BCA', 'is_active' => true]);

        Payment::create([
            'payment_number' => 'PAY-RPT-001',
            'invoice_id' => $invoice->id,
            'payment_method_id' => $paymentMethod->id,
            'amount' => 700000,
            'paid_at' => now(),
            'status' => 'completed',
        ]);

        $category = OperationalCategory::create([
            'name' => 'Listrik PLN',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        OperationalTransaction::create([
            'category_id' => $category->id,
            'transaction_number' => 'OP-RPT-001',
            'transaction_type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'amount' => 150000,
            'description' => 'Token Listrik Utama',
        ]);

        // 1. Render View
        $response = $this->actingAs($this->user)->get(route('reports.financial'));
        $response->assertStatus(200);
        $response->assertSee('Laporan Arus Kas');
        $response->assertSee('Pembayaran Tamu (Transfer BCA)');
        $response->assertSee('Token Listrik Utama');

        // 2. Export Excel
        $excelResponse = $this->actingAs($this->user)->get(route('reports.financial', ['export' => 'excel']));
        $excelResponse->assertStatus(200);
        $this->assertTrue(
            str_contains($excelResponse->headers->get('content-disposition'), '.xlsx')
        );
    }

    public function test_can_render_invoice_report_view_and_export_excel(): void
    {
        $guest = Guest::create(['name' => 'Rina Melati', 'phone' => '0822222222']);
        $reservation = Reservation::create([
            'reservation_number' => 'RSV-RPT-003',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'status' => 'confirmed',
        ]);

        Invoice::create([
            'invoice_number' => 'INV-RPT-002',
            'reservation_id' => $reservation->id,
            'invoice_date' => now()->toDateString(),
            'subtotal' => 500000,
            'grand_total' => 500000,
            'paid_amount' => 200000,
            'status' => InvoiceStatus::PARTIALLY_PAID,
        ]);

        // 1. Render View
        $response = $this->actingAs($this->user)->get(route('reports.invoices'));
        $response->assertStatus(200);
        $response->assertSee('Laporan Tagihan');
        $response->assertSee('INV-RPT-002');
        $response->assertSee('Rina Melati');

        // 2. Export Excel
        $excelResponse = $this->actingAs($this->user)->get(route('reports.invoices', ['export' => 'excel']));
        $excelResponse->assertStatus(200);
        $this->assertTrue(
            str_contains($excelResponse->headers->get('content-disposition'), '.xlsx')
        );
    }

    public function test_can_render_operations_report_view_and_export_excel(): void
    {
        $category = ServiceCategory::create(['name' => 'Makanan & Minuman']);
        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Nasi Goreng Spesial',
            'price' => 30000,
        ]);

        $tx = ServiceTransaction::create([
            'transaction_number' => 'SRV-RPT-001',
            'transaction_date' => now(),
            'status' => 'completed',
            'total_amount' => 60000,
        ]);

        ServiceTransactionItem::create([
            'service_transaction_id' => $tx->id,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'unit_price_snapshot' => 30000,
            'quantity' => 2,
            'line_total' => 60000,
        ]);

        // 1. Render View
        $response = $this->actingAs($this->user)->get(route('reports.operations'));
        $response->assertStatus(200);
        $response->assertSee('Laporan Konsumsi Layanan');
        $response->assertSee('Nasi Goreng Spesial');

        // 2. Export Excel
        $excelResponse = $this->actingAs($this->user)->get(route('reports.operations', ['export' => 'excel']));
        $excelResponse->assertStatus(200);
        $this->assertTrue(
            str_contains($excelResponse->headers->get('content-disposition'), '.xlsx')
        );
    }

    public function test_unauthorized_user_cannot_view_reports(): void
    {
        $unauthorizedUser = User::factory()->create();

        $response = $this->actingAs($unauthorizedUser)->get(route('reports.occupancy'));
        $response->assertStatus(403);
    }
}
