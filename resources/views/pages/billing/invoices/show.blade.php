@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showPaymentModal: false,
        showVoidInvoiceModal: false,
        showVoidPaymentModal: false,
        voidPaymentUrl: '',
        voidPaymentNumber: '',
        openVoidPaymentModal(url, number) {
            this.voidPaymentUrl = url;
            this.voidPaymentNumber = number;
            this.showVoidPaymentModal = true;
        }
    }">
        <!-- Breadcrumb & Top Bar -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-1">
                    <a href="{{ route('invoices.index') }}" class="hover:text-brand-500">Daftar Bill</a>
                    <span>/</span>
                    <span class="text-gray-800 dark:text-white font-medium">{{ $invoice->invoice_number }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                        Bill Tagihan #{{ $invoice->invoice_number }}
                    </h2>
                    <span
                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $invoice->status->badgeClass() }}">
                        {{ $invoice->status->label() }}
                    </span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('invoices.index') }}"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                    ← Kembali
                </a>

                @if ($invoice->reservation)
                    <a href="{{ route('reservations.show', $invoice->reservation) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                        <x-svg.calendar class="w-4 h-4 text-gray-500" />
                        Reservasi #{{ $invoice->reservation->reservation_number }}
                    </a>
                @endif

                {{-- <a href="{{ route('invoices.print', $invoice) }}" target="_blank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                    <x-svg.page class="w-4 h-4 text-gray-500" />
                    Cetak Bill (Thermal)
                </a> --}}

                @if ($invoice->status->value !== 'void')
                    @if ($invoice->outstanding_balance > 0)
                        <button type="button" @click="showPaymentModal = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-theme-xs transition">
                            <x-svg.plus class="w-4 h-4" />
                            Catat Pembayaran
                        </button>
                    @endif

                    <button type="button" @click="showVoidInvoiceModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 rounded-xl transition">
                        <x-svg.x class="w-4 h-4" />
                        Batalkan (Void)
                    </button>
                @elseif ($invoice->reservation)
                    <form action="{{ route('invoices.generate', $invoice->reservation) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-theme-xs transition">
                            <x-svg.plus class="w-4 h-4" />
                            Buat Bill Baru Pengganti
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Flash Messages -->
        @if (session('success'))
            <div
                class="mb-6 p-4 rounded-xl border border-success-200 bg-success-50 text-success-800 dark:bg-success-500/10 dark:border-success-500/20 dark:text-success-400 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-success-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-6 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if (session('info'))
            <div
                class="mb-6 p-4 rounded-xl border border-blue-200 bg-blue-50 text-blue-800 dark:bg-blue-500/10 dark:border-blue-500/20 dark:text-blue-400 flex items-center gap-3">
                <x-svg.info-circle class="w-5 h-5 text-blue-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('info') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="mb-6 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400">
                <div class="flex items-center gap-2 mb-1">
                    <x-svg.alert class="w-5 h-5 text-red-600 shrink-0" />
                    <span class="text-sm font-bold">Terjadi Kesalahan:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ml-6">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($invoice->status->value === 'void')
            <div
                class="mb-6 p-4 rounded-xl border border-red-300 bg-red-50 text-red-900 dark:bg-red-950/30 dark:border-red-700/50 dark:text-red-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
                    <div>
                        <span class="text-sm font-bold">Bill Dibatalkan (Void)</span>
                        <p class="text-xs text-red-800 dark:text-red-300 mt-1 leading-relaxed">
                            Bill ini telah dibatalkan pada <strong>{{ $invoice->voided_at?->format('d M Y, H:i') }}
                                WIB</strong> oleh <strong>{{ $invoice->voider?->name ?? 'Sistem' }}</strong>.
                            <br>Alasan: <em>"{{ $invoice->void_reason }}"</em>
                        </p>
                    </div>
                </div>
                @if ($invoice->reservation)
                    <form action="{{ route('invoices.generate', $invoice->reservation) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-theme-xs transition">
                            <x-svg.plus class="w-4 h-4" />
                            Terbitkan Bill Baru Pengganti
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <!-- Grid Layout Content -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Utama: Rincian Item Tagihan & Riwayat Pembayaran -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Card 1: Rincian Item Faktur -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                            <x-svg.page class="w-5 h-5 text-gray-400" />
                            Rincian Item Tagihan ({{ $invoice->items->count() }} Item)
                        </h3>
                        <span class="text-xs text-gray-400">Snapshot Harga Terkunci</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 dark:border-gray-800 text-gray-500 dark:text-gray-400">
                                    <th class="py-2.5 px-3 text-start font-semibold">Deskripsi Item</th>
                                    <th class="py-2.5 px-3 text-center font-semibold">Qty</th>
                                    <th class="py-2.5 px-3 text-end font-semibold">Tarif Satuan</th>
                                    <th class="py-2.5 px-3 text-end font-semibold">Diskon</th>
                                    <th class="py-2.5 px-3 text-end font-semibold">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($invoice->items as $item)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01]">
                                        <td class="py-3 px-3">
                                            <div class="font-semibold text-gray-900 dark:text-white">
                                                {{ $item->description_snapshot ?? $item->item_description }}
                                            </div>
                                            @if ($item->notes)
                                                <div class="text-[11px] text-gray-500 dark:text-gray-400 italic mt-0.5">
                                                    {{ $item->notes }}
                                                </div>
                                            @endif
                                            <div class="text-[10px] text-gray-400 capitalize mt-0.5">
                                                Sumber: {{ str_replace('_', ' ', $item->source_type ?? 'Manual') }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-center text-gray-700 dark:text-gray-300">
                                            {{ $item->quantity }}
                                        </td>
                                        <td class="py-3 px-3 text-end text-gray-700 dark:text-gray-300">
                                            Rp
                                            {{ number_format($item->unit_price_snapshot ?? $item->unit_price, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-3 text-end text-gray-500 dark:text-gray-400">
                                            @if ($item->discount_amount > 0)
                                                - Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-end font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($item->line_total ?? $item->subtotal, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-gray-400">
                                            Belum ada item tagihan terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot
                                class="border-t-2 border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-white/[0.02]">
                                <tr>
                                    <td colspan="4"
                                        class="py-2.5 px-3 text-end font-semibold text-gray-600 dark:text-gray-400">
                                        Subtotal
                                    </td>
                                    <td class="py-2.5 px-3 text-end font-bold text-gray-900 dark:text-white">
                                        Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if (($invoice->discount_total ?? ($invoice->discount_amount ?? 0)) > 0)
                                    <tr>
                                        <td colspan="4"
                                            class="py-2 px-3 text-end font-semibold text-gray-600 dark:text-gray-400">
                                            Total Diskon
                                        </td>
                                        <td class="py-2 px-3 text-end font-bold text-emerald-600 dark:text-emerald-400">
                                            - Rp
                                            {{ number_format($invoice->discount_total ?? $invoice->discount_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                                @if (($invoice->tax_total ?? 0) > 0)
                                    <tr>
                                        <td colspan="4"
                                            class="py-2 px-3 text-end font-semibold text-gray-600 dark:text-gray-400">
                                            Pajak
                                        </td>
                                        <td class="py-2 px-3 text-end font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($invoice->tax_total, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td colspan="4"
                                        class="py-3 px-3 text-end text-base font-bold text-gray-900 dark:text-white">
                                        Grand Total Tagihan
                                    </td>
                                    <td class="py-3 px-3 text-end text-base font-bold text-brand-600 dark:text-brand-400">
                                        Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Card 2: Riwayat Transaksi Pembayaran -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                            <x-svg.check-circle class="w-5 h-5 text-emerald-600" />
                            Riwayat Pembayaran ({{ $invoice->payments->count() }} Transaksi)
                        </h3>
                        @if ($invoice->status->value !== 'void' && $invoice->outstanding_balance > 0)
                            <button type="button" @click="showPaymentModal = true"
                                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-theme-xs transition">
                                <x-svg.plus class="w-3.5 h-3.5" />
                                Bayar Sekarang
                            </button>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 dark:border-gray-800 text-gray-500 dark:text-gray-400">
                                    <th class="py-2.5 px-3 text-start font-semibold">No. Pembayaran</th>
                                    <th class="py-2.5 px-3 text-start font-semibold">Waktu &amp; Metode</th>
                                    <th class="py-2.5 px-3 text-start font-semibold">Referensi</th>
                                    <th class="py-2.5 px-3 text-start font-semibold">Petugas</th>
                                    <th class="py-2.5 px-3 text-center font-semibold">Status</th>
                                    <th class="py-2.5 px-3 text-end font-semibold">Nominal</th>
                                    <th class="py-2.5 px-3 text-end font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($invoice->payments as $payment)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.01]">
                                        <td
                                            class="py-3 px-3 whitespace-nowrap font-semibold text-gray-900 dark:text-white">
                                            {{ $payment->payment_number }}
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <div class="font-medium text-gray-800 dark:text-gray-200">
                                                {{ $payment->paymentMethod?->name ?? 'Tunai' }}
                                            </div>
                                            <div class="text-[11px] text-gray-400">
                                                {{ $payment->paid_at->format('d M Y, H:i') }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-gray-600 dark:text-gray-400">
                                            {{ $payment->reference_number ?? '-' }}
                                        </td>
                                        <td class="py-3 px-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                            {{ $payment->receiver?->name ?? 'Frontdesk' }}
                                        </td>
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $payment->status->badgeClass() }}">
                                                {{ $payment->status->label() }}
                                            </span>
                                        </td>
                                        <td
                                            class="py-3 px-3 text-end whitespace-nowrap font-bold {{ $payment->status->value === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400 line-through' }}">
                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-3 text-end whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                {{-- <a href="{{ route('payments.receipt', $payment) }}" target="_blank"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-lg text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 transition"
                                                    title="Cetak Struk Pembayaran Kasir (Thermal)">
                                                    <x-svg.page class="w-3.5 h-3.5" />
                                                    Struk Bayar
                                                </a> --}}

                                                @if ($payment->status->value === 'completed' && $invoice->status->value !== 'void')
                                                    <button type="button"
                                                        @click="openVoidPaymentModal('{{ route('payments.void', $payment) }}', '{{ $payment->payment_number }}')"
                                                        class="inline-flex items-center px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition"
                                                        title="Batalkan Pembayaran Ini">
                                                        <x-svg.x class="w-3.5 h-3.5" />
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @if ($payment->status->value === 'void' && $payment->void_reason)
                                        <tr class="bg-red-50/50 dark:bg-red-950/20">
                                            <td colspan="7" class="py-1.5 px-3 text-xs text-red-600 dark:text-red-400">
                                                <span class="font-semibold">Alasan Void:</span>
                                                {{ $payment->void_reason }}
                                                (Dibatalkan oleh: {{ $payment->voider?->name ?? 'Sistem' }},
                                                {{ $payment->voided_at?->format('d M Y, H:i') }})
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-gray-400">
                                            Belum ada pembayaran yang dicatat untuk faktur ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Kolom Samping (Sidebar 4 Kolom): Ringkasan Keuangan & Info Tamu -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Ringkasan Status & Saldo Pelunasan -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3
                        class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                        Status &amp; Saldo Tagihan
                    </h3>

                    <div class="space-y-3 text-xs sm:text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 dark:text-gray-400">Status Faktur:</span>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $invoice->status->badgeClass() }}">
                                {{ $invoice->status->label() }}
                            </span>
                        </div>

                        <div class="flex justify-between items-center text-gray-700 dark:text-gray-300">
                            <span>Total Tagihan:</span>
                            <span class="font-bold text-gray-900 dark:text-white">
                                Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex justify-between items-center text-emerald-600 dark:text-emerald-400">
                            <span>Sudah Dibayar:</span>
                            <span class="font-bold">
                                Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="border-t border-gray-100 dark:border-gray-800 pt-3 flex justify-between items-center">
                            <span class="font-bold text-gray-900 dark:text-white">Sisa Tagihan (Outstanding):</span>
                            <span
                                class="text-base font-extrabold {{ $invoice->outstanding_balance > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                Rp {{ number_format($invoice->outstanding_balance, 0, ',', '.') }}
                            </span>
                        </div>

                        @if ($invoice->outstanding_balance == 0 && $invoice->grand_total > 0 && $invoice->status->value !== 'void')
                            <div
                                class="mt-2 p-3 rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-400 text-xs font-medium flex items-center gap-2">
                                <x-svg.check-circle class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <span>Tagihan ini sudah <strong>LUNAS</strong> sepenuhnya.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Informasi Tamu & Pemesan -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3
                        class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3 flex items-center gap-2">
                        <x-svg.user class="w-4 h-4 text-gray-400" />
                        Data Tamu Pemesan
                    </h3>

                    @php
                        $guest = $invoice->reservation?->primaryGuest;
                    @endphp

                    @if ($guest)
                        <div class="space-y-2 text-xs">
                            <div>
                                <span class="text-gray-400 block">Nama Lengkap:</span>
                                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $guest->name }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">Nomor Telepon:</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">{{ $guest->phone }}</span>
                            </div>
                            @if ($guest->email)
                                <div>
                                    <span class="text-gray-400 block">Email:</span>
                                    <span class="text-gray-700 dark:text-gray-300">{{ $guest->email }}</span>
                                </div>
                            @endif
                            @if ($guest->identity_number)
                                <div>
                                    <span class="text-gray-400 block">No. Identitas (KTP/Passport):</span>
                                    <span class="text-gray-700 dark:text-gray-300">{{ $guest->identity_number }}</span>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-gray-400 italic">Data tamu umum atau tidak terhubung reservasi.</p>
                    @endif
                </div>

                <!-- Informasi Reservasi Terkait -->
                @if ($invoice->reservation)
                    <div
                        class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                        <h3
                            class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3 flex items-center gap-2">
                            <x-svg.calendar class="w-4 h-4 text-gray-400" />
                            Detail Booking Reservasi
                        </h3>

                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between">
                                <span class="text-gray-400">No. Reservasi:</span>
                                <a href="{{ route('reservations.show', $invoice->reservation) }}"
                                    class="font-bold text-brand-600 dark:text-brand-400 hover:underline">
                                    {{ $invoice->reservation->reservation_number }}
                                </a>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Jadwal Check-in:</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">
                                    {{ $invoice->reservation->check_in_date->format('d M Y') }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Jadwal Check-out:</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">
                                    {{ $invoice->reservation->check_out_date->format('d M Y') }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Durasi Menginap:</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">
                                    {{ $invoice->reservation->total_nights }} Malam
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-400">Status Reservasi:</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200 capitalize">
                                    {{ $invoice->reservation->status->label() }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Metadata Audit & Pembuat -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] text-xs space-y-2 text-gray-500 dark:text-gray-400">
                    <div>
                        <span class="block text-gray-400">Diterbitkan oleh:</span>
                        <span
                            class="font-medium text-gray-800 dark:text-gray-200">{{ $invoice->creator?->name ?? 'Frontdesk' }}</span>
                    </div>
                    <div>
                        <span class="block text-gray-400">Tanggal Faktur:</span>
                        <span>{{ $invoice->invoice_date->format('d M Y, H:i') }} WIB</span>
                    </div>
                    @if ($invoice->due_date)
                        <div>
                            <span class="block text-gray-400">Batas Jatuh Tempo:</span>
                            <span>{{ $invoice->due_date->format('d M Y') }}</span>
                        </div>
                    @endif
                </div>

            </div>
        </div>

        <!-- MODAL CATAT PEMBAYARAN -->
        <div x-show="showPaymentModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs"
            @click.self="showPaymentModal = false" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" style="display: none;">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4 dark:border-gray-800">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <x-svg.plus class="w-5 h-5 text-emerald-600" />
                        Catat Pembayaran Baru
                    </h3>
                    <button type="button" @click="showPaymentModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="w-5 h-5" />
                    </button>
                </div>

                <form action="{{ route('invoices.payments.store', $invoice) }}" method="POST" x-data="{ amount: '{{ old('amount', $invoice->outstanding_balance) }}' }">
                    @csrf
                    <div class="space-y-4 text-sm">
                        <!-- Sisa Tagihan Info Box -->
                        <div
                            class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 flex justify-between items-center text-xs">
                            <div>
                                <span class="block text-amber-800 dark:text-amber-300 font-medium">Sisa Tagihan
                                    Faktur:</span>
                                <span class="text-[11px] text-amber-600 dark:text-amber-400">Total yang belum
                                    terlunasi</span>
                            </div>
                            <span class="text-base font-bold text-amber-700 dark:text-amber-400">
                                Rp {{ number_format($invoice->outstanding_balance, 0, ',', '.') }}
                            </span>
                        </div>

                        <!-- Metode Pembayaran -->
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Metode Pembayaran <span class="text-red-500">*</span>
                            </label>
                            <x-ui.select name="payment_method_id" :defaultValue="old('payment_method_id', (string) ($paymentMethods->first()?->id ?? ''))">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="-- Pilih Metode Pembayaran --" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    @foreach ($paymentMethods as $pm)
                                        <x-ui.select.item value="{{ (string) $pm->id }}">
                                            {{ $pm->name }} ({{ strtoupper($pm->type ?? 'Cash/Transfer') }})
                                        </x-ui.select.item>
                                    @endforeach
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>

                        <!-- Nominal Pembayaran -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label
                                    class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                                    Nominal Pembayaran <span class="text-red-500">*</span>
                                </label>
                                <button type="button" @click="amount = '{{ $invoice->outstanding_balance }}'"
                                    class="text-xs font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-700 dark:hover:text-brand-300 transition hover:underline">
                                    Bayar Penuh (Pelunasan)
                                </button>
                            </div>
                            <div
                                class="flex rounded-xl border border-gray-300 bg-white shadow-theme-xs transition focus-within:border-brand-500 focus-within:ring-3 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800">
                                <span
                                    class="inline-flex items-center px-4 rounded-s-xl bg-gray-50 border-r border-gray-200 text-xs sm:text-sm font-bold text-gray-600 dark:bg-gray-900/50 dark:border-gray-700 dark:text-gray-400 select-none">
                                    Rp
                                </span>
                                <input type="number" name="amount" x-model="amount" min="1"
                                    max="{{ $invoice->outstanding_balance }}" required placeholder="0"
                                    class="h-11 w-full rounded-e-xl border-none bg-transparent px-3.5 text-sm sm:text-base font-bold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0 dark:text-white [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
                            </div>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                Maksimal pelunasan: Rp {{ number_format($invoice->outstanding_balance, 0, ',', '.') }}
                            </p>
                        </div>

                        <!-- Tanggal & Jam Pembayaran -->
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Tanggal &amp; Waktu Pembayaran <span class="text-red-500">*</span>
                            </label>
                            <input type="datetime-local" name="paid_at"
                                value="{{ old('paid_at', now('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>

                        <!-- Nomor Referensi / Transaksi -->
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Nomor Referensi / Bukti Transfer (Opsional)
                            </label>
                            <input type="text" name="reference_number" value="{{ old('reference_number') }}"
                                placeholder="Contoh: REF-BCA-889123 atau nomor slip"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>

                        <!-- Catatan -->
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Catatan Pembayaran (Opsional)
                            </label>
                            <textarea name="notes" rows="2"
                                placeholder="Catatan tambahan pembayaran (misal DP 50%, pelunasan saat checkout)..."
                                class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div
                        class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button type="button" @click="showPaymentModal = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-theme-xs transition">
                            Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL VOID FAKTUR -->
        <div x-show="showVoidInvoiceModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showVoidInvoiceModal = false">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4 dark:border-gray-800">
                    <h3 class="text-lg font-bold text-red-600 flex items-center gap-2">
                        <x-svg.alert class="w-5 h-5" />
                        Batalkan Faktur (Void)
                    </h3>
                    <button type="button" @click="showVoidInvoiceModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="w-5 h-5" />
                    </button>
                </div>

                <form action="{{ route('invoices.void', $invoice) }}" method="POST">
                    @csrf
                    <p class="text-xs text-gray-600 dark:text-gray-400 mb-4 leading-relaxed">
                        Perhatian: Membatalkan faktur akan mengubah status menjadi <strong>VOID</strong> dan membatalkan
                        seluruh transaksi pembayaran terkait. Tindakan ini tidak dapat diurungkan.
                    </p>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alasan Pembatalan Faktur <span class="text-red-500">*</span>
                        </label>
                        <textarea name="void_reason" rows="3" required placeholder="Tuliskan alasan pembatalan faktur secara jelas..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-red-500 focus:ring-3 focus:ring-red-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>

                    <div
                        class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button type="button" @click="showVoidInvoiceModal = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                            Tutup
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl shadow-theme-xs transition">
                            Konfirmasi Void Faktur
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL VOID PEMBAYARAN -->
        <div x-show="showVoidPaymentModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" style="display: none;">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showVoidPaymentModal = false">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4 dark:border-gray-800">
                    <h3 class="text-lg font-bold text-red-600 flex items-center gap-2">
                        <x-svg.alert class="w-5 h-5" />
                        Batalkan Transaksi Pembayaran
                    </h3>
                    <button type="button" @click="showVoidPaymentModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="w-5 h-5" />
                    </button>
                </div>

                <form :action="voidPaymentUrl" method="POST">
                    @csrf
                    <p class="text-xs text-gray-600 dark:text-gray-400 mb-4 leading-relaxed">
                        Anda akan membatalkan pembayaran dengan nomor transaksi <strong
                            x-text="voidPaymentNumber"></strong>. Nominal pembayaran akan dikembalikan menjadi sisa piutang
                        faktur.
                    </p>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alasan Pembatalan Pembayaran <span class="text-red-500">*</span>
                        </label>
                        <textarea name="void_reason" rows="3" required
                            placeholder="Tuliskan alasan pembatalan pembayaran (salah nominal, salah rekening, dll)..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-red-500 focus:ring-3 focus:ring-red-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>

                    <div
                        class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                        <button type="button" @click="showVoidPaymentModal = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                            Tutup
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl shadow-theme-xs transition">
                            Konfirmasi Void Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection
