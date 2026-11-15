<?php

namespace App\Actions\Services;

use App\Models\Service;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustStockAction
{
    /**
     * Menyesuaikan stok produk secara manual (stok opname, penerimaan barang, atau koreksi barang rusak).
     */
    public function execute(Service $service, int $newStock, string $reason, string $movementType = 'adjustment', ?int $userId = null): Service
    {
        if (! $service->manage_stock) {
            throw ValidationException::withMessages([
                'manage_stock' => "Layanan '{$service->name}' tidak mengaktifkan fitur lacak stok.",
            ]);
        }

        if ($newStock < 0) {
            throw ValidationException::withMessages([
                'stock' => 'Stok fisik tidak boleh bernilai negatif.',
            ]);
        }

        $reason = trim($reason);
        if (empty($reason)) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penyesuaian stok wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($service, $newStock, $reason, $movementType, $userId) {
            $lockedService = Service::lockForUpdate()->findOrFail($service->id);

            $stockBefore = $lockedService->stock;
            $stockAfter = $newStock;
            $diff = $stockAfter - $stockBefore;

            $lockedService->update(['stock' => $stockAfter]);

            StockMovement::create([
                'service_id' => $lockedService->id,
                'movement_type' => $movementType,
                'quantity' => $diff,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'movement_date' => Carbon::now('Asia/Jakarta'),
                'reason' => $reason,
                'created_by' => $userId,
            ]);

            return $lockedService->fresh(['stockMovements']);
        });
    }
}
