@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showRecordModal: false,
        showVoidModal: false,
        selectedTxId: null,
        selectedTxNumber: '',
        selectedTxAmount: '',
        openVoid(id, number, amount) {
            this.selectedTxId = id;
            this.selectedTxNumber = number;
            this.selectedTxAmount = amount;
            this.showVoidModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">
                    Kas & Transaksi Operasional
                </h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Pencatatan arus kas keluar/masuk operasional homestay terpisah dari tagihan reservasi tamu.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="showRecordModal = true"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20">
                    <x-svg.plus class="size-4" />
                    <span>Catat Transaksi Kas</span>
                </button>
            </div>
        </div>

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div class="mb-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300">
                <x-svg.check-circle class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                <p>{{ session('success') }}</p>
            </div>
        @endif

        @if (session('info'))
            <div class="mb-6 flex items-center gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-900/50 dark:bg-blue-950/40 dark:text-blue-300">
                <x-svg.info-circle class="size-5 shrink-0 text-blue-600 dark:text-blue-400" />
                <p>{{ session('info') }}</p>
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300">
                <div class="flex items-center gap-2 font-semibold">
                    <x-svg.alert class="size-5 shrink-0 text-red-600 dark:text-red-400" />
                    <span>Perhatian: Gagal memproses transaksi kas.</span>
                </div>
                <ul class="mt-2 list-inside list-disc text-xs space-y-1">
                    @if (session('error'))
                        <li>{{ session('error') }}</li>
                    @endif
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Kartu Ringkasan Finansial Arus Kas -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <!-- Total Pemasukan -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Pemasukan Kas</span>
                    <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <x-svg.arrow-up class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                        Rp {{ number_format($totalIncome, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Akumulasi penerimaan operasional aktif</p>
                </div>
            </div>

            <!-- Total Pengeluaran -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Pengeluaran Kas</span>
                    <span class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400">
                        <x-svg.arrow-down class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-rose-600 dark:text-rose-400">
                        Rp {{ number_format($totalExpense, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Akumulasi beban biaya operasional aktif</p>
                </div>
            </div>

            <!-- Saldo Kas Bersih -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Saldo Kas Bersih</span>
                    <span class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <x-svg.check-circle class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold {{ $netBalance >= 0 ? 'text-gray-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">
                        Rp {{ number_format($netBalance, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pemasukan dikurangi pengeluaran</p>
                </div>
            </div>
        </div>

        <!-- Toolbar Filter & Pencarian Histori Kas (Strictly using x-ui.select) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('operations.cash.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <!-- Periode Tanggal Dari -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Dari Tanggal
                    </label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <!-- Periode Tanggal Sampai -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Sampai Tanggal
                    </label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <!-- Jenis Kas (x-ui.select) -->
                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Jenis Kas
                    </label>
                    <x-ui.select name="transaction_type" :defaultValue="$type ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Jenis Kas" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Jenis Kas</x-ui.select.item>
                            <x-ui.select.item value="income">Pemasukan (Income)</x-ui.select.item>
                            <x-ui.select.item value="expense">Pengeluaran (Expense)</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Kategori Kas (x-ui.select) -->
                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Kategori Kas
                    </label>
                    <x-ui.select name="category_id" :defaultValue="$categoryId ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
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

                <!-- Status Kas (x-ui.select) -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Status
                    </label>
                    <x-ui.select name="status" :defaultValue="$status ?? 'all'">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Status" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="all">Semua Status</x-ui.select.item>
                            <x-ui.select.item value="completed">Aktif (Selesai)</x-ui.select.item>
                            <x-ui.select.item value="voided">Dibatalkan (Void)</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Tombol Aksi Filter & Reset (Sejajar dan Konsisten) -->
                <div class="lg:col-span-12 flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    @if ($type || $categoryId || ($status && $status !== 'all') || $startDate || $endDate)
                        <a href="{{ route('operations.cash.index') }}"
                            class="h-10 px-4 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition inline-flex items-center gap-1.5 shadow-theme-xs"
                            title="Reset Seluruh Filter">
                            <x-svg.x class="w-3.5 h-3.5" />
                            <span>Reset</span>
                        </a>
                    @endif
                    <button type="submit"
                        class="h-10 px-5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs inline-flex items-center gap-1.5">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabel Histori Transaksi Kas Operasional -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Riwayat Transaksi Kas</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Menampilkan {{ $transactions->total() }} catatan kas operasional
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500 dark:bg-gray-800/40 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3.5">No. Dokumen / Tgl</th>
                            <th class="px-6 py-3.5">Kategori & Jenis</th>
                            <th class="px-6 py-3.5">Keterangan</th>
                            <th class="px-6 py-3.5 text-right">Nominal</th>
                            <th class="px-6 py-3.5 text-center">Bukti / Struk</th>
                            <th class="px-6 py-3.5">Status & Audit</th>
                            <th class="px-6 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($transactions as $tx)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition {{ $tx->isVoided() ? 'opacity-60 bg-gray-50/30' : '' }}">
                                <!-- No Dokumen & Tanggal -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 dark:text-white">
                                        {{ $tx->transaction_number }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $tx->transaction_date->format('d/m/Y') }}
                                    </div>
                                </td>

                                <!-- Kategori & Jenis -->
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-800 dark:text-gray-200">
                                        {{ $tx->category->name }}
                                    </div>
                                    <div class="mt-1">
                                        @if ($tx->isIncome())
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                <x-svg.arrow-up class="w-3 h-3" /> Pemasukan
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">
                                                <x-svg.arrow-down class="w-3 h-3" /> Pengeluaran
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Keterangan -->
                                <td class="px-6 py-4 max-w-xs">
                                    <p class="text-xs text-gray-700 dark:text-gray-300 line-clamp-2">
                                        {{ $tx->description }}
                                    </p>
                                </td>

                                <!-- Nominal -->
                                <td class="px-6 py-4 whitespace-nowrap text-right font-bold">
                                    @if ($tx->isVoided())
                                        <span class="line-through text-gray-400">
                                            Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                        </span>
                                    @elseif ($tx->isIncome())
                                        <span class="text-emerald-600 dark:text-emerald-400">
                                            + Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-rose-600 dark:text-rose-400">
                                            - Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Bukti / Struk -->
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if ($tx->attachment_path)
                                        <a href="{{ asset('storage/' . $tx->attachment_path) }}" target="_blank"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium text-brand-600 hover:text-brand-700 bg-brand-50 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 transition">
                                            <x-svg.eye class="size-3.5" />
                                            <span>Lihat Bukti</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>

                                <!-- Status & Audit -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($tx->isVoided())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            Void (Dibatalkan)
                                        </span>
                                        <div class="text-[11px] text-rose-500 mt-1 max-w-[180px] truncate" title="{{ $tx->void_reason }}">
                                            Alasan: {{ $tx->void_reason }}
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                            Tercatat
                                        </span>
                                        <div class="text-[11px] text-gray-400 mt-0.5">
                                            Oleh: {{ $tx->creator?->name ?? 'Sistem' }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if (! $tx->isVoided())
                                        <button type="button"
                                            @click="openVoid({{ $tx->id }}, '{{ $tx->transaction_number }}', 'Rp {{ number_format($tx->amount, 0, ',', '.') }}')"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-rose-200 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/30 transition">
                                            <x-svg.trash-bin class="size-3.5" />
                                            <span>Void</span>
                                        </button>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Non-aktif</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-svg.info-circle class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" />
                                        <p class="font-medium text-sm">Belum ada riwayat transaksi kas yang sesuai.</p>
                                        <p class="text-xs text-gray-400 mt-1">Gunakan tombol "Catat Transaksi Kas" untuk membukukan kas baru.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="p-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Form Pencatatan Transaksi Kas (Strictly using x-ui.select) -->
        <div x-show="showRecordModal" x-cloak
            @click.self="showRecordModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.plus class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Catat Transaksi Kas Operasional
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Pemasukan atau pengeluaran kas non-tamu</p>
                        </div>
                    </div>
                    <button type="button" @click="showRecordModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('operations.cash.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <!-- 1. Jenis Transaksi (x-ui.select) -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Jenis Transaksi Kas <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="transaction_type" :defaultValue="old('transaction_type', 'expense')">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Jenis Transaksi" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="expense">Pengeluaran Kas (Expense)</x-ui.select.item>
                                <x-ui.select.item value="income">Pemasukan Kas (Income)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <!-- 2. Kategori Operasional (x-ui.select) -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Kategori Kas Operasional <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="category_id" :defaultValue="old('category_id', (string) ($categories->first()?->id ?? ''))">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="-- Pilih Kategori Kas --" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                @foreach ($categories as $cat)
                                    <x-ui.select.item value="{{ (string) $cat->id }}">
                                        {{ $cat->name }} ({{ $cat->transaction_type === 'income' ? 'Pemasukan' : ($cat->transaction_type === 'expense' ? 'Pengeluaran' : 'Umum') }})
                                    </x-ui.select.item>
                                @endforeach
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <!-- 3. Tanggal & Nominal Transaksi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Tanggal Transaksi <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Nominal (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="amount" value="{{ old('amount') }}" min="1" step="1" placeholder="Cth: 150000" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <!-- 4. Keterangan / Deskripsi -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Keterangan / Deskripsi Transaksi <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="description" rows="3" required placeholder="Jelaskan rincian belanja, perbaikan, atau penerimaan kas..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('description') }}</textarea>
                    </div>

                    <!-- 5. Berkas Bukti / Struk (Opsional) -->
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Bukti Struk / Kuitansi (Opsional)
                        </label>
                        <input type="file" name="attachment" accept="image/*,.pdf"
                            class="w-full rounded-xl border border-gray-300 bg-white p-2 text-xs text-gray-800 shadow-theme-xs file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        <span class="text-[11px] text-gray-400 mt-1 block">Maksimal 5 MB (Format: JPG, PNG, PDF).</span>
                    </div>

                    <!-- Tombol Aksi Modal -->
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showRecordModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Transaksi Kas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Void Transaksi Kas -->
        <div x-show="showVoidModal" x-cloak
            @click.self="showVoidModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                            <x-svg.alert class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Batalkan Transaksi Kas (Void)
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Transaksi tidak dapat dikembalikan setelah dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showVoidModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/operations/cash/' + selectedTxId + '/void'" method="POST" class="space-y-4">
                    @csrf
                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 space-y-1 text-xs">
                        <div class="flex justify-between">
                            <span class="text-gray-500">No. Transaksi:</span>
                            <span class="font-bold text-gray-900 dark:text-white" x-text="selectedTxNumber"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Nominal:</span>
                            <span class="font-bold text-gray-900 dark:text-white" x-text="selectedTxAmount"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alasan Pembatalan (Void) <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="void_reason" rows="3" required placeholder="Tuliskan alasan pembatalan transaksi kas ini..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showVoidModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Batalkan Transaksi (Void)
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
