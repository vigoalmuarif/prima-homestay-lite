<?php

namespace App\Http\Controllers;

use App\Actions\Services\CancelServiceTransactionAction;
use App\Actions\Services\CreateServiceTransactionAction;
use App\Http\Requests\Services\StoreServiceTransactionRequest;
use App\Models\Service;
use App\Models\ServiceTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceTransactionController extends Controller
{
    /**
     * Menyimpan transaksi pesanan layanan atau penjualan produk baru.
     */
    public function store(StoreServiceTransactionRequest $request, CreateServiceTransactionAction $action): RedirectResponse
    {
        try {
            $data = $request->validated();
            $transaction = $action->execute($data, $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $redirect = $request->input('reservation_id')
                ? redirect()->route('reservations.show', $request->input('reservation_id'))
                : redirect()->back();

            return $redirect->with('error', $e->validator->errors()->first());
        }

        $redirect = $transaction->reservation_id
            ? redirect()->route('reservations.show', $transaction->reservation_id)
            : redirect()->back();

        return $redirect->with('success', "Pesanan layanan #{$transaction->transaction_number} berhasil dicatat (Total: Rp " . number_format($transaction->total_amount, 0, ',', '.') . ").");
    }

    /**
     * Membatalkan transaksi layanan dan mengembalikan stok fisik secara otomatis.
     */
    public function cancel(Request $request, ServiceTransaction $transaction, CancelServiceTransactionAction $action): RedirectResponse
    {
        $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $action->execute($transaction, $request->input('cancellation_reason'), $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->back()->with('info', "Transaksi #{$transaction->transaction_number} telah dibatalkan.");
    }

    /**
     * Mengambil katalog layanan & produk aktif beserta ketersediaan stok fisik untuk Select2 AJAX / modal.
     */
    public function getCatalog(Request $request): JsonResponse
    {
        $query = Service::with('category')
            ->where('is_active', true)
            ->whereDoesntHave('category', function ($cat) {
                $cat->where('name', 'like', '%Sewa Kendaraan%');
            });

        if ($q = $request->input('q') ?? $request->input('search')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhereHas('category', function ($cat) use ($q) {
                        $cat->where('name', 'like', "%{$q}%");
                    });
            });
        }

        $services = $query->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $results = $services->map(fn ($s) => [
            'id' => $s->id,
            'text' => $s->name . ' (' . ($s->category?->name ?? 'Layanan') . ') — Rp ' . number_format($s->price, 0, ',', '.') . ($s->manage_stock ? " [Stok: {$s->stock}]" : ''),
            'name' => $s->name,
            'category_name' => $s->category?->name,
            'item_type' => $s->item_type,
            'price' => (int) $s->price,
            'formatted_price' => 'Rp ' . number_format($s->price, 0, ',', '.'),
            'manage_stock' => (bool) $s->manage_stock,
            'stock' => (int) $s->stock,
            'is_in_stock' => ! $s->manage_stock || $s->stock > 0,
            'disabled' => $s->manage_stock && $s->stock <= 0,
        ]);

        return response()->json([
            'success' => true,
            'results' => $results,
            'services' => $results,
        ]);
    }
}
