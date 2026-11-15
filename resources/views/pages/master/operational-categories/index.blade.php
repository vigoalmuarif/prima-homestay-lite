@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editCategory: {
            id: null,
            name: '',
            transaction_type: 'expense',
            is_active: '1'
        },
        deleteCategory: {
            id: null,
            name: '',
            transactions_count: 0
        },
        openEdit(cat) {
            this.editCategory = {
                id: cat.id,
                name: cat.name || '',
                transaction_type: cat.transaction_type || 'expense',
                is_active: cat.is_active ? '1' : '0'
            };
            this.$dispatch('set-edit-category-type', cat.transaction_type || 'expense');
            this.$dispatch('set-edit-category-status', cat.is_active ? '1' : '0');
            this.showEditModal = true;
        },
        openDelete(id, name, count) {
            this.deleteCategory = {
                id: id,
                name: name,
                transactions_count: count || 0
            };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Kategori Kas Operasional
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola pos klasifikasi transaksi kas operasional (pengeluaran listrik/air, gaji karyawan, pemasukan lain, dll).
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Kategori Kas
                </button>
                <a href="{{ route('operations.cash.index') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition">
                    Lihat Kas Operasional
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
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Kategori</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $stats['total'] }}</h4>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Semua kategori</p>
            </div>

            <div class="rounded-2xl border border-rose-100 bg-rose-50/50 p-4 dark:border-rose-950/50 dark:bg-rose-950/10 shadow-theme-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-400">Pengeluaran</span>
                <h4 class="mt-2 text-2xl font-bold text-rose-700 dark:text-rose-400">{{ $stats['expense'] }}</h4>
                <p class="mt-1 text-[11px] text-rose-600/80 dark:text-rose-400/80">Biaya operasional</p>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 dark:border-emerald-950/50 dark:bg-emerald-950/10 shadow-theme-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Pemasukan</span>
                <h4 class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $stats['income'] }}</h4>
                <p class="mt-1 text-[11px] text-emerald-600/80 dark:text-emerald-400/80">Kas masuk lain</p>
            </div>

            <div class="rounded-2xl border border-sky-100 bg-sky-50/50 p-4 dark:border-sky-950/50 dark:bg-sky-950/10 shadow-theme-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-700 dark:text-sky-400">Keduanya</span>
                <h4 class="mt-2 text-2xl font-bold text-sky-700 dark:text-sky-400">{{ $stats['both'] }}</h4>
                <p class="mt-1 text-[11px] text-sky-600/80 dark:text-sky-400/80">Masuk & keluar</p>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/30 p-4 dark:border-emerald-950/30 dark:bg-emerald-950/5 shadow-theme-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Status Aktif</span>
                <h4 class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $stats['active'] }}</h4>
                <p class="mt-1 text-[11px] text-emerald-600/80 dark:text-emerald-400/80">Dapat dipilih</p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-white/[0.02] shadow-theme-xs">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Nonaktif</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-700 dark:text-gray-300">{{ $stats['inactive'] }}</h4>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Diarsipkan</p>
            </div>
        </div>

        <!-- Filter & Search Toolbar (Strictly using x-ui.select) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs mb-6">
            <form method="GET" action="{{ route('master.operational-categories.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <!-- Search Keyword -->
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Cari Kategori
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400">
                            <x-svg.search class="w-4 h-4" />
                        </span>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Nama kategori kas..."
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <!-- Peruntukan Transaksi Filter -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Peruntukan Kas
                    </label>
                    <x-ui.select name="transaction_type" :defaultValue="$transactionType ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Peruntukan" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Peruntukan</x-ui.select.item>
                            <x-ui.select.item value="expense">Pengeluaran (Expense)</x-ui.select.item>
                            <x-ui.select.item value="income">Pemasukan (Income)</x-ui.select.item>
                            <x-ui.select.item value="both">Keduanya (Income & Expense)</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Status Filter -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Status
                    </label>
                    <x-ui.select name="status" :defaultValue="$status ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Status" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Status</x-ui.select.item>
                            <x-ui.select.item value="1">Aktif</x-ui.select.item>
                            <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Action Buttons -->
                <div class="md:col-span-2 flex items-center gap-2">
                    @if ($search || $transactionType !== null || $status !== null)
                        <a href="{{ route('master.operational-categories.index') }}"
                            class="h-11 px-3.5 inline-flex items-center justify-center text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition shadow-theme-xs"
                            title="Reset Filter">
                            <x-svg.x class="w-3.5 h-3.5" />
                            <span class="hidden sm:inline">Reset</span>
                        </a>
                    @endif
                    <button type="submit"
                        class="h-11 flex-1 px-4 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition shadow-theme-xs">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Table Data Kategori Kas -->
        <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50/75 dark:bg-white/[0.02] border-b border-gray-200 dark:border-gray-800 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">Nama Kategori</th>
                            <th class="px-5 py-3.5">Peruntukan Transaksi</th>
                            <th class="px-5 py-3.5 text-center">Transaksi Terkait</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                        @forelse ($categories as $cat)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-colors">
                                <!-- Nama Kategori -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs uppercase shrink-0 
                                            {{ $cat->transaction_type === 'expense' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400' : ($cat->transaction_type === 'income' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400') }}">
                                            {{ strtoupper(substr($cat->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 dark:text-white">
                                                {{ $cat->name }}
                                            </div>
                                            <div class="text-[11px] text-gray-400 dark:text-gray-500">
                                                ID: #{{ $cat->id }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Peruntukan Transaksi -->
                                <td class="px-5 py-4">
                                    @if ($cat->transaction_type === 'expense')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/60 dark:bg-rose-950/30 dark:border-rose-900/50 dark:text-rose-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Pengeluaran (Expense)
                                        </span>
                                    @elseif ($cat->transaction_type === 'income')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 dark:bg-emerald-950/30 dark:border-emerald-900/50 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Pemasukan (Income)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200/60 dark:bg-sky-950/30 dark:border-sky-900/50 dark:text-sky-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                            Keduanya (Income & Expense)
                                        </span>
                                    @endif
                                </td>

                                <!-- Transaksi Terkait -->
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-bold {{ $cat->transactions_count > 0 ? 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200' : 'text-gray-400 bg-gray-50 dark:bg-gray-800/40' }}">
                                        {{ $cat->transactions_count }} transaksi
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="px-5 py-4 text-center">
                                    @if ($cat->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 dark:bg-emerald-950/30 dark:border-emerald-900/50 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <button type="button"
                                            @click="openEdit({{ json_encode($cat) }})"
                                            class="p-2 text-gray-500 hover:text-brand-500 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition"
                                            title="Edit Kategori">
                                            <x-svg.pencil class="w-4 h-4" />
                                        </button>
                                        <button type="button"
                                            @click="openDelete({{ $cat->id }}, '{{ addslashes($cat->name) }}', {{ $cat->transactions_count }})"
                                            class="p-2 text-gray-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition"
                                            title="Hapus Kategori">
                                            <x-svg.trash-bin class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 mb-3">
                                            <x-svg.alert class="w-6 h-6" />
                                        </div>
                                        <h5 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Tidak ada kategori kas</h5>
                                        <p class="text-xs text-gray-400 mt-1">Belum ada kategori yang sesuai dengan kriteria filter pencarian.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($categories->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $categories->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Kategori Kas (Strictly using x-ui.select & @click.self) -->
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
                                Tambah Kategori Kas Operasional
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Buat pos klasifikasi baru untuk pencatatan kas</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.operational-categories.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Kategori Kas <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" required value="{{ old('name') }}"
                            placeholder="Contoh: Listrik & Air, Gaji Karyawan, Sembako"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Peruntukan Jenis Transaksi <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="transaction_type" :defaultValue="old('transaction_type', 'expense')">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Peruntukan" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="expense">Pengeluaran (Expense)</x-ui.select.item>
                                <x-ui.select.item value="income">Pemasukan (Income)</x-ui.select.item>
                                <x-ui.select.item value="both">Keduanya (Income & Expense)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">
                            Pilih apakah pos kas ini hanya muncul pada transaksi pengeluaran, pemasukan, atau keduanya.
                        </p>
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
                                <x-ui.select.item value="1">Aktif (Dapat Dipilih)</x-ui.select.item>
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
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kategori Kas (Strictly using x-ui.select & @click.self) -->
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
                                Edit Kategori Kas Operasional
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui nama, peruntukan jenis, atau status keaktifan</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/operational-categories/' + editCategory.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Kategori Kas <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editCategory.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Peruntukan Jenis Transaksi <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="transaction_type" :defaultValue="'expense'" x-on:set-edit-category-type.window="value = String($event.detail)">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Peruntukan" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="expense">Pengeluaran (Expense)</x-ui.select.item>
                                <x-ui.select.item value="income">Pemasukan (Income)</x-ui.select.item>
                                <x-ui.select.item value="both">Keduanya (Income & Expense)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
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
                                <x-ui.select.item value="1">Aktif (Dapat Dipilih)</x-ui.select.item>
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

        <!-- Modal Konfirmasi Hapus Kategori Kas -->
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
                                Hapus Kategori Kas
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/operational-categories/' + deleteCategory.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <template x-if="deleteCategory.transactions_count > 0">
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-xs text-rose-700 dark:text-rose-300">
                            <strong>Peringatan:</strong> Kategori ini memiliki <span x-text="deleteCategory.transactions_count"></span> transaksi kas operasional terkait. Penghapusan akan ditolak sistem untuk menjaga integritas jurnal keuangan.
                        </div>
                    </template>

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus kategori kas <strong class="text-gray-900 dark:text-white" x-text="deleteCategory.name"></strong>?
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
