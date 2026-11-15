@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editMethod: {
            id: null,
            name: '',
            is_active: '1'
        },
        deleteMethod: {
            id: null,
            name: '',
            payments_count: 0
        },
        openEdit(method) {
            this.editMethod = {
                id: method.id,
                name: method.name || '',
                is_active: method.is_active ? '1' : '0'
            };
            this.$dispatch('set-edit-method-status', method.is_active ? '1' : '0');
            this.showEditModal = true;
        },
        openDelete(id, name, count) {
            this.deleteMethod = {
                id: id,
                name: name,
                payments_count: count || 0
            };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Metode Pembayaran
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola kanal transaksi pembayaran homestay (Tunai, Transfer BCA, QRIS, Kartu Debit/Kredit, dll).
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Metode Bayar
                </button>
                <a href="{{ route('invoices.index') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition">
                    Lihat Tagihan & Invoice
                </a>
            </div>
        </div>

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div
                class="mb-5 p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300">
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
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Metode
                    Bayar</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $stats['total'] }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kanal pembayaran terdaftar</p>
            </div>

            <div
                class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5 dark:border-emerald-950/50 dark:bg-emerald-950/10 shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Metode
                    Aktif</span>
                <h4 class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $stats['active'] }}</h4>
                <p class="mt-1 text-xs text-emerald-600/80 dark:text-emerald-400/80">Tersedia pada kasir & pembayaran</p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-gray-50/70 p-5 dark:border-gray-800 dark:bg-white/[0.02] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Metode
                    Nonaktif</span>
                <h4 class="mt-2 text-2xl font-bold text-gray-700 dark:text-gray-300">{{ $stats['inactive'] }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Diarsipkan / tidak aktif</p>
            </div>
        </div>

        <!-- Filter & Search Toolbar (Strictly using x-ui.select) -->
        <div
            class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs mb-6">
            <form method="GET" action="{{ route('master.payment-methods.index') }}"
                class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <!-- Search Keyword -->
                <div class="md:col-span-4">
                    <label
                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Cari Metode Bayar
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400">
                            <x-svg.search class="w-4 h-4" />
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                            placeholder="Nama metode pembayaran (BCA, QRIS, Tunai)..."
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="md:col-span-4">
                    <label
                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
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
                    @if ($search || $status !== null)
                        <a href="{{ route('master.payment-methods.index') }}"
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

        <!-- Table Data Metode Pembayaran -->
        <div
            class="rounded-2xl border border-gray-200 bg-white overflow-hidden dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="bg-gray-50/75 dark:bg-white/[0.02] border-b border-gray-200 dark:border-gray-800 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">Nama Metode Pembayaran</th>
                            <th class="px-5 py-3.5 text-center">Riwayat Penggunaan</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                        @forelse ($methods as $m)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-colors">
                                <!-- Nama Metode -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/60 dark:text-brand-400 flex items-center justify-center font-bold text-xs uppercase shrink-0">
                                            {{ strtoupper(substr($m->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 dark:text-white">
                                                {{ $m->name }}
                                            </div>
                                            <div class="text-[11px] text-gray-400 dark:text-gray-500">
                                                ID: #{{ $m->id }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Riwayat Penggunaan -->
                                <td class="px-5 py-4 text-center">
                                    <span
                                        class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-xs font-bold {{ $m->payments_count > 0 ? 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200' : 'text-gray-400 bg-gray-50 dark:bg-gray-800/40' }}">
                                        {{ $m->payments_count }} pembayaran
                                    </span>
                                </td>

                                <!-- Status -->
                                <td class="px-5 py-4 text-center">
                                    @if ($m->is_active)
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 dark:bg-emerald-950/30 dark:border-emerald-900/50 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                        <button type="button" @click="openEdit({{ json_encode($m) }})"
                                            class="p-2 text-gray-500 hover:text-brand-500 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition"
                                            title="Edit Metode">
                                            <x-svg.pencil class="w-4 h-4" />
                                        </button>
                                        <button type="button"
                                            @click="openDelete({{ $m->id }}, '{{ addslashes($m->name) }}', {{ $m->payments_count }})"
                                            class="p-2 text-gray-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition"
                                            title="Hapus Metode">
                                            <x-svg.trash-bin class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div
                                            class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 mb-3">
                                            <x-svg.alert class="w-6 h-6" />
                                        </div>
                                        <h5 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Tidak ada metode
                                            pembayaran</h5>
                                        <p class="text-xs text-gray-400 mt-1">Belum ada metode bayar yang sesuai dengan
                                            kriteria filter pencarian.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($methods->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $methods->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Metode Pembayaran (Strictly using x-ui.select & @click.self) -->
        <div x-show="showCreateModal" x-cloak @click.self="showCreateModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.plus class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Metode Pembayaran
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan opsi kanal pembayaran baru</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.payment-methods.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Metode Pembayaran <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" required value="{{ old('name') }}"
                            placeholder="Contoh: Transfer BCA, QRIS, Tunai, Kartu Debit Mandiri"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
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

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Metode Bayar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Metode Pembayaran (Strictly using x-ui.select & @click.self) -->
        <div x-show="showEditModal" x-cloak @click.self="showEditModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.pencil class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Edit Metode Pembayaran
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui nama atau status keaktifan</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/payment-methods/' + editMethod.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Metode Pembayaran <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editMethod.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Keaktifan <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="is_active" :defaultValue="'1'"
                            x-on:set-edit-method-status.window="value = String($event.detail)">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="1">Aktif (Tersedia Dipilih)</x-ui.select.item>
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

        <!-- Modal Konfirmasi Hapus Metode Pembayaran -->
        <div x-show="showDeleteModal" x-cloak @click.self="showDeleteModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                            <x-svg.alert class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Hapus Metode Pembayaran
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/payment-methods/' + deleteMethod.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <template x-if="deleteMethod.payments_count > 0">
                        <div
                            class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-xs text-rose-700 dark:text-rose-300">
                            <strong>Peringatan:</strong> Metode pembayaran ini memiliki <span
                                x-text="deleteMethod.payments_count"></span> riwayat pembayaran terdaftar. Penghapusan akan
                            ditolak sistem untuk menjaga integritas pembukuan kas/bank.
                        </div>
                    </template>

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus metode pembayaran <strong class="text-gray-900 dark:text-white"
                            x-text="deleteMethod.name"></strong>?
                    </p>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Metode
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
