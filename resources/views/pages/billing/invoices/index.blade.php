@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
        <!-- Page Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Daftar Bill &amp; Tagihan
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola seluruh bill menginap, pesanan layanan, pembayaran kasir, serta cetak struk thermal tamu.
                </p>
            </div>
            <div>
                <a href="{{ route('reservations.index') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl shadow-theme-xs hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition-colors">
                    <x-svg.calendar class="w-4 h-4 text-gray-500" />
                    Buka Data Reservasi
                </a>
            </div>
        </div>

        <!-- Flash Notifications -->
        @if (session('success'))
            <div
                class="mb-5 p-4 rounded-xl border border-success-200 bg-success-50 text-success-800 dark:bg-success-500/10 dark:border-success-500/20 dark:text-success-400 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <x-svg.check-circle class="w-5 h-5 text-success-600 dark:text-success-400 shrink-0" />
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if (session('info'))
            <div
                class="mb-5 p-4 rounded-xl border border-blue-200 bg-blue-50 text-blue-800 dark:bg-blue-500/10 dark:border-blue-500/20 dark:text-blue-400 flex items-center gap-3">
                <x-svg.info-circle class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('info') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        <!-- KPI Ringkasan Keuangan Faktur -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Total Faktur -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total
                        Bill</span>
                    <span class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                        <x-svg.page class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ number_format($summary['total_invoices']) }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Bill aktif (non-void)</p>
                </div>
            </div>

            <!-- Total Tertagih -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total
                        Tertagih</span>
                    <span class="p-2 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
                        <x-svg.database class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white">
                        Rp {{ number_format($summary['total_billed'], 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Akumulasi grand total</p>
                </div>
            </div>

            <!-- Total Terbayar -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total
                        Terbayar</span>
                    <span
                        class="p-2 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <x-svg.check-circle class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                        Rp {{ number_format($summary['total_paid'], 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pembayaran terverifikasi</p>
                </div>
            </div>

            <!-- Sisa Belum Bayar -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Sisa
                        Piutang</span>
                    <span class="p-2 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                        <x-svg.time class="w-5 h-5" />
                    </span>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-amber-600 dark:text-amber-400">
                        Rp {{ number_format($summary['total_unpaid'], 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Tagihan outstanding</p>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar (Strictly using x-ui.select) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('invoices.index') }}" method="GET"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <!-- Search Input -->
                <div class="lg:col-span-5">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Pencarian Faktur / Tamu
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400">
                            <x-svg.search class="w-4 h-4" />
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                            placeholder="Cari no. faktur, reservasi, nama tamu..."
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Status Pelunasan
                    </label>
                    <x-ui.select name="status" :defaultValue="$status ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Status" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Status</x-ui.select.item>
                            @foreach ($statuses as $st)
                                <x-ui.select.item value="{{ $st->value }}">
                                    {{ $st->label() }}
                                </x-ui.select.item>
                            @endforeach
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Date From Filter -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Dari Tanggal
                    </label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <!-- Date To Filter -->
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Sampai Tanggal
                    </label>
                    <input type="date" name="date_to" value="{{ $dateTo }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <!-- Action Filter Buttons (Sejajar dan Konsisten) -->
                <div class="lg:col-span-12 flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    @if ($search || $status || $dateFrom || $dateTo)
                        <a href="{{ route('invoices.index') }}"
                            class="h-10 px-4 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition inline-flex items-center gap-1.5 shadow-theme-xs"
                            title="Reset Seluruh Filter">
                            <x-svg.x class="w-3.5 h-3.5" />
                            <span>Reset</span>
                        </a>
                    @endif
                    <button type="submit"
                        class="h-10 px-5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs inline-flex items-center gap-1.5"
                        title="Terapkan Filter">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Invoices Data Table -->
        <div
            class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-white/[0.02]">
                            <th
                                class="py-4 px-4 text-start font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                No. Bill &amp; Tgl
                            </th>
                            <th
                                class="py-4 px-4 text-start font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Tamu &amp; No. Reservasi
                            </th>
                            <th
                                class="py-4 px-4 text-end font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Total Tagihan
                            </th>
                            <th
                                class="py-4 px-4 text-end font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Terbayar
                            </th>
                            <th
                                class="py-4 px-4 text-end font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Sisa Tagihan
                            </th>
                            <th
                                class="py-4 px-4 text-center font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Status
                            </th>
                            <th
                                class="py-4 px-4 text-end font-semibold text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($invoices as $inv)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-colors">
                                <!-- No. Faktur -->
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 dark:text-white">
                                        <a href="{{ route('invoices.show', $inv) }}"
                                            class="hover:text-brand-500 transition">
                                            {{ $inv->invoice_number }}
                                        </a>
                                    </div>
                                    <div class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">
                                        {{ $inv->invoice_date->format('d M Y') }}
                                    </div>
                                </td>

                                <!-- Tamu & Reservasi -->
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900 dark:text-white">
                                        {{ $inv->reservation?->primaryGuest?->name ?? 'Tamu Umum' }}
                                    </div>
                                    @if ($inv->reservation)
                                        <div class="text-xs text-brand-600 dark:text-brand-400 mt-0.5">
                                            <a href="{{ route('reservations.show', $inv->reservation) }}"
                                                class="hover:underline">
                                                Booking #{{ $inv->reservation->reservation_number }}
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                <!-- Total Tagihan -->
                                <td
                                    class="py-4 px-4 whitespace-nowrap text-end font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($inv->grand_total, 0, ',', '.') }}
                                </td>

                                <!-- Terbayar -->
                                <td
                                    class="py-4 px-4 whitespace-nowrap text-end font-medium text-emerald-600 dark:text-emerald-400">
                                    Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}
                                </td>

                                <!-- Sisa Tagihan -->
                                <td
                                    class="py-4 px-4 whitespace-nowrap text-end font-bold {{ $inv->outstanding_balance > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }}">
                                    Rp {{ number_format($inv->outstanding_balance, 0, ',', '.') }}
                                </td>

                                <!-- Status Badge -->
                                <td class="py-4 px-4 whitespace-nowrap text-center">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $inv->status->badgeClass() }}">
                                        {{ $inv->status->label() }}
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="py-4 px-4 whitespace-nowrap text-end">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('invoices.show', $inv) }}"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg text-brand-600 bg-brand-50 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 transition"
                                            title="Lihat Detail Bill">
                                            <x-svg.eye class="w-3.5 h-3.5" />
                                            Detail
                                        </a>
                                        <a href="{{ route('invoices.print', $inv) }}" target="_blank"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 transition"
                                            title="Cetak Struk Thermal (80mm)">
                                            <x-svg.page class="w-3.5 h-3.5" />
                                            Struk
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center">
                                    <div class="max-w-sm mx-auto">
                                        <div
                                            class="mx-auto w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 mb-3">
                                            <x-svg.page class="w-6 h-6" />
                                        </div>
                                        <h4 class="text-sm font-semibold text-gray-800 dark:text-white">Tidak ada faktur
                                            ditemukan</h4>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            Faktur tagihan dibuat otomatis saat tamu check-in atau melalui menu detail
                                            reservasi.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($invoices->hasPages())
                <div class="border-t border-gray-100 dark:border-gray-800 p-4">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
