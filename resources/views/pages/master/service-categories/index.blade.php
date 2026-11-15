@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editCategory: {
            id: null,
            name: '',
            description: '',
            is_active: '1'
        },
        deleteCategory: {
            id: null,
            name: '',
            services_count: 0
        },
        openEdit(cat) {
            this.editCategory = {
                id: cat.id,
                name: cat.name || '',
                description: cat.description || '',
                is_active: cat.is_active ? '1' : '0'
            };
            this.$dispatch('set-edit-category-status', cat.is_active ? '1' : '0');
            this.showEditModal = true;
        },
        openDelete(id, name, count) {
            this.deleteCategory = {
                id: id,
                name: name,
                services_count: count || 0
            };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Kategori Layanan
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola pengelompokan produk dan jasa layanan homestay (makanan, minuman, laundry, rental, dll).
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Kategori Baru
                </button>
                <a href="{{ route('master.services.index') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition">
                    Lihat Daftar Layanan
                </a>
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
                    <span>Terjadi kesalahan pengisian form:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Kategori</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $stats['total'] }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kategori layanan terdaftar</p>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5 dark:border-emerald-950/50 dark:bg-emerald-950/10 shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Kategori Aktif</span>
                <h4 class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $stats['active'] }}</h4>
                <p class="mt-1 text-xs text-emerald-600/80 dark:text-emerald-400/80">Tersedia pada formulir pesanan</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Nonaktif</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-600 dark:text-gray-400">{{ $stats['inactive'] }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Diarsipkan sementara</p>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('master.service-categories.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="w-64 grow sm:grow-0">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama atau deskripsi kategori..."
                        class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div class="w-48">
                    <x-ui.select name="status" :defaultValue="request('status', '')">
                        <x-ui.select.trigger size="sm">
                            <x-ui.select.value placeholder="Semua Status" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Status</x-ui.select.item>
                            <x-ui.select.item value="1">Aktif</x-ui.select.item>
                            <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="h-10 px-4 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition inline-flex items-center gap-1.5 shadow-theme-xs shrink-0">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status']))
                        <a href="{{ route('master.service-categories.index') }}"
                            class="h-10 px-3 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition inline-flex items-center gap-1 shadow-theme-xs shrink-0">
                            <x-svg.x class="w-3.5 h-3.5" />
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Kategori Layanan -->
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-white/[0.02]">
                            <th class="px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                Nama Kategori
                            </th>
                            <th class="px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                                Deskripsi
                            </th>
                            <th class="px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 text-center">
                                Jumlah Layanan
                            </th>
                            <th class="px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 text-center">
                                Status
                            </th>
                            <th class="px-5 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider dark:text-gray-400 text-right">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                        @forelse ($categories as $category)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                <td class="px-5 py-4">
                                    <div class="font-bold text-gray-900 dark:text-white">
                                        {{ $category->name }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 max-w-md text-xs text-gray-600 dark:text-gray-300">
                                    {{ $category->description ?: '—' }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <a href="{{ route('master.services.index', ['category_id' => $category->id]) }}"
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700 hover:bg-brand-50 hover:text-brand-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-brand-950/50 dark:hover:text-brand-400 transition"
                                        title="Klik untuk melihat produk/layanan pada kategori ini">
                                        {{ $category->services_count }} Produk / Jasa
                                    </a>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if ($category->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 border border-gray-200 dark:border-gray-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                            @click="openEdit({{ json_encode($category) }})"
                                            class="p-1.5 text-gray-500 hover:text-brand-600 dark:hover:text-brand-400 transition rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                                            title="Edit Kategori">
                                            <x-svg.pencil class="w-4 h-4" />
                                        </button>
                                        <button type="button"
                                            @click="openDelete({{ $category->id }}, '{{ addslashes($category->name) }}', {{ $category->services_count }})"
                                            class="p-1.5 text-gray-500 hover:text-rose-600 dark:hover:text-rose-400 transition rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                                            title="Hapus Kategori">
                                            <x-svg.trash-bin class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500 dark:text-gray-400">
                                    <div class="max-w-xs mx-auto">
                                        <div class="p-3 bg-gray-100 dark:bg-gray-800 rounded-2xl w-fit mx-auto mb-3 text-gray-400">
                                            <x-svg.box class="w-8 h-8" />
                                        </div>
                                        <p class="font-medium text-sm text-gray-700 dark:text-gray-300">Belum ada kategori layanan</p>
                                        <p class="text-xs text-gray-400 mt-1">Gunakan tombol 'Tambah Kategori Baru' untuk membuat kelompok layanan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="p-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $categories->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Kategori Layanan (Strictly using x-ui.select & @click.self) -->
        <div x-show="showCreateModal" x-cloak
            @click.self="showCreateModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.box class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Kategori Layanan Baru
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Buat klasifikasi baru untuk produk / jasa homestay</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.service-categories.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Kategori Layanan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="Cth: Makanan & Minuman, Laundry, Tour & Travel"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Keaktifan <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="is_active" :defaultValue="old('is_active', '1')">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="1">Aktif (Tersedia Dipilih)</x-ui.select.item>
                                <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Deskripsi Kategori (Opsional)
                        </label>
                        <textarea name="description" rows="3" placeholder="Rincian kategori atau catatan peruntukan layanan..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('description') }}</textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kategori Layanan (Strictly using x-ui.select & @click.self) -->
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
                                Edit Kategori Layanan
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui nama, status, atau keterangan kategori</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/service-categories/' + editCategory.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Kategori Layanan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editCategory.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Keaktifan <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="is_active" :defaultValue="'1'" x-on:set-edit-category-status.window="value = String($event.detail)">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="1">Aktif (Tersedia Dipilih)</x-ui.select.item>
                                <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Deskripsi Kategori (Opsional)
                        </label>
                        <textarea name="description" rows="3" x-model="editCategory.description"
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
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

        <!-- Modal Konfirmasi Hapus Kategori -->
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
                                Hapus Kategori Layanan
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/service-categories/' + deleteCategory.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <template x-if="deleteCategory.services_count > 0">
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-xs text-rose-700 dark:text-rose-300">
                            <strong>Peringatan:</strong> Kategori ini memiliki <span x-text="deleteCategory.services_count"></span> produk/jasa layanan terdaftar. Penghapusan akan ditolak sistem untuk menjaga integritas data katalog.
                        </div>
                    </template>

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus kategori <strong class="text-gray-900 dark:text-white" x-text="deleteCategory.name"></strong>?
                    </p>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
