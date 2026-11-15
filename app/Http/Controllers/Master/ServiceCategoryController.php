<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceCategoryController extends Controller
{
    /**
     * Menampilkan daftar kategori layanan.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('master.services.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat kategori layanan.');
        }

        $search = $request->input('search');
        $status = $request->input('status');

        $query = ServiceCategory::withCount('services')
            ->orderBy('name');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === '1');
        }

        $categories = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => ServiceCategory::count(),
            'active' => ServiceCategory::where('is_active', true)->count(),
            'inactive' => ServiceCategory::where('is_active', false)->count(),
        ];

        return view('pages.master.service-categories.index', compact('categories', 'search', 'status', 'stats'));
    }

    /**
     * Menambahkan kategori layanan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.services.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah kategori layanan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:service_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori ini sudah terdaftar.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
            'is_active.required' => 'Pilih status keaktifan kategori.',
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];

        $category = ServiceCategory::create($validated);

        return redirect()->route('master.service-categories.index')
            ->with('success', "Kategori layanan '{$category->name}' berhasil ditambahkan.");
    }

    /**
     * Memperbarui kategori layanan.
     */
    public function update(Request $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.services.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui kategori layanan.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('service_categories', 'name')->ignore($serviceCategory->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori ini sudah terdaftar.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
            'is_active.required' => 'Pilih status keaktifan kategori.',
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];

        $serviceCategory->update($validated);

        return redirect()->route('master.service-categories.index')
            ->with('success', "Kategori layanan '{$serviceCategory->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus kategori layanan jika belum memiliki relasi dengan produk/layanan.
     */
    public function destroy(ServiceCategory $serviceCategory): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.services.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus kategori layanan.');
        }

        if ($serviceCategory->services()->exists()) {
            $serviceCount = $serviceCategory->services()->count();

            return redirect()->route('master.service-categories.index')
                ->with('error', "Kategori '{$serviceCategory->name}' tidak dapat dihapus karena masih memuat {$serviceCount} produk/jasa layanan. Silakan hapus atau pindahkan item layanan terlebih dahulu.");
        }

        $name = $serviceCategory->name;
        $serviceCategory->delete();

        return redirect()->route('master.service-categories.index')
            ->with('success', "Kategori layanan '{$name}' berhasil dihapus.");
    }
}
