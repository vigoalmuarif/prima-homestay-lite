@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">

        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 mb-1">
                    <a href="{{ route('dashboard') }}" class="hover:text-brand-500">Dashboard</a>
                    <span>/</span>
                    <span class="text-gray-800 dark:text-gray-200 font-medium">Jatah Makan</span>
                </div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Jatah Makan Homestay Per Kamar
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Rekapitulasi pagu jatah makan kamar terisi berdasarkan alokasi tamu menginap per tanggal.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold {{ $isToday ? 'bg-brand-50 text-brand-700 dark:bg-brand-950/40 dark:text-brand-300 border border-brand-200 dark:border-brand-800' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                    <x-svg.calendar class="w-3.5 h-3.5" />
                    {{ $dateCarbon->translatedFormat('l, d F Y') }}
                    @if ($isToday)
                        <span class="w-1.5 h-1.5 rounded-full bg-brand-500 animate-pulse"></span>
                        (Hari Ini)
                    @endif
                </span>
            </div>
        </div>

        @if (session('success'))
            <div
                class="mb-5 p-4 rounded-xl border border-success-200 bg-success-50 text-success-800 dark:bg-success-500/10 dark:border-success-500/20 dark:text-success-400 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-success-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-5 p-4 rounded-xl border border-error-200 bg-error-50 text-error-800 dark:bg-error-500/10 dark:border-error-500/20 dark:text-error-400 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-error-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Filter Bar: Navigasi Tanggal & Pencarian -->
        <div
            class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('meal-allowances.index') }}" method="GET"
                class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">

                <!-- Navigasi Tanggal Cepat & Input Date Picker -->
                <div class="flex flex-wrap items-center gap-2">
                    <div
                        class="inline-flex rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-0.5 shadow-xs">
                        <a href="{{ route('meal-allowances.index', ['date' => $prevDate, 'search' => $search]) }}"
                            class="px-2.5 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700 rounded-lg transition inline-flex items-center gap-1"
                            title="Hari Sebelumnya ({{ $prevDate }})">
                            <x-svg.chevron-left class="w-3.5 h-3.5" />
                            <span class="hidden sm:inline">Kemarin</span>
                        </a>
                        <a href="{{ route('meal-allowances.index', ['date' => $todayDate, 'search' => $search]) }}"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg transition {{ $isToday ? 'bg-white dark:bg-gray-700 text-brand-600 dark:text-brand-400 shadow-xs' : 'text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700' }}">
                            Hari Ini
                        </a>
                        <a href="{{ route('meal-allowances.index', ['date' => $nextDate, 'search' => $search]) }}"
                            class="px-2.5 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700 rounded-lg transition inline-flex items-center gap-1"
                            title="Hari Berikutnya ({{ $nextDate }})">
                            <span class="hidden sm:inline">Besok</span>
                            <x-svg.chevron-right class="w-3.5 h-3.5" />
                        </a>
                    </div>

                    <div class="relative">
                        <input type="date" name="date" value="{{ $targetDate }}"
                            class="h-10 rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <!-- Input Pencarian (Dengan Ikon dan Placeholder Rapi Sesuai Desain TailAdmin) -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative flex-1 sm:w-72">
                        <span
                            class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400 dark:text-gray-500">
                            <x-svg.search class="w-4 h-4" />
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                            placeholder="Cari nomor kamar, tipe, atau nama tamu..."
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 py-2 text-xs text-gray-800 placeholder:text-gray-400 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500" />
                    </div>

                    <button type="submit"
                        class="h-10 px-4 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition shadow-xs">
                        Terapkan
                    </button>

                    @if ($search !== '' || !$isToday)
                        <a href="{{ route('meal-allowances.index') }}"
                            class="h-10 px-3 inline-flex items-center text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 transition">
                            Reset
                        </a>
                    @endif
                </div>

            </form>
        </div>

        <!-- Ringkasan Cepat (KPI Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <!-- Card 1: Okupansi -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Kamar Terisi</span>
                    <span class="p-1.5 rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <x-svg.calendar class="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $summary['occupied_rooms'] }} <span class="text-xs font-normal text-gray-500">/
                        {{ $summary['total_rooms'] }} Kamar</span>
                </div>
                <div class="mt-1 text-[11px] text-gray-400">
                    Pada {{ $dateCarbon->translatedFormat('d M Y') }}
                </div>
            </div>

            <!-- Card 2: Jumlah Tamu Menginap -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Tamu Menginap</span>
                    <span class="p-1.5 rounded-lg bg-purple-50 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400">
                        <x-svg.users class="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $summary['total_guests'] }} <span class="text-xs font-normal text-gray-500">Orang</span>
                </div>
                <div class="mt-1 text-[11px] text-gray-400">
                    Total orang yang berhak jatah makan
                </div>
            </div>

            <!-- Card 3: Total Pagu Jatah Hari Ini -->
            <div
                class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Total Pagu Hari Ini</span>
                    <span
                        class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                        <x-svg.box class="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    Rp {{ number_format($summary['total_allowance'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-[11px] text-gray-400">
                    Total jatah makan seluruh kamar aktif
                </div>
            </div>
        </div>

        <!-- Tabel Jatah Makan: Hanya Menampilkan Kamar Terisi (Kamar+Tipe, Tamu, Jumlah Tamu, Pagu/Harga, Total) -->
        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white/90">
                        Daftar Jatah Makan Kamar Terisi ({{ count($roomRows) }} Kamar)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Menampilkan kamar berpenghuni, tipe kamar, nama tamu, jumlah tamu, pagu per orang, dan total jatah
                        makan kamar.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead>
                        <tr
                            class="border-b border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-800/40 text-gray-500 dark:text-gray-400 font-semibold uppercase tracking-wider text-[11px]">
                            <th class="py-4 px-4 text-start">Kamar &amp; Tipe Kamar</th>
                            <th class="py-4 px-4 text-start">Tamu</th>
                            <th class="py-4 px-4 text-center">Jumlah Tamu</th>
                            <th class="py-4 px-4 text-end">Pagu / Harga Jatah</th>
                            <th class="py-4 px-4 text-end">Total Jatah Kamar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($roomRows as $row)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition">
                                <!-- 1. Kamar & Tipe Kamar (Tampilan Rapi: Badge Kamar Berbingkai + Tipe Kamar & Lantai) -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="px-3 py-1.5 rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-950/50 dark:text-brand-300 border border-brand-200 dark:border-brand-800 font-bold text-xs inline-flex items-center justify-center shadow-2xs shrink-0">
                                            Kamar {{ $row['room']->room_number }}
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="font-bold text-gray-900 dark:text-white text-xs">
                                                {{ $row['room_type_name'] }}
                                            </span>
                                            <span class="text-[11px] text-gray-400 mt-0.5">
                                                Lantai {{ $row['room']->floor }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- 2. Tamu -->
                                <td class="py-3.5 px-4">
                                    <div>
                                        <div class="font-semibold text-gray-900 dark:text-white flex items-center gap-1.5">
                                            {{ $row['guest']->name ?? 'Tamu' }}
                                            @if ($row['reservation']->status->value === 'checked_in')
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    In-House
                                                </span>
                                            @elseif ($row['reservation']->status->value === 'confirmed')
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                                                    Booking
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-gray-400 mt-0.5">
                                            <a href="{{ route('reservations.show', $row['reservation']) }}"
                                                class="text-brand-500 hover:underline">
                                                #{{ $row['reservation']->reservation_number }}
                                            </a>
                                        </div>
                                    </div>
                                </td>

                                <!-- 3. Jumlah Tamu -->
                                <td class="py-3.5 px-4 text-center">
                                    <span
                                        class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                        {{ $row['guest_count'] }} Orang
                                    </span>
                                </td>

                                <!-- 4. Pagu / Harga Sesuai yang Didapat -->
                                <td class="py-3.5 px-4 text-end">
                                    <div class="font-semibold text-gray-900 dark:text-white">
                                        Rp {{ number_format($row['allowance_per_person'], 0, ',', '.') }}
                                    </div>
                                    <div class="text-[11px] text-gray-400">
                                        per orang / hari
                                    </div>
                                </td>

                                <!-- 5. Total Jatah Kamar -->
                                <td class="py-3.5 px-4 text-end">
                                    <div class="font-bold text-sm text-brand-600 dark:text-brand-400">
                                        Rp {{ number_format($row['daily_allowance'], 0, ',', '.') }}
                                    </div>
                                    <div class="text-[11px] text-gray-400">
                                        Rp {{ number_format($row['allowance_per_person'], 0, ',', '.') }} ×
                                        {{ $row['guest_count'] }} orang
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-4 text-center">
                                    <div
                                        class="flex flex-col items-center justify-center max-w-sm mx-auto text-gray-400 dark:text-gray-500">
                                        <div
                                            class="w-12 h-12 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400 mb-3">
                                            <x-svg.calendar class="w-6 h-6" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">Tidak ada kamar terisi pada tanggal ini</p>
                                        <p class="text-xs text-gray-400 mt-1">Semua kamar dalam status kosong atau belum ada tamu menginap pada {{ $dateCarbon->translatedFormat('d F Y') }}.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <!-- Footer Baris Total -->
                    @if (count($roomRows) > 0)
                        <tfoot
                            class="border-t-2 border-gray-200 bg-gray-50/80 dark:border-gray-700 dark:bg-gray-800/60 font-bold text-gray-900 dark:text-white">
                            <tr>
                                <td class="py-3 px-4">
                                    TOTAL HOMESTAY
                                </td>
                                <td class="py-3 px-4 text-gray-600 dark:text-gray-300 font-semibold">
                                    {{ $summary['occupied_rooms'] }} Kamar Terisi
                                </td>
                                <td class="py-3 px-4 text-center text-purple-600 dark:text-purple-400 font-bold">
                                    {{ $summary['total_guests'] }} Orang
                                </td>
                                <td class="py-3 px-4 text-end text-gray-400 font-normal">
                                    -
                                </td>
                                <td class="py-3 px-4 text-end text-sm text-brand-600 dark:text-brand-400 font-bold">
                                    Rp {{ number_format($summary['total_allowance'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    </div>
@endsection
