<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\OperationalCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationalCategoryController extends Controller
{
    /**
     * Menampilkan daftar kategori kas operasional.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('master.operations.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat kategori kas operasional.');
        }

        $search = $request->input('search');
        $transactionType = $request->input('transaction_type');
        $status = $request->input('status');

        $query = OperationalCategory::withCount('transactions')->orderBy('name');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($transactionType) {
            $query->where('transaction_type', $transactionType);
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === '1');
        }

        $categories = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => OperationalCategory::count(),
            'expense' => OperationalCategory::where('transaction_type', 'expense')->count(),
            'income' => OperationalCategory::where('transaction_type', 'income')->count(),
            'both' => OperationalCategory::where('transaction_type', 'both')->count(),
            'active' => OperationalCategory::where('is_active', true)->count(),
            'inactive' => OperationalCategory::where('is_active', false)->count(),
        ];

        return view('pages.master.operational-categories.index', compact('categories', 'search', 'transactionType', 'status', 'stats'));
    }

    /**
     * Menambahkan kategori kas operasional baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.operations.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah kategori kas.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:operational_categories,name'],
            'transaction_type' => ['required', 'in:expense,income,both'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama kategori kas wajib diisi.',
            'name.unique' => 'Nama kategori kas sudah terdaftar.',
            'name.max' => 'Nama kategori kas maksimal 100 karakter.',
            'transaction_type.required' => 'Pilih peruntukan jenis transaksi.',
            'transaction_type.in' => 'Jenis transaksi tidak valid.',
            'is_active.required' => 'Pilih status keaktifan kategori.',
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];

        $category = OperationalCategory::create($validated);

        return redirect()->route('master.operational-categories.index')
            ->with('success', "Kategori kas '{$category->name}' berhasil ditambahkan.");
    }

    /**
     * Memperbarui kategori kas operasional.
     */
    public function update(Request $request, OperationalCategory $operationalCategory): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.operations.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui kategori kas.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('operational_categories', 'name')->ignore($operationalCategory->id),
            ],
            'transaction_type' => ['required', 'in:expense,income,both'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama kategori kas wajib diisi.',
            'name.unique' => 'Nama kategori kas sudah terdaftar.',
            'name.max' => 'Nama kategori kas maksimal 100 karakter.',
            'transaction_type.required' => 'Pilih peruntukan jenis transaksi.',
            'transaction_type.in' => 'Jenis transaksi tidak valid.',
            'is_active.required' => 'Pilih status keaktifan kategori.',
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];

        $operationalCategory->update($validated);

        return redirect()->route('master.operational-categories.index')
            ->with('success', "Kategori kas '{$operationalCategory->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus kategori kas jika belum ada transaksi terkait.
     */
    public function destroy(OperationalCategory $operationalCategory): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.operations.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus kategori kas.');
        }

        if ($operationalCategory->transactions()->exists()) {
            $count = $operationalCategory->transactions()->count();

            return redirect()->route('master.operational-categories.index')
                ->with('error', "Kategori kas '{$operationalCategory->name}' tidak dapat dihapus karena masih memuat {$count} transaksi operasional terkait. Nonaktifkan kategori jika tidak digunakan lagi.");
        }

        $name = $operationalCategory->name;
        $operationalCategory->delete();

        return redirect()->route('master.operational-categories.index')
            ->with('success', "Kategori kas '{$name}' berhasil dihapus.");
    }
}
