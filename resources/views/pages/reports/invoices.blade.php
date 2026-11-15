@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6 space-y-6">
        <!-- Header & Breadcrumb -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Laporan Tagihan & Piutang Homestay
                </h2>
                <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Daftar faktur penagihan reservasi, status pelunasan tamu, dan saldo piutang outstanding.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('reports.invoices', array_merge(request()->all(), ['export' => 'excel'])) }}"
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

        <!-- Filter Periode & Status Laporan (Strictly using x-ui.select) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs print:hidden">
            <form action="{{ route('reports.invoices') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Dari Tanggal
                    </label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Sampai Tanggal
                    </label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                        Status Pelunasan
                    </label>
                    <x-ui.select name="status" :defaultValue="$statusFilter ?? ''">
                        <x-ui.select.trigger class="h-11 w-full rounded-xl">
                            <x-ui.select.value placeholder="Semua Status" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Status</x-ui.select.item>
                            <x-ui.select.item value="paid">Lunas (Paid)</x-ui.select.item>
                            <x-ui.select.item value="partially_paid">Sebagian (Partially Paid)</x-ui.select.item>
                            <x-ui.select.item value="unpaid">Belum Lunas (Unpaid)</x-ui.select.item>
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <div class="lg:col-span-3 flex items-center gap-2">
                    <a href="{{ route('reports.invoices') }}"
                        class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition shadow-theme-xs"
                        title="Reset Filter">
                        <x-svg.x class="w-3.5 h-3.5" />
                        <span class="ml-1">Reset</span>
                    </a>
                    <button type="submit"
                        class="h-11 flex-1 px-5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs inline-flex items-center justify-center gap-1.5">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- KPI Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Nilai Tagihan (Billed)</span>
                <h3 class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                    Rp {{ number_format($summary['total_billed'], 0, ',', '.') }}
                </h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Dari {{ $summary['total_invoices'] }} faktur invoice
                </p>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 md:p-5 dark:border-emerald-950/50 dark:bg-emerald-950/10 shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Total Pembayaran Masuk</span>
                <h3 class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-400">
                    Rp {{ number_format($summary['total_paid'], 0, ',', '.') }}
                </h3>
                <p class="mt-1 text-[11px] text-emerald-600/80 dark:text-emerald-400/80">
                    Telah diverifikasi dan disetor
                </p>
            </div>

            <div class="rounded-2xl border border-amber-100 bg-amber-50/50 p-4 md:p-5 dark:border-amber-950/50 dark:bg-amber-950/10 shadow-theme-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Total Piutang Outstanding</span>
                <h3 class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-400">
                    Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}
                </h3>
                <p class="mt-1 text-[11px] text-amber-600/80 dark:text-amber-400/80">
                    Sisa tagihan yang belum dilunasi tamu
                </p>
            </div>
        </div>

        <!-- Tabel Daftar Tagihan & Piutang -->
        <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Daftar Faktur Tagihan</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50/75 dark:bg-white/[0.02] border-b border-gray-100 dark:border-gray-800 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3.5">No. Invoice</th>
                            <th class="px-4 py-3.5">Tanggal</th>
                            <th class="px-4 py-3.5">Nama Tamu</th>
                            <th class="px-4 py-3.5">No. Booking</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-right">Grand Total</th>
                            <th class="px-4 py-3.5 text-right">Terbayar</th>
                            <th class="px-4 py-3.5 text-right">Sisa Piutang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                        @forelse ($rows as $r)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-colors">
                                <td class="px-4 py-3.5 font-bold text-brand-600 dark:text-brand-400 whitespace-nowrap">
                                    <a href="{{ route('invoices.show', $r['id']) }}" class="hover:underline">
                                        {{ $r['invoice_number'] }}
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($r['invoice_date'])->translatedFormat('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-white">
                                    {{ $r['guest_name'] }}
                                </td>
                                <td class="px-4 py-3.5 text-gray-500 dark:text-gray-400">
                                    {{ $r['reservation_number'] }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $r['status'] === 'paid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : ($r['status'] === 'partially_paid' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400') }}">
                                        {{ str_replace('_', ' ', $r['status']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold text-gray-900 dark:text-white">
                                    Rp {{ number_format($r['grand_total'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold text-emerald-600 dark:text-emerald-400">
                                    Rp {{ number_format($r['paid_amount'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold {{ $r['outstanding_balance'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }}">
                                    {{ $r['outstanding_balance'] > 0 ? 'Rp ' . number_format($r['outstanding_balance'], 0, ',', '.') : 'LUNAS' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                                    Tidak ada catatan faktur invoice pada kriteria filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50/90 dark:bg-white/[0.04] border-t-2 border-gray-200 dark:border-gray-800 font-bold text-xs text-gray-900 dark:text-white">
                        <tr>
                            <td class="px-4 py-3.5" colspan="5">TOTAL KESELURUHAN</td>
                            <td class="px-4 py-3.5 text-right text-gray-900 dark:text-white">
                                Rp {{ number_format($summary['total_billed'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 text-right text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($summary['total_paid'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 text-right text-amber-600 dark:text-amber-400">
                                Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
