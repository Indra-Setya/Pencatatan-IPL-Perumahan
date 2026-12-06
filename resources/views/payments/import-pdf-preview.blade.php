@extends('layouts.app')

@section('title', 'Pratinjau Impor PDF · LokaIPL')

@section('content')
    @php
        $summary = $parsed['summary'];
    @endphp

    <div class="mb-5 sm:mb-6 flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Pratinjau Impor Laporan PDF</p>
                @if ($summary['is_reconciled'] && $summary['pdf_reported_grand_total'] !== null)
                    <span class="inline-flex items-center gap-1 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-[11px] font-bold text-[#047857]">
                        <i data-lucide="check-circle-2" class="h-3.5 w-3.5 text-[#059669]" aria-hidden="true"></i>
                        Rekonsiliasi 100% Cocok dengan Total PDF
                    </span>
                @elseif ($summary['pdf_reported_grand_total'] !== null)
                    <span class="inline-flex items-center gap-1 rounded-full border border-[#FED7AA] bg-[#FFF7ED] px-2.5 py-0.5 text-[11px] font-bold text-[#C2410C]">
                        <i data-lucide="alert-triangle" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        Selisih dengan Total PDF ({{ $billing->formatRupiah($summary['pdf_reported_grand_total']) }}) — Mohon Cek
                    </span>
                @endif
            </div>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                {{ $parsed['cluster_title'] ?: 'Laporan Pemasukan IPL' }} · {{ $parsed['document_month_label'] }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                File: <strong class="font-numeric text-[#0F172A]">{{ $parsed['filename'] }}</strong> ({{ $parsed['pages_count'] }} halaman) · Periksa hasil baca di bawah, ubah bila perlu, lalu klik <strong>Simpan Pembayaran Terpilih</strong>.
            </p>
        </div>

        <a
            href="{{ route('payments.index') }}"
            class="inline-flex min-h-[42px] items-center justify-center gap-1.5 self-start xl:self-auto rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
        >
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
            <span>Batal &amp; Kembali</span>
        </a>
    </div>

    {{-- Summary Strip --}}
    <div class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="ledger-card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Baris &amp; Unit Bulan Terbaca</p>
            <p class="kpi-amount mt-1 font-bold text-[#0F172A]">
                {{ $summary['rows_count'] }} <span class="text-xs font-sans font-medium text-[#52606D]">baris · {{ $summary['parsed_units'] }} bln IPL</span>
            </p>
            <p class="mt-1 text-xs text-[#64748B]">
                {{ $summary['new_residents_count'] }} unit warga baru otomatis dibuat{{ $summary['non_ipl_rows_count'] > 0 ? " · {$summary['non_ipl_rows_count']} non-IPL" : '' }}
            </p>
        </div>

        <div class="ledger-card p-4 border-[#A7F3D0] bg-[#ECFDF5]/60">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#047857]">Total Tunai (CASH)</p>
            <p class="kpi-amount mt-1 font-bold text-[#047857]">{{ $billing->formatRupiah($summary['parsed_cash']) }}</p>
            @if ($summary['pdf_reported_cash'] !== null)
                <p class="mt-1 text-xs text-[#047857]/80">Total PDF: <span class="font-numeric font-semibold">{{ $billing->formatRupiah($summary['pdf_reported_cash']) }}</span></p>
            @endif
        </div>

        <div class="ledger-card p-4 border-[#BAE6FD] bg-[#F0F9FF]/70">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0369A1]">Total Transfer</p>
            <p class="kpi-amount mt-1 font-bold text-[#0369A1]">{{ $billing->formatRupiah($summary['parsed_transfer']) }}</p>
            @if ($summary['pdf_reported_transfer'] !== null)
                <p class="mt-1 text-xs text-[#0369A1]/80">Total PDF: <span class="font-numeric font-semibold">{{ $billing->formatRupiah($summary['pdf_reported_transfer']) }}</span></p>
            @endif
        </div>

        <div class="ledger-card p-4 border-[#059669] bg-[#047857] text-white">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#D1FAE5]">Grand Total Terbaca</p>
            <p class="kpi-amount mt-1 font-extrabold text-white">{{ $billing->formatRupiah($summary['parsed_grand_total']) }}</p>
            <p class="mt-1 text-xs text-white/90" id="pdf-selected-summary">Terpilih: {{ $summary['rows_count'] }} baris</p>
        </div>
    </div>

    <form id="form-commit-pdf-import" action="{{ route('payments.import-pdf.commit') }}" method="POST">
        @csrf
        <input type="hidden" name="rows_json" id="pdf-rows-json" value="">

        {{-- Toolbar & Submit Bar --}}
        <div class="ledger-card p-4 mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                <label class="inline-flex min-h-[38px] items-center gap-2 rounded-xl border border-[#CBD8D2] bg-[#F8FBF9] px-3 py-1.5 text-xs font-bold text-[#0F172A] cursor-pointer">
                    <input type="checkbox" id="pdf-toggle-all" checked class="h-4 w-4 rounded accent-[#059669]">
                    <span>Pilih Semua</span>
                </label>
                <button
                    type="button"
                    id="pdf-select-ipl-only"
                    class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    <span>Hanya IPL &amp; Cicilan</span>
                </button>
                <span id="pdf-selection-pill" class="inline-flex items-center rounded-full bg-[#ECFDF5] border border-[#A7F3D0] px-3 py-1 font-numeric text-xs font-bold text-[#047857]">
                    {{ $summary['rows_count'] }} dipilih · {{ $billing->formatRupiah($summary['parsed_grand_total']) }}
                </span>
            </div>

            <button
                type="submit"
                id="pdf-commit-btn"
                class="w-full lg:w-auto inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-[#059669] px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-[#059669]/25 hover:bg-[#047857] cursor-pointer"
            >
                <i data-lucide="check-circle-2" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Simpan Pembayaran Terpilih</span>
            </button>
        </div>

        {{-- Editable Preview Table --}}
        <section class="ledger-card overflow-hidden">
            <div class="border-b border-[#E2ECE7] px-5 py-3.5 flex flex-wrap items-center justify-between gap-2">
                <h2 id="pdf-preview-table-title" class="text-sm font-bold text-[#0F172A]">Daftar Transaksi Hasil Ekstraksi PDF ({{ $summary['rows_count'] }} baris)</h2>
                <span class="text-xs text-[#64748B]">Semua kolom bisa disesuaikan sebelum disimpan</span>
            </div>

            <div tabindex="0" role="region" aria-labelledby="pdf-preview-table-title" class="table-wrapper">
                <table class="ledger-table ledger-table--stack text-xs">
                    <thead>
                        <tr>
                            <th scope="col" class="w-10 text-center">Pilih</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Unit, Blok &amp; Nama Warga</th>
                            <th scope="col">Mulai &amp; Durasi</th>
                            <th scope="col">Metode</th>
                            <th scope="col" class="text-right">Nominal Total</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($parsed['rows'] as $row)
                            <tr
                                data-pdf-row
                                data-row-type="{{ $row['row_type'] }}"
                                data-notes="{{ $row['notes'] }}"
                                class="{{ $row['all_duplicate'] ? 'bg-[#FEF2F2]/50' : ($row['row_type'] === 'non_ipl' ? 'bg-[#FFFBEB]/60' : '') }}"
                            >
                                <th scope="row" class="text-center">
                                    <label class="inline-flex items-center justify-center gap-2 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            data-field="selected"
                                            @checked($row['selected'])
                                            class="h-4 w-4 rounded accent-[#059669]"
                                        >
                                        <span class="sm:hidden font-numeric text-xs font-bold text-[#047857]">#{{ $row['index'] + 1 }} · {{ $row['unit_code'] }}</span>
                                    </label>
                                </th>

                                <td data-label="Tanggal">
                                    <input
                                        type="date"
                                        data-field="paid_at"
                                        value="{{ $row['paid_at'] }}"
                                        class="field-input !w-auto !min-h-[36px] !py-1 !px-2 font-numeric !text-xs"
                                    >
                                </td>

                                <td data-label="Unit & Warga" class="mobile-cell-stack">
                                    <div class="space-y-1.5 min-w-[230px]">
                                        <div class="flex items-center gap-1.5">
                                            <input
                                                type="text"
                                                data-field="unit_code"
                                                value="{{ $row['unit_code'] }}"
                                                aria-label="Kode Unit baris {{ $row['index'] + 1 }}"
                                                class="field-input !w-24 !min-h-[34px] !py-1 !px-2 font-numeric font-bold !text-xs"
                                            >
                                            <input
                                                type="text"
                                                data-field="block"
                                                value="{{ $row['block'] }}"
                                                aria-label="Blok baris {{ $row['index'] + 1 }}"
                                                class="field-input !w-24 !min-h-[34px] !py-1 !px-2 !text-xs"
                                            >
                                        </div>
                                        <input
                                            type="text"
                                            data-field="resident_name"
                                            value="{{ $row['resident_name'] }}"
                                            aria-label="Nama warga baris {{ $row['index'] + 1 }}"
                                            class="field-input !min-h-[34px] !py-1 !px-2 font-semibold !text-xs"
                                        >
                                        <p class="text-[10px] text-[#64748B] truncate max-w-[300px]" title="{{ $row['raw_item'] }}">
                                            PDF: {{ $row['raw_item'] }}
                                        </p>
                                    </div>
                                </td>

                                <td data-label="Periode" class="mobile-cell-stack">
                                    <div class="flex items-center gap-1.5">
                                        <input
                                            type="month"
                                            data-field="start_month"
                                            value="{{ $row['start_month'] }}"
                                            aria-label="Mulai periode baris {{ $row['index'] + 1 }}"
                                            class="field-input !w-auto !min-h-[36px] !py-1 !px-2 font-numeric !text-xs"
                                        >
                                        <div class="inline-flex items-center gap-1">
                                            <input
                                                type="number"
                                                min="1"
                                                max="60"
                                                data-field="months_count"
                                                value="{{ $row['months_count'] }}"
                                                aria-label="Jumlah bulan baris {{ $row['index'] + 1 }}"
                                                class="field-input !w-14 !min-h-[36px] !py-1 !px-2 font-numeric text-center !text-xs"
                                            >
                                            <span class="text-[11px] font-semibold text-[#52606D]">bln</span>
                                        </div>
                                    </div>
                                    <p class="mt-1 text-[10px] text-[#047857] font-semibold">{{ $row['period_label'] }}</p>
                                </td>

                                <td data-label="Metode">
                                    <select
                                        data-field="payment_method"
                                        aria-label="Metode bayar baris {{ $row['index'] + 1 }}"
                                        class="field-select field-select--compact !min-h-[36px] !text-xs font-semibold"
                                    >
                                        @foreach (['Tunai', 'Transfer Bank', 'QRIS', 'Virtual Account', 'E-Wallet'] as $method)
                                            <option value="{{ $method }}" @selected($row['payment_method'] === $method)>{{ $method }}</option>
                                        @endforeach
                                    </select>
                                </td>

                                <td data-label="Nominal Total" class="text-right">
                                    <div class="input-group justify-end">
                                        <span class="input-prefix !text-[10px]" aria-hidden="true">Rp</span>
                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            data-rupiah-input
                                            data-field="total_amount"
                                            value="{{ number_format($row['total_amount'], 0, ',', '.') }}"
                                            aria-label="Nominal total baris {{ $row['index'] + 1 }}"
                                            class="field-input field-input--with-prefix !w-36 !min-h-[36px] !py-1 font-numeric font-bold text-right !text-xs"
                                        >
                                    </div>
                                    @if ($row['months_count'] > 1)
                                        <p class="mt-0.5 text-[10px] text-[#64748B] font-numeric">
                                            {{ $billing->formatRupiah($row['amount_per_month']) }}/bln
                                        </p>
                                    @endif
                                </td>

                                <td data-label="Status">
                                    <div class="flex flex-wrap justify-end sm:justify-start gap-1">
                                        @if ($row['row_type'] === 'non_ipl')
                                            <span class="rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-bold text-[#B45309]">Non-IPL</span>
                                        @elseif ($row['row_type'] === 'cicilan')
                                            <span class="rounded-full bg-[#E0F2FE] px-2 py-0.5 text-[10px] font-bold text-[#0369A1]">Cicilan</span>
                                        @else
                                            <span class="rounded-full bg-[#ECFDF5] px-2 py-0.5 text-[10px] font-bold text-[#047857]">IPL</span>
                                        @endif

                                        @if (! $row['resident_exists'] && $row['row_type'] !== 'non_ipl')
                                            <span class="rounded-full bg-[#F1F5F9] px-2 py-0.5 text-[10px] font-semibold text-[#475569]">Unit Baru</span>
                                        @elseif ($row['resident_exists'])
                                            <span class="rounded-full bg-[#D1FAE5] px-2 py-0.5 text-[10px] font-semibold text-[#047857]">Unit Ada</span>
                                        @endif

                                        @if (count($row['duplicate_months']) > 0)
                                            <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 text-[10px] font-bold text-[#B91C1C]">
                                                {{ count($row['duplicate_months']) }} bln sudah ada
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#E2ECE7] bg-[#FAFDFB] px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-[#52606D]">
                    Unit warga baru akan otomatis terdaftar di menu <strong>Warga</strong> dan periode lunas terakhir otomatis disinkronkan.
                </p>
                <button
                    type="submit"
                    class="w-full sm:w-auto inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-[#059669] px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="check-circle-2" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Simpan Semua ke Buku Kas</span>
                </button>
            </div>
        </section>
    </form>
@endsection
