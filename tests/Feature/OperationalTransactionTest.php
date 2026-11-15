<?php

namespace Tests\Feature;

use App\Models\OperationalCategory;
use App\Models\OperationalTransaction;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $frontDeskUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminUser = User::factory()->create();
        $this->adminUser->assignRole('Admin');

        $this->frontDeskUser = User::factory()->create();
        $this->frontDeskUser->assignRole('Front Desk');
    }

    public function test_can_render_cash_operations_index_page(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('operations.cash.index'));

        $response->assertOk();
        $response->assertSee('Kas Operasional');
        $response->assertSee('Saldo Kas Bersih');
    }

    public function test_can_record_operational_income_transaction(): void
    {
        $incomeCategory = OperationalCategory::where('transaction_type', 'income')->first();

        $response = $this->actingAs($this->adminUser)->post(route('operations.cash.store'), [
            'transaction_type' => 'income',
            'category_id' => $incomeCategory->id,
            'transaction_date' => now()->toDateString(),
            'amount' => 500000,
            'description' => 'Pendapatan sewa aula homestay untuk acara reuni.',
        ]);

        $response->assertRedirect(route('operations.cash.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('operational_transactions', [
            'category_id' => $incomeCategory->id,
            'transaction_type' => 'income',
            'amount' => 500000,
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        $tx = OperationalTransaction::latest('id')->first();
        $this->assertStringStartsWith('OPT-' . now()->format('Ymd') . '-', $tx->transaction_number);
    }

    public function test_can_record_operational_expense_with_attachment(): void
    {
        Storage::fake('public');
        $expenseCategory = OperationalCategory::where('transaction_type', 'expense')->first();
        $file = UploadedFile::fake()->create('struk_listrik.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->adminUser)->post(route('operations.cash.store'), [
            'transaction_type' => 'expense',
            'category_id' => $expenseCategory->id,
            'transaction_date' => now()->toDateString(),
            'amount' => 350000,
            'description' => 'Pembayaran tagihan listrik PLN bulan berjalan.',
            'attachment' => $file,
        ]);

        $response->assertRedirect(route('operations.cash.index'));
        $response->assertSessionHas('success');

        $tx = OperationalTransaction::latest('id')->first();
        $this->assertNotNull($tx->attachment_path);
        Storage::disk('public')->assertExists($tx->attachment_path);
    }

    public function test_rejects_category_type_mismatch(): void
    {
        $expenseCategory = OperationalCategory::where('transaction_type', 'expense')->first();

        // Mencoba mencatat pemasukan (income) menggunakan kategori pengeluaran (expense)
        $response = $this->actingAs($this->adminUser)->from(route('operations.cash.index'))->post(route('operations.cash.store'), [
            'transaction_type' => 'income',
            'category_id' => $expenseCategory->id,
            'transaction_date' => now()->toDateString(),
            'amount' => 100000,
            'description' => 'Mencoba input yang tidak sesuai jenis.',
        ]);

        $response->assertRedirect(route('operations.cash.index'));
        $response->assertSessionHasErrors('category_id');
    }

    public function test_can_void_operational_transaction(): void
    {
        $expenseCategory = OperationalCategory::where('transaction_type', 'expense')->first();

        $tx = OperationalTransaction::create([
            'transaction_number' => 'OPT-20261115-0099',
            'category_id' => $expenseCategory->id,
            'transaction_type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'amount' => 200000,
            'description' => 'Salah catat biaya.',
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('operations.cash.void', $tx), [
            'void_reason' => 'Salah input nominal dan salah kategori pengeluaran.',
        ]);

        $response->assertRedirect(route('operations.cash.index'));
        $response->assertSessionHas('info');

        $tx->refresh();
        $this->assertEquals('voided', $tx->status);
        $this->assertEquals('Salah input nominal dan salah kategori pengeluaran.', $tx->void_reason);
        $this->assertNotNull($tx->voided_at);
        $this->assertEquals($this->adminUser->id, $tx->voided_by);
    }

    public function test_voided_transaction_is_excluded_from_active_cash_summary(): void
    {
        $expenseCategory = OperationalCategory::where('transaction_type', 'expense')->first();
        $incomeCategory = OperationalCategory::where('transaction_type', 'income')->first();

        // 1 Active Income: 1.000.000
        OperationalTransaction::create([
            'transaction_number' => 'OPT-20261115-0001',
            'category_id' => $incomeCategory->id,
            'transaction_type' => 'income',
            'transaction_date' => now()->toDateString(),
            'amount' => 1000000,
            'description' => 'Sewa aula',
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        // 1 Active Expense: 300.000
        OperationalTransaction::create([
            'transaction_number' => 'OPT-20261115-0002',
            'category_id' => $expenseCategory->id,
            'transaction_type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'amount' => 300000,
            'description' => 'Beli sabun & deterjen',
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        // 1 Voided Expense: 500.000 (tidak boleh mengurangi saldo aktif)
        OperationalTransaction::create([
            'transaction_number' => 'OPT-20261115-0003',
            'category_id' => $expenseCategory->id,
            'transaction_type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'amount' => 500000,
            'description' => 'Nota voided',
            'status' => 'voided',
            'void_reason' => 'Kuitansi ganda',
            'created_by' => $this->adminUser->id,
            'voided_by' => $this->adminUser->id,
            'voided_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('operations.cash.index'));

        $response->assertOk();
        // Total Pemasukan: Rp 1.000.000
        $response->assertSee('1.000.000');
        // Total Pengeluaran Aktif: Rp 300.000 (bukan 800.000)
        $response->assertSee('300.000');
        // Saldo Kas Bersih: Rp 700.000
        $response->assertSee('700.000');
    }

    public function test_filter_by_transaction_type_and_category(): void
    {
        $expenseCategory = OperationalCategory::where('transaction_type', 'expense')->first();
        $incomeCategory = OperationalCategory::where('transaction_type', 'income')->first();

        OperationalTransaction::create([
            'transaction_number' => 'OPT-20261115-0001',
            'category_id' => $incomeCategory->id,
            'transaction_type' => 'income',
            'transaction_date' => now()->toDateString(),
            'amount' => 1000000,
            'description' => 'Pemasukan Aula Reuni',
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        OperationalTransaction::create([
            'transaction_number' => 'OPT-20261115-0002',
            'category_id' => $expenseCategory->id,
            'transaction_type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'amount' => 250000,
            'description' => 'Beli Alat Kebersihan',
            'status' => 'completed',
            'created_by' => $this->adminUser->id,
        ]);

        // Filter income only
        $response = $this->actingAs($this->adminUser)->get(route('operations.cash.index', ['transaction_type' => 'income']));
        $response->assertOk();
        $response->assertSee('Pemasukan Aula Reuni');
        $response->assertDontSee('Beli Alat Kebersihan');

        // Filter expense only
        $responseExpense = $this->actingAs($this->adminUser)->get(route('operations.cash.index', ['transaction_type' => 'expense']));
        $responseExpense->assertOk();
        $responseExpense->assertSee('Beli Alat Kebersihan');
        $responseExpense->assertDontSee('Pemasukan Aula Reuni');
    }
}
