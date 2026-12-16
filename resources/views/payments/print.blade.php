@extends('layouts.app')

@section('title', 'Cetak Daftar Pembayaran IPL · LokaIPL')

@section('content')
    {{-- Top Control Bar (Hidden on Print) --}}
    <div class="no-print mb-5 flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('payments.index', request()->query()) }}"
                class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
            >
                <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                <span>Kembali ke Pembayaran</span>
            </a>
            <span class="inline-flex items-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-semibold text-[#047857]">
                <i data-lucide="list-checks" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>{{ number_format($summary['transfer_count'], 0, ',', '.') }} transaksi ({{ number_format($summary['months_count'], 0, ',', '.') }} bln IPL) siap cetak</span>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label for="toggle-payment-manual-check" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#DCE9E2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] shadow-2xs cursor-pointer select-none hover:bg-[#F8FBF9]">
                <input
                    type="checkbox"
                    id="toggle-payment-manual-check"
                    data-print-toggle-class="hide-manual-check"
                    data-print-toggle-host="#payment-print-sheet"
                    checked
                    class="h-4 w-4 rounded accent-[#059669]"
                >
                <span>Kolom Cek Manual (☐)</span>
            </label>
            <label for="toggle-payment-signature" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#DCE9E2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] shadow-2xs cursor-pointer select-none hover:bg-[#F8FBF9]">
                <input
                    type="checkbox"
                    id="toggle-payment-signature"
                    data-print-toggle-target="#payment-print-signature"
                    checked
                    class="h-4 w-4 rounded accent-[#059669]"
                >
                <span>Baris Paraf &amp; Catatan</span>
            </label>
            <button
                type="button"
                data-print-page
                class="flex-1 sm:flex-none inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
            >
                <i data-lucide="printer" class="h-4 w-4 shrink-0 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    {{-- Standalone Printable Payment Control Sheet --}}
    <article id="payment-print-sheet" class="mx-auto max-w-5xl rounded-2xl border border-[#DCE9E2] bg-white p-4 sm:p-8 shadow-sm print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">
        <header class="border-b-2 border-[#047857] pb-3.5 print:pb-2.5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between print:flex-row print:items-end print:justify-between">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#059669]">Daftar Kontrol Manual · Pemasukan Iuran</p>
                <h1 class="mt-0.5 font-['Fraunces',serif] text-xl sm:text-2xl print:text-lg font-bold text-[#0F172A]">
                    Daftar Pembayaran IPL — {{ $setting->cluster_name }}
                </h1>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] print:text-[9px]">
                    @forelse ($filterBadges as $badge)
                        <span class="rounded-md border border-[#A7F3D0] bg-[#ECFDF5] px-2 py-0.5 font-semibold text-[#047857]">{{ $badge }}</span>
                    @empty
                        <span class="rounded-md border border-[#E2ECE7] bg-[#F8FBF9] px-2 py-0.5 font-semibold text-[#52606D]">Semua Periode &amp; Blok (Tanpa Filter)</span>
                    @endforelse
                </div>
            </div>
            <div class="text-left sm:text-right print:text-right text-[11px] print:text-[9px] text-[#52606D] shrink-0">
                <p class="font-semibold text-[#0F172A]">Dicetak: <span class="font-numeric">{{ now()->format('d/m/Y H:i') }}</span></p>
                <p>Dokumen rekonsiliasi manual kas masuk</p>
            </div>
        </header>

        {{-- Reconciliation Summary Strip --}}
        <section aria-label="Ringkasan pemasukan untuk kontrol manual" class="mt-4 print:mt-2.5 grid grid-cols-2 sm:grid-cols-4 print:grid-cols-4 gap-2.5 print:gap-2">
            <div class="rounded-xl print:rounded-lg border border-[#059669] bg-[#047857] p-3 print:p-2 text-white">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#D1FAE5]">Total Pemasukan</p>
                <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-extrabold whitespace-nowrap">{{ $billing->formatRupiah($summary['total_amount']) }}</p>
                <p class="mt-0.5 text-[10px] print:text-[8px] text-[#D1FAE5]">{{ number_format($summary['transfer_count'], 0, ',', '.') }} transfer · {{ number_format($summary['months_count'], 0, ',', '.') }} bln IPL</p>
            </div>
            <div class="rounded-xl print:rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] p-3 print:p-2">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#047857]">Kas Tunai / Cash</p>
                <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-bold text-[#047857] whitespace-nowrap">{{ $billing->formatRupiah($summary['cash_total']) }}</p>
                <p class="mt-0.5 text-[10px] print:text-[8px] text-[#047857]/80">{{ number_format($summary['cash_count'], 0, ',', '.') }} transaksi tunai</p>
            </div>
            <div class="rounded-xl print:rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] p-3 print:p-2">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#0369A1]">Transfer Bank / Non-Tunai</p>
                <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-bold text-[#0369A1] whitespace-nowrap">{{ $billing->formatRupiah($summary['bank_total']) }}</p>
                <p class="mt-0.5 text-[10px] print:text-[8px] text-[#0369A1]/80">{{ number_format($summary['bank_count'], 0, ',', '.') }} transaksi non-tunai</p>
            </div>
            <div class="rounded-xl print:rounded-lg border border-[#E2ECE7] bg-[#F8FBF9] p-3 print:p-2">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#52606D]">Keterangan Tambahan</p>
                @if ($summary['total_discount'] > 0 || $summary['total_extra_fund'] > 0)
                    <p class="mt-1 font-numeric text-[11px] print:text-[8.5px] font-bold text-[#0F172A]">Diskon: {{ $billing->formatRupiah($summary['total_discount']) }}</p>
                    <p class="mt-0.5 font-numeric text-[11px] print:text-[8.5px] font-bold text-[#0369A1]">Dana Pengemb.: {{ $billing->formatRupiah($summary['total_extra_fund']) }}</p>
                @else
                    <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">{{ number_format($summary['months_count'], 0, ',', '.') }} Bulan</p>
                    <p class="mt-0.5 text-[10px] print:text-[8px] text-[#64748B]">Total periode IPL terbayar</p>
                @endif
            </div>
        </section>

        {{-- Full Unpaginated Table for Manual Audit --}}
        <div tabindex="0" role="region" aria-labelledby="payment-print-table-title" class="mt-4 print:mt-3 overflow-x-auto">
            <h2 id="payment-print-table-title" class="sr-only">Tabel lengkap pembayaran IPL untuk kontrol manual</h2>
            <table class="print-ledger-table w-full border-collapse text-xs print:text-[9.5px]">
                <thead>
                    <tr class="border-y-2 border-[#0F172A] bg-[#F1F6F3] text-left text-[10px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#0F172A]">
                        <th scope="col" class="w-8 px-2 py-2 print:py-1.5 text-center">No</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Kwitansi &amp; Ref</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Unit &amp; Nama Warga</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Periode IPL</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5 whitespace-nowrap">Tgl Bayar</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Metode</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5 text-right whitespace-nowrap">Nominal (Rp)</th>
                        <th scope="col" class="col-manual-check w-10 px-2 py-2 print:py-1.5 text-center">Cek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE9E2]">
                    @forelse ($transfers as $idx => $tx)
                        @php
                            $res = $tx['resident'];
                            $monthsCount = $tx['months_count'];
                        @endphp
                        <tr class="{{ $idx % 2 === 1 ? 'bg-[#FAFDFB]' : '' }}">
                            <td class="px-2 py-1.5 print:py-1 text-center font-numeric text-[#64748B]">{{ $idx + 1 }}</td>
                            <th scope="row" class="px-2 py-1.5 print:py-1 text-left font-numeric font-semibold text-[#334155] whitespace-nowrap">
                                <span>{{ $tx['receipt_number'] }}</span>
                                @if ($tx['reference_code'])
                                    <span class="block text-[9.5px] print:text-[8px] font-normal text-[#64748B]">Ref: {{ $tx['reference_code'] }}</span>
                                @endif
                            </th>
                            <td class="px-2 py-1.5 print:py-1">
                                <span class="font-numeric font-bold text-[#047857]">{{ $res?->unit_code ?? '-' }}</span>
                                <span class="font-semibold text-[#0F172A]"> · {{ $res?->name ?? '-' }}</span>
                                @if ($res?->payment_code)
                                    <span class="font-numeric text-[10px] print:text-[8px] text-[#0369A1]"> (#{{ $res->payment_code }})</span>
                                @endif
                                @if ($res?->block)
                                    <span class="block text-[10px] print:text-[8px] text-[#64748B]">{{ $res->block }}{{ $tx['notes'] ? ' · '.$tx['notes'] : '' }}</span>
                                @elseif ($tx['notes'])
                                    <span class="block text-[10px] print:text-[8px] text-[#64748B]">{{ $tx['notes'] }}</span>
                                @endif
                            </td>
                            <td class="px-2 py-1.5 print:py-1 text-[#0F172A]">
                                @if ($monthsCount <= 3)
                                    {{ implode(', ', $tx['month_short_labels']) }}
                                @else
                                    {{ $tx['month_short_labels'][0] }} – {{ $tx['month_short_labels'][$monthsCount - 1] }}
                                    <span class="font-numeric font-bold text-[#047857]">({{ $monthsCount }} bln)</span>
                                @endif
                            </td>
                            <td class="px-2 py-1.5 print:py-1 font-numeric text-[#334155] whitespace-nowrap">{{ $tx['paid_at']->format('d/m/Y') }}</td>
                            <td class="px-2 py-1.5 print:py-1 text-[#334155] whitespace-nowrap">{{ $tx['payment_method'] }}</td>
                            <td class="px-2 py-1.5 print:py-1 text-right font-numeric font-bold text-[#047857] whitespace-nowrap">
                                {{ $billing->formatRupiah($tx['total_amount']) }}
                                @if ($tx['total_discount'] > 0)
                                    <span class="block text-[9px] print:text-[7.5px] font-medium text-[#64748B]">Diskon -{{ $billing->formatRupiah($tx['total_discount']) }}</span>
                                @endif
                                @if ($tx['total_extra_fund'] > 0)
                                    <span class="block text-[9px] print:text-[7.5px] font-medium text-[#0369A1]">+Pengemb. {{ $billing->formatRupiah($tx['total_extra_fund']) }}</span>
                                @endif
                            </td>
                            <td class="col-manual-check px-2 py-1.5 print:py-1 text-center">
                                <span class="manual-check-box" aria-hidden="true"></span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-xs text-[#64748B]">
                                Tidak ada data pembayaran IPL yang sesuai filter untuk dicetak.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($transfers->isNotEmpty())
                    <tfoot>
                        <tr class="border-y-2 border-[#047857] bg-[#ECFDF5] font-extrabold text-[#047857]">
                            <td colspan="6" class="px-2 py-2 print:py-1.5 text-right text-[11px] print:text-[9px] uppercase tracking-wider">
                                Grand Total ({{ number_format($summary['transfer_count'], 0, ',', '.') }} Transaksi · {{ number_format($summary['months_count'], 0, ',', '.') }} Bln IPL)
                            </td>
                            <td class="px-2 py-2 print:py-1.5 text-right font-numeric text-xs print:text-[10px] whitespace-nowrap">
                                {{ $billing->formatRupiah($summary['total_amount']) }}
                            </td>
                            <td class="col-manual-check px-2 py-2 print:py-1.5 text-center">
                                <span class="manual-check-box" aria-hidden="true"></span>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- Manual Check Notes & Signatures --}}
        <footer id="payment-print-signature" class="mt-6 print:mt-4 break-inside-avoid">
            <div class="rounded-xl print:rounded-lg border border-dashed border-[#CBD8D2] bg-[#FAFDFB] px-3.5 py-2.5 print:px-3 print:py-2">
                <p class="text-[10px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#52606D]">Catatan Pemeriksaan / Rekonsiliasi Manual:</p>
                <div class="mt-4 border-b border-dotted border-[#94A3B8]"></div>
                <div class="mt-4 border-b border-dotted border-[#94A3B8]"></div>
            </div>

            <div class="mt-5 print:mt-4 grid grid-cols-1 gap-6 sm:grid-cols-3 print:grid-cols-3 text-center">
                <div>
                    <p class="text-[11px] print:text-[9px] text-[#52606D]">Dicatat oleh,</p>
                    <p class="text-[11px] print:text-[9px] font-bold uppercase tracking-wider text-[#0F172A]">{{ $setting->admin_title ?: 'Admin IPL' }}</p>
                    <div class="mx-auto mt-12 print:mt-10 mb-1.5 w-36 border-b border-[#64748B]"></div>
                    <p class="text-xs print:text-[9.5px] font-bold text-[#0F172A]">{{ $setting->admin_name ?: ($setting->admin_title ?: 'Admin IPL') }}</p>
                </div>
                <div>
                    <p class="text-[11px] print:text-[9px] text-[#52606D]">Diperiksa / Dikontrol oleh,</p>
                    <p class="text-[11px] print:text-[9px] font-bold uppercase tracking-wider text-[#0F172A]">{{ $setting->chairman_rt1_title ?: 'Ketua RT 001' }}</p>
                    <div class="mx-auto mt-12 print:mt-10 mb-1.5 w-36 border-b border-[#64748B]"></div>
                    <p class="text-xs print:text-[9.5px] font-bold text-[#0F172A]">{{ $setting->chairman_rt1_name ?: ($setting->chairman_rt1_title ?: 'Ketua RT 001') }}</p>
                </div>
                <div>
                    <p class="text-[11px] print:text-[9px] text-[#52606D]">Mengetahui,</p>
                    <p class="text-[11px] print:text-[9px] font-bold uppercase tracking-wider text-[#0F172A]">{{ $setting->chairman_rt2_title ?: 'Ketua RT 002' }}</p>
                    <div class="mx-auto mt-12 print:mt-10 mb-1.5 w-36 border-b border-[#64748B]"></div>
                    <p class="text-xs print:text-[9.5px] font-bold text-[#0F172A]">{{ $setting->chairman_rt2_name ?: ($setting->chairman_rt2_title ?: 'Ketua RT 002') }}</p>
                </div>
            </div>

            <p class="mt-5 print:mt-3 border-t border-[#E2ECE7] pt-2 text-center text-[10px] print:text-[8px] text-[#64748B]">
                Daftar Kontrol Manual Pembayaran IPL · <strong>LokaIPL</strong> · {{ $setting->cluster_name }}
            </p>
        </footer>
    </article>
@endsection
