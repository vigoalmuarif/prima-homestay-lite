@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6 space-y-6">
        <!-- Header & Breadcrumb -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Laporan Tingkat Okupansi & Reservasi
                </h2>
                <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Analisis performa penjualan kamar, rasio keterisian hunian, dan durasi menginap tamu homestay.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('reports.occupancy', array_merge(request()->all(), ['export' => 'excel'])) }}"
                    class="h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center gap-2 transition shadow-theme-xs">
                    <x-svg.upload class="w-4 h-4 rotate-180" />
                    <span>Ekspor Excel (.xlsx)</span>
                </a>
                <button type="button" onclick="window.print()"
                    class="h-10 px-4 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 text-xs font-semibold inline-flex items-center gap-2 transition shadow-theme-xs">
                    <x-svg.file class="w-4 h-4" />
                    <span>Cetak Laporan</span>
                </button>
            </div>
        </div>

        <!-- Filter Periode Laporan (Strictly using TailAdmin UI) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs print:hidden">
            <form action="{{ route('reports.occupancy') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <div class="lg:col-span-4">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Dari Tanggal
                    </label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div class="lg:col-span-4">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Sampai Tanggal
                    </label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div class="lg:col-span-4 flex items-center gap-2">
                    <a href="{{ route('reports.occupancy') }}"
                        class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition shadow-theme-xs"
                        title="Kembali ke Bulan Ini">
                        <x-svg.x class="w-3.5 h-3.5" />
                        <span class="ml-1">Reset</span>
                    </a>
                    <button type="submit"
                        class="h-11 flex-1 px-5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs inline-flex items-center justify-center gap-1.5">
                        <x-svg.search class="w-4 h-4" />
                        <span>Tampilkan Laporan</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- KPI Metric Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Rata-rata Okupansi</span>
                <h3 class="mt-2 text-2xl font-bold text-brand-600 dark:text-brand-400">
                    {{ $summary['average_occupancy_rate'] }}%
                </h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    {{ $summary['total_sold_room_nights'] }} dari {{ $summary['total_available_room_nights'] }} malam kamar
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Kapasitas Unit</span>
                <h3 class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $summary['total_rooms'] }} Kamar
                </h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Rentang {{ $summary['period_days'] }} hari kalender
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Tamu Menginap</span>
                <h3 class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $summary['total_guests'] }} Orang
                </h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Dari {{ $summary['total_reservations'] }} reservasi booking
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Nilai Sewa Kamar</span>
                <h3 class="mt-2 text-2xl font-bold text-indigo-600 dark:text-indigo-400">
                    Rp {{ number_format($summary['total_room_revenue'], 0, ',', '.') }}
                </h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Akumulasi tarif sewa menginap
                </p>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Okupansi Per Kamar -->
        <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Rasio Keterisian Per Kamar</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50/75 dark:bg-white/[0.02] border-b border-gray-100 dark:border-gray-800 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3.5">Unit Kamar</th>
                            <th class="px-4 py-3.5">Tipe Kamar</th>
                            <th class="px-4 py-3.5 text-center">Status Fisik</th>
                            <th class="px-4 py-3.5 text-center">Malam Terjual</th>
                            <th class="px-4 py-3.5 text-center">Malam Tersedia</th>
                            <th class="px-4 py-3.5">Rasio Okupansi</th>
                            <th class="px-4 py-3.5 text-center">Total Reservasi</th>
                            <th class="px-4 py-3.5 text-center">Total Tamu</th>
                            <th class="px-4 py-3.5 text-right">Nilai Sewa (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-colors">
                                <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-white">
                                    Kamar {{ $row['room_number'] }}
                                </td>
                                <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300">
                                    {{ $row['room_type_name'] }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $row['operational_status'] === 'clean' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : ($row['operational_status'] === 'occupied' ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400') }}">
                                        {{ $row['operational_status'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-gray-800 dark:text-white">
                                    {{ $row['sold_nights'] }}
                                </td>
                                <td class="px-4 py-3.5 text-center text-gray-500 dark:text-gray-400">
                                    {{ $row['available_nights'] }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 w-20 bg-gray-100 dark:bg-gray-800 rounded-full h-2 overflow-hidden">
                                            <div class="bg-brand-500 h-2 rounded-full" style="width: {{ min(100, $row['occupancy_rate']) }}%"></div>
                                        </div>
                                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200 w-10 text-right">
                                            {{ $row['occupancy_rate'] }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center text-gray-700 dark:text-gray-300">
                                    {{ $row['reservations_count'] }} kali
                                </td>
                                <td class="px-4 py-3.5 text-center text-gray-700 dark:text-gray-300">
                                    {{ $row['guests_count'] }} orang
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold text-gray-900 dark:text-white">
                                    Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50/90 dark:bg-white/[0.04] border-t-2 border-gray-200 dark:border-gray-800 font-bold text-xs text-gray-900 dark:text-white">
                        <tr>
                            <td class="px-4 py-3.5" colspan="3">TOTAL KESELURUHAN</td>
                            <td class="px-4 py-3.5 text-center">{{ $summary['total_sold_room_nights'] }} malam</td>
                            <td class="px-4 py-3.5 text-center">{{ $summary['total_available_room_nights'] }} malam</td>
                            <td class="px-4 py-3.5 font-bold text-brand-600 dark:text-brand-400">
                                {{ $summary['average_occupancy_rate'] }}%
                            </td>
                            <td class="px-4 py-3.5 text-center">{{ $summary['total_reservations'] }} booking</td>
                            <td class="px-4 py-3.5 text-center">{{ $summary['total_guests'] }} tamu</td>
                            <td class="px-4 py-3.5 text-right text-brand-600 dark:text-brand-400">
                                Rp {{ number_format($summary['total_room_revenue'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
