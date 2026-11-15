<?php

namespace App\Actions\Operations;

use App\Models\OperationalCategory;
use App\Models\OperationalTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordOperationalTransactionAction
{
    /**
     * Mencatat transaksi kas operasional baru (Pemasukan atau Pengeluaran).
     */
    public function execute(array $data, ?int $userId = null): OperationalTransaction
    {
        $category = OperationalCategory::find($data['category_id'] ?? null);
        if (! $category || ! $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori operasional yang dipilih tidak valid atau tidak aktif.',
            ]);
        }

        $type = $data['transaction_type'] ?? '';
        if (! in_array($type, ['income', 'expense'], true)) {
            throw ValidationException::withMessages([
                'transaction_type' => 'Tipe transaksi harus pemasukan (income) atau pengeluaran (expense).',
            ]);
        }

        // Pastikan kecocokan kategori dengan tipe transaksi
        if ($category->transaction_type !== 'both' && $category->transaction_type !== $type) {
            $expectedType = $category->transaction_type === 'income' ? 'Pemasukan' : 'Pengeluaran';
            throw ValidationException::withMessages([
                'category_id' => "Kategori '{$category->name}' hanya dapat digunakan untuk transaksi {$expectedType}.",
            ]);
        }

        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus lebih besar dari Rp 0.',
            ]);
        }

        return DB::transaction(function () use ($data, $category, $type, $amount, $userId) {
            $trxDate = isset($data['transaction_date'])
                ? Carbon::parse($data['transaction_date'], 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            // Generate nomor transaksi unik: OPT-YYYYMMDD-XXXX
            $prefix = 'OPT-' . $trxDate->format('Ymd') . '-';
            $lastTrx = OperationalTransaction::where('transaction_number', 'like', "{$prefix}%")
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $nextSeq = 1;
            if ($lastTrx && preg_match('/-(\d+)$/', $lastTrx->transaction_number, $matches)) {
                $nextSeq = ((int) $matches[1]) + 1;
            }
            $transactionNumber = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            return OperationalTransaction::create([
                'transaction_number' => $transactionNumber,
                'category_id' => $category->id,
                'transaction_type' => $type,
                'transaction_date' => $trxDate->toDateString(),
                'amount' => $amount,
                'description' => $data['description'] ?? '',
                'attachment_path' => $data['attachment_path'] ?? null,
                'status' => 'completed',
                'created_by' => $userId,
            ]);
        });
    }
}
