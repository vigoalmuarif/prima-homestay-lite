<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /**
     * Menampilkan katalog produk & jasa layanan homestay.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('master.services.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat katalog layanan.');
        }

        $categoryId = $request->input('category_id');
        $itemType = $request->input('item_type');

        $query = Service::with('category')
            ->withCount(['transactionItems', 'stockMovements'])
            ->orderBy('category_id')
            ->orderBy('name');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($itemType) {
            $query->where('item_type', $itemType);
        }

        $services = $query->paginate(20)->withQueryString();
        $categories = ServiceCategory::where('is_active', true)->orderBy('name')->get();

        return view('pages.master.services.index', compact('services', 'categories', 'categoryId', 'itemType'));
    }

    /**
     * Menambahkan produk/jasa layanan baru ke katalog.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.services.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah layanan.');
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'string', 'in:product,service'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'manage_stock' => ['required', 'in:0,1'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'category_id.required' => 'Pilih kategori layanan.',
            'category_id.exists' => 'Kategori layanan yang dipilih tidak valid.',
            'name.required' => 'Nama produk / jasa layanan wajib diisi.',
            'item_type.required' => 'Pilih jenis item (Produk Fisik atau Jasa).',
            'item_type.in' => 'Jenis item tidak valid.',
            'price.required' => 'Harga jual wajib diisi.',
            'price.min' => 'Harga jual tidak boleh negatif.',
            'cost_price.min' => 'Harga modal tidak boleh negatif.',
            'manage_stock.required' => 'Tentukan apakah stok barang dikelola.',
            'stock.min' => 'Jumlah stok awal tidak boleh negatif.',
            'is_active.required' => 'Pilih status keaktifan layanan.',
        ]);

        $validated['price'] = (int) $validated['price'];
        $validated['cost_price'] = isset($validated['cost_price']) && $validated['cost_price'] !== '' ? (int) $validated['cost_price'] : null;
        $validated['manage_stock'] = (bool) $validated['manage_stock'];
        $validated['stock'] = $validated['manage_stock'] ? (int) ($validated['stock'] ?? 0) : 0;
        $validated['is_active'] = (bool) $validated['is_active'];

        $service = Service::create($validated);

        return redirect()->route('master.services.index')
            ->with('success', "Layanan '{$service->name}' berhasil ditambahkan ke katalog.");
    }

    /**
     * Memperbarui data produk/jasa layanan.
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.services.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah layanan.');
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'string', 'in:product,service'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'manage_stock' => ['required', 'in:0,1'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'category_id.required' => 'Pilih kategori layanan.',
            'category_id.exists' => 'Kategori layanan yang dipilih tidak valid.',
            'name.required' => 'Nama produk / jasa layanan wajib diisi.',
            'item_type.required' => 'Pilih jenis item (Produk Fisik atau Jasa).',
            'item_type.in' => 'Jenis item tidak valid.',
            'price.required' => 'Harga jual wajib diisi.',
            'price.min' => 'Harga jual tidak boleh negatif.',
            'cost_price.min' => 'Harga modal tidak boleh negatif.',
            'manage_stock.required' => 'Tentukan apakah stok barang dikelola.',
            'stock.min' => 'Jumlah stok tidak boleh negatif.',
            'is_active.required' => 'Pilih status keaktifan layanan.',
        ]);

        $validated['price'] = (int) $validated['price'];
        $validated['cost_price'] = isset($validated['cost_price']) && $validated['cost_price'] !== '' ? (int) $validated['cost_price'] : null;
        $validated['manage_stock'] = (bool) $validated['manage_stock'];
        $validated['stock'] = $validated['manage_stock'] ? (int) ($validated['stock'] ?? 0) : 0;
        $validated['is_active'] = (bool) $validated['is_active'];

        $service->update($validated);

        return redirect()->route('master.services.index')
            ->with('success', "Data layanan '{$service->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus layanan jika belum pernah memiliki transaksi atau mutasi stok.
     */
    public function destroy(Service $service): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.services.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus layanan.');
        }

        if ($service->transactionItems()->exists() || $service->stockMovements()->exists()) {
            return redirect()->route('master.services.index')
                ->with('error', "Layanan '{$service->name}' tidak dapat dihapus karena sudah memiliki riwayat pemesanan atau mutasi stok.");
        }

        $name = $service->name;
        $service->delete();

        return redirect()->route('master.services.index')
            ->with('success', "Layanan '{$name}' berhasil dihapus dari katalog.");
    }
}
