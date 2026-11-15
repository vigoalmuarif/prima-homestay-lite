<?php

namespace App\Actions\Operations;

use App\Models\OperationalTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoidOperationalTransactionAction
{
    /**
     * Membatalkan transaksi kas operasional (Void) dengan mencatat alasan dan audit user.
     */
    public function execute(OperationalTransaction $transaction, string $reason, ?int $userId = null): OperationalTransaction
    {
        if ($transaction->isVoided()) {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi kas ini sudah dibatalkan sebelumnya.',
            ]);
        }

        $trimmedReason = trim($reason);
        if (empty($trimmedReason)) {
            throw ValidationException::withMessages([
                'void_reason' => 'Alasan pembatalan (void) wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $trimmedReason, $userId) {
            $now = Carbon::now('Asia/Jakarta');

            $transaction->update([
                'status' => 'voided',
                'voided_by' => $userId,
                'voided_at' => $now,
                'void_reason' => $trimmedReason,
            ]);

            return $transaction->fresh(['category', 'creator', 'voider']);
        });
    }
}
