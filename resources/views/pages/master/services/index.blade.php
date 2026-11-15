@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editService: {
            id: null,
            category_id: '',
            name: '',
            item_type: 'service',
            price: 0,
            cost_price: '',
            manage_stock: '0',
            stock: 0,
            is_active: '1'
        },
        deleteService: {
            id: null,
            name: ''
        },
        openEdit(svc) {
            this.editService = {
                id: svc.id,
                category_id: String(svc.category_id || ''),
                name: svc.name || '',
                item_type: svc.item_type || 'service',
                price: svc.price || 0,
                cost_price: svc.cost_price !== null ? svc.cost_price : '',
                manage_stock: svc.manage_stock ? '1' : '0',
                stock: svc.stock || 0,
                is_active: svc.is_active ? '1' : '0'
            };
            this.showEditModal = true;
        },
        openDelete(id, name) {
            this.deleteService = { id: id, name: name };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Katalog Produk & Jasa Layanan
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola daftar menu makanan/minuman, laundry, sewa kendaraan, dan pelacakan inventaris stok barang.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Layanan Baru
                </button>
            </div>
        </div>

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div class="mb-5 p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300">
                <div class="flex items-center gap-2 font-semibold text-sm">
                    <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                    <span>Terjadi kesalahan pengisian form layanan:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Bar -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('master.services.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="w-56">
                    <x-ui.select name="category_id" :defaultValue="request('category_id', '')">
                        <x-ui.select.trigger size="sm">
                            <x-ui.select.value placeholder="Semua Kategori" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Kategori</x-ui.select.item>
                            @foreach ($categories as $cat)
                                <x-ui.select.item value="{{ (string) $cat->id }}">
                                    {{ $cat->name }}
                                </x-ui.select.item>
                            @endforeach
                        </x-ui.select.content>
                    </x-ui.select>
                </div>
                <div class="w-48">
                    <x-ui.select name="item_type" :defaultValue="request('item_type', '')">
                        <x-ui.select.trigger size="sm">
                            <x-ui.select.value placeholder="Semua Tipe" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Tipe</x-ui.select.item>
                            <x-ui.select.item value="product">Produk Fisik</x-ui.select.item>
                            <x-ui.select.item value="service">Jasa / Fasilitas</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>
                <button type="submit"
                    class="h-10 px-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs shrink-0">
                    <x-svg.search class="w-4 h-4" />
                    <span>Filter</span>
                </button>
                @if (request()->hasAny(['category_id', 'item_type']))
                    <a href="{{ route('master.services.index') }}"
                        class="h-10 px-3 inline-flex items-center gap-1 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition shadow-theme-xs shrink-0">
                        <x-svg.x class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </a>
                @endif
            </form>
        </div>

        <!-- Table Container -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
                    <thead class="bg-gray-50/75 dark:bg-gray-800/40">
                        <tr>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Nama Layanan / Produk</th>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Kategori</th>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Tipe Item</th>
                            <th class="px-6 py-4 text-end text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Jual</th>
                            <th class="px-6 py-4 text-end text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Modal</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Barang</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($services as $svc)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition">
                                <td class="px-6 py-4 whitespace-nowrap font-bold text-gray-900 dark:text-white text-sm">
                                    {{ $svc->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-700 dark:text-gray-300">
                                    <span class="px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 font-medium">
                                        {{ $svc->category->name }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-400 capitalize">
                                    {{ $svc->item_type === 'product' ? 'Produk Fisik' : 'Jasa / Fasilitas' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-end font-semibold text-gray-900 dark:text-white text-sm">
                                    Rp {{ number_format($svc->price, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-end text-xs text-gray-400">
                                    {{ $svc->cost_price ? 'Rp ' . number_format($svc->cost_price, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                    @if ($svc->manage_stock)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold {{ $svc->stock <= 5 ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' }}">
                                            {{ $svc->stock }} unit
                                        </span>
                                    @else
                                        <span class="text-gray-400">Non-stok</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold {{ $svc->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">
                                        {{ $svc->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Tombol Edit -->
                                        <button type="button"
                                            @click="openEdit({{ json_encode($svc) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition font-medium">
                                            <x-svg.pencil class="size-3.5" />
                                            <span>Edit</span>
                                        </button>

                                        <!-- Tombol Hapus -->
                                        @if ($svc->transaction_items_count === 0 && $svc->stock_movements_count === 0)
                                            <button type="button"
                                                @click="openDelete({{ $svc->id }}, '{{ addslashes($svc->name) }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/30 transition font-medium">
                                                <x-svg.trash-bin class="size-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-100 text-gray-300 dark:border-gray-800 dark:text-gray-600 cursor-not-allowed font-medium"
                                                title="Tidak dapat dihapus karena memiliki riwayat pemesanan atau pergerakan stok">
                                                <x-svg.trash-bin class="size-3.5" />
                                                <span>Hapus</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-400 text-sm">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-svg.info-circle class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" />
                                        <p class="font-medium">Belum ada data produk/jasa layanan yang sesuai.</p>
                                        <p class="text-xs text-gray-400 mt-1">Klik "Tambah Layanan Baru" untuk mendaftarkan menu atau fasilitas.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($services->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $services->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Layanan Baru (Strictly using x-ui.select & @click.self) -->
        <div x-show="showCreateModal" x-cloak
            @click.self="showCreateModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.plus class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Layanan / Produk Baru
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan menu F&B, laundry, atau fasilitas homestay</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.services.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Layanan / Produk <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Cth: Nasi Goreng Spesial atau Cuci Kering Regular"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Kategori Layanan <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="category_id" :defaultValue="old('category_id', (string) ($categories->first()?->id ?? ''))">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="-- Pilih Kategori --" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    @foreach ($categories as $cat)
                                        <x-ui.select.item value="{{ (string) $cat->id }}">
                                            {{ $cat->name }}
                                        </x-ui.select.item>
                                    @endforeach
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Tipe Item <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="item_type" :defaultValue="old('item_type', 'service')">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Tipe Item" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="service">Jasa / Fasilitas (Service)</x-ui.select.item>
                                    <x-ui.select.item value="product">Produk Fisik (Product)</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Harga Jual (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="price" value="{{ old('price') }}" min="0" step="500" required placeholder="Cth: 25000"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Harga Modal (Rp, Opsional)
                            </label>
                            <input type="number" name="cost_price" value="{{ old('cost_price') }}" min="0" step="500" placeholder="Cth: 15000"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Kelola Stok Inventaris? <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="manage_stock" :defaultValue="old('manage_stock', '0')">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Kelola Stok" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="0">Tidak (Jasa / Unlimited)</x-ui.select.item>
                                    <x-ui.select.item value="1">Ya (Lacak Stok Fisik)</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Jumlah Stok Awal
                            </label>
                            <input type="number" name="stock" value="{{ old('stock', 0) }}" min="0" placeholder="0"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Keaktifan Katalog <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="is_active" :defaultValue="old('is_active', '1')">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="1">Aktif (Dapat Dipesan)</x-ui.select.item>
                                <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Layanan Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Layanan (Strictly using x-ui.select & @click.self) -->
        <div x-show="showEditModal" x-cloak
            @click.self="showEditModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.pencil class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Edit Data Layanan
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui tarif, stok, atau kategori produk/jasa</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/services/' + editService.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Layanan / Produk <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editService.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Kategori Layanan <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="category_id" :defaultValue="(string) ($categories->first()?->id ?? '')">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="-- Pilih Kategori --" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    @foreach ($categories as $cat)
                                        <x-ui.select.item value="{{ (string) $cat->id }}">
                                            {{ $cat->name }}
                                        </x-ui.select.item>
                                    @endforeach
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Tipe Item <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="item_type" :defaultValue="'service'">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Tipe Item" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="service">Jasa / Fasilitas (Service)</x-ui.select.item>
                                    <x-ui.select.item value="product">Produk Fisik (Product)</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Harga Jual (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="price" x-model="editService.price" min="0" step="500" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Harga Modal (Rp, Opsional)
                            </label>
                            <input type="number" name="cost_price" x-model="editService.cost_price" min="0" step="500"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Kelola Stok Inventaris? <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="manage_stock" :defaultValue="'0'">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Kelola Stok" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="0">Tidak (Jasa / Unlimited)</x-ui.select.item>
                                    <x-ui.select.item value="1">Ya (Lacak Stok Fisik)</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Sisa Stok Saat Ini
                            </label>
                            <input type="number" name="stock" x-model="editService.stock" min="0"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Keaktifan Katalog <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="is_active" :defaultValue="'1'">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="1">Aktif (Dapat Dipesan)</x-ui.select.item>
                                <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showEditModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Layanan -->
        <div x-show="showDeleteModal" x-cloak
            @click.self="showDeleteModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                            <x-svg.alert class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Hapus Layanan / Produk
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/services/' + deleteService.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus layanan <strong class="text-gray-900 dark:text-white" x-text="deleteService.name"></strong> dari katalog?
                    </p>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Layanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
