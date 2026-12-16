@extends('layouts.app')

@section('title', 'Pembayaran IPL · LokaIPL')

@section('content')
    <div class="mb-5 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Pemasukan Iuran Warga</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Riwayat Pembayaran IPL
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Catat pembayaran iuran bulanan warga (1 bulan hingga 1 tahun sekaligus) dan kelola semua kwitansi masuk.
            </p>
        </div>

        <div data-tour="payments-actions" class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
            <button
                type="button"
                data-open-dialog="modal-import-pdf"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs sm:text-sm font-bold text-[#047857] shadow-2xs hover:bg-[#D1FAE5] cursor-pointer"
            >
                <i data-lucide="file-up" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Impor PDF</span>
            </button>
            <a
                href="{{ route('payments.print', request()->query()) }}"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-[#059669]/20 hover:bg-[#047857]"
            >
                <i data-lucide="printer" class="h-4 w-4 shrink-0 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Cetak Daftar</span>
            </a>
            <a
                href="{{ route('payments.export-csv', request()->query()) }}"
                class="col-span-2 sm:col-span-1 inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
            >
                <i data-lucide="download" class="h-4 w-4 shrink-0 text-[#059669]" aria-hidden="true"></i>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="mb-5 grid grid-cols-1 gap-3 sm:gap-4 sm:grid-cols-2">
        <div data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Total Pemasukan (Filter Aktif)</p>
                <p data-countup="{{ $filteredTotal }}" data-live-total-amount="{{ $filteredTotal }}" class="kpi-amount mt-1 font-bold text-[#047857]">{{ $billing->formatRupiah($filteredTotal) }}</p>
            </div>
            <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-[#D1FAE5] text-[#059669]">
                <i data-lucide="banknote" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Jumlah Transaksi Tercatat</p>
                <p class="kpi-amount mt-1 font-bold text-[#0F172A]">
                    <span data-live-transfer-count="{{ $filteredTransferCount }}">{{ number_format($filteredTransferCount, 0, ',', '.') }}</span>
                    <span class="text-xs sm:text-sm font-sans font-medium text-[#52606D]">transaksi (<span data-live-months-count="{{ $filteredCount }}">{{ number_format($filteredCount, 0, ',', '.') }}</span> bln IPL)</span>
                </p>
            </div>
            <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-[#EFF6F3] text-[#334155]">
                <i data-lucide="receipt" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    {{-- Filter Bar (Auto-Filter) --}}
    <div data-tour="payments-filter" class="ledger-card p-4 mb-5">
        <search>
            <form action="{{ route('payments.index') }}" method="GET" data-auto-filter class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
                <div class="{{ ($filters['q'] || $filters['month'] || $filters['block'] || $filters['method']) ? 'lg:col-span-5' : 'lg:col-span-6' }}">
                    <label for="filter-q" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Cari Warga / Unit / Kwitansi</label>
                    <div class="input-group">
                        <i data-lucide="search" class="input-icon" aria-hidden="true"></i>
                        <input type="search" id="filter-q" name="q" value="{{ $filters['q'] }}" placeholder="Ketik nama, unit, kode bayar (010), kwitansi, atau catatan..." class="field-input field-input--with-icon">
                    </div>
                </div>
                <div class="lg:col-span-2">
                    <label for="filter-month" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Periode Iuran</label>
                    <select id="filter-month" name="month" class="field-select">
                        <option value="">Semua Bulan</option>
                        @foreach ($availableMonths as $m)
                            <option value="{{ $m }}" @selected($filters['month'] === $m)>{{ $billing->formatMonthShort($m) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="filter-block" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Blok</label>
                    <select id="filter-block" name="block" class="field-select">
                        <option value="">Semua Blok</option>
                        @foreach ($blocks as $block)
                            <option value="{{ $block }}" @selected($filters['block'] === $block)>{{ $block }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="filter-method" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Metode</label>
                    <select id="filter-method" name="method" class="field-select">
                        <option value="">Semua Metode</option>
                        @foreach (['Transfer Bank', 'Virtual Account', 'QRIS', 'Tunai', 'E-Wallet'] as $method)
                            <option value="{{ $method }}" @selected($filters['method'] === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($filters['q'] || $filters['month'] || $filters['block'] || $filters['method'])
                    <div class="lg:col-span-1">
                        <a href="{{ route('payments.index') }}" class="w-full inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#CBD8D2] bg-white px-3 py-2.5 text-xs font-semibold text-[#475569] hover:bg-[#F1F5F9]">
                            Reset
                        </a>
                    </div>
                @endif
            </form>
        </search>
    </div>

    {{-- Payments Table --}}
    <section data-reveal data-tour="payments-table" data-bulk-container data-bulk-delete-action="{{ route('payments.bulk-destroy') }}" data-bulk-entity-label="transaksi pembayaran" class="ledger-card overflow-hidden">
        <div class="border-b border-[#E2ECE7] px-4 sm:px-5 py-3.5 sm:py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="payments-table-title" class="text-sm font-bold text-[#0F172A]">Daftar Transaksi Pembayaran</h2>
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5">
                <span
                    data-live-range-shown="{{ $payments->count() }}"
                    data-live-range-total="{{ $payments->total() }}"
                    data-live-range-label="transaksi"
                    class="text-xs text-[#52606D]"
                >Menampilkan {{ $payments->count() }} dari {{ $payments->total() }} transaksi</span>
                <form action="{{ route('payments.index') }}" method="GET" data-auto-filter class="inline-flex items-center gap-1.5">
                    @foreach (request()->except(['per_page', 'page']) as $qKey => $qVal)
                        @if (is_string($qVal) && $qVal !== '')
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <label for="pay-per-page" class="text-[11px] font-semibold text-[#64748B]">Baris:</label>
                    <select id="pay-per-page" name="per_page" class="field-select field-select--compact !min-h-[32px] !py-1 !text-xs font-numeric font-semibold">
                        @foreach ([15, 25, 50, 100] as $optPerPage)
                            <option value="{{ $optPerPage }}" @selected(($perPage ?? 15) === $optPerPage)>{{ $optPerPage }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div tabindex="0" role="region" aria-labelledby="payments-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col" class="w-10 !pr-0">
                            <input type="checkbox" data-bulk-select-all aria-label="Pilih semua transaksi di halaman ini" class="h-4 w-4 rounded accent-[#059669] cursor-pointer">
                        </th>
                        <th scope="col">No. Kwitansi</th>
                        <th scope="col">Unit &amp; Warga</th>
                        <th scope="col">Bulan Dibayar</th>
                        <th scope="col">Tanggal Bayar</th>
                        <th scope="col">Metode</th>
                        <th scope="col" class="text-right">Nominal Transfer</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $tx)
                        @php
                            /** @var \App\Models\IplPayment $primary */
                            $primary = $tx['primary'];
                            $res = $tx['resident'];
                            $monthsCount = $tx['months_count'];
                        @endphp
                        <tr data-row-id="pay-{{ $primary->id }}" data-deletable-item>
                            <td data-label="Pilih" class="w-10 sm:!pr-0">
                                <input
                                    type="checkbox"
                                    value="{{ $primary->id }}"
                                    data-bulk-item="{{ $primary->id }}"
                                    aria-label="Pilih transaksi {{ $tx['receipt_number'] }} ({{ $res->unit_code }})"
                                    class="h-4 w-4 rounded accent-[#059669] cursor-pointer"
                                >
                            </td>
                            <th scope="row" class="font-numeric text-xs font-semibold text-[#52606D]">
                                <div>
                                    <p>{{ $tx['receipt_number'] }}</p>
                                    @if ($tx['reference_code'])
                                        <p class="text-[10px] font-normal text-[#64748B]">Ref: {{ $tx['reference_code'] }}</p>
                                    @endif
                                    @if ($monthsCount > 1)
                                        <p class="text-[10px] font-semibold text-[#059669]">{{ $monthsCount }} bulan (1 transfer)</p>
                                    @endif
                                </div>
                            </th>
                            <td data-label="Unit & Warga">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex rounded-md bg-[#D1FAE5] px-2 py-0.5 font-numeric text-xs font-bold text-[#047857]">
                                        {{ $res->unit_code }}
                                    </span>
                                    <div class="text-left">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="font-semibold text-[#0F172A]">{{ $res->name }}</p>
                                            @if ($res->payment_code)
                                                <span class="inline-flex rounded-md border border-[#BAE6FD] bg-[#F0F9FF] px-1.5 py-0.5 font-numeric text-[10px] font-bold text-[#0369A1]">#{{ $res->payment_code }}</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-[#64748B]">{{ $res->block }}</p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Bulan Dibayar">
                                <div class="flex flex-wrap items-center justify-end sm:justify-start gap-1 max-w-full sm:max-w-[260px]">
                                    @if ($monthsCount <= 4)
                                        @foreach ($tx['month_short_labels'] as $mLabel)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-bold text-[#047857]">
                                                <i data-lucide="check-circle-2" class="h-3 w-3 text-[#059669]" aria-hidden="true"></i>
                                                {{ $mLabel }}
                                            </span>
                                        @endforeach
                                    @else
                                        <span
                                            title="{{ implode(', ', $tx['month_short_labels']) }}"
                                            class="inline-flex items-center gap-1 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-xs font-bold text-[#047857]"
                                        >
                                            <i data-lucide="check-circle-2" class="h-3 w-3 text-[#059669]" aria-hidden="true"></i>
                                            {{ $tx['month_short_labels'][0] }} – {{ $tx['month_short_labels'][$monthsCount - 1] }}
                                        </span>
                                        <span class="inline-flex rounded-full bg-[#059669] px-2 py-0.5 font-numeric text-[10px] font-bold text-white">
                                            {{ $monthsCount }} bln
                                        </span>
                                    @endif
                                    @if ($tx['is_initial_sync'])
                                        <span class="rounded bg-[#EFF6F3] px-1.5 py-0.5 text-[10px] font-semibold text-[#52606D]">Awal</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Tanggal Bayar" class="font-numeric text-xs text-[#334155]">
                                {{ $tx['paid_at']->format('d/m/Y') }}
                            </td>
                            <td data-label="Metode">
                                <span class="inline-flex rounded-lg bg-[#EFF6F3] px-2.5 py-1 text-xs font-semibold text-[#334155]">
                                    {{ $tx['payment_method'] }}
                                </span>
                                @if ($tx['notes'])
                                    <p class="mt-0.5 text-[11px] text-[#64748B] max-w-full sm:max-w-[180px] truncate" title="{{ $tx['notes'] }}">{{ $tx['notes'] }}</p>
                                @endif
                            </td>
                            <td data-label="Nominal Transfer" class="text-right">
                                <p class="font-numeric font-bold text-[#047857]">+{{ $billing->formatRupiah($tx['total_amount']) }}</p>
                                @if ($tx['total_discount'] > 0)
                                    <p class="font-numeric text-[10px] font-semibold text-[#059669]">Diskon -{{ $billing->formatRupiah($tx['total_discount']) }}</p>
                                @endif
                                @if ($tx['total_extra_fund'] > 0)
                                    <p class="font-numeric text-[10px] font-semibold text-[#0369A1]">+Dana Pengemb. {{ $billing->formatRupiah($tx['total_extra_fund']) }}</p>
                                @endif
                            </td>
                            <td data-label="Aksi" class="mobile-cell-stack text-right">
                                <div class="flex flex-wrap lg:flex-nowrap items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('payments.receipt', $primary) }}"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1.5 text-xs font-semibold text-[#047857] hover:bg-[#D1FAE5]"
                                    >
                                        <i data-lucide="file-check-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                        <span>Kwitansi</span>
                                    </a>
                                    <button
                                        type="button"
                                        data-open-dialog="modal-edit-payment"
                                        data-action="{{ route('payments.update', $primary) }}"
                                        data-apply-group="{{ $monthsCount > 1 ? '1' : '0' }}"
                                        data-start-month="{{ $tx['months'][0] }}"
                                        data-months-count="{{ $monthsCount }}"
                                        data-period-label="{{ $res->unit_code }} · {{ $res->name }} ({{ $tx['period_label'] }})"
                                        data-amount="{{ $tx['total_amount'] }}"
                                        data-date="{{ $tx['paid_at']->toDateString() }}"
                                        data-method="{{ $tx['payment_method'] }}"
                                        data-ref="{{ $tx['reference_code'] }}"
                                        data-notes="{{ $tx['notes'] }}"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-[#CBD8D2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                                    >
                                        <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                        <span>Ubah</span>
                                    </button>
                                    <button
                                        type="button"
                                        data-open-dialog="modal-confirm-delete"
                                        data-delete-action="{{ route('payments.destroy', ['payment' => $primary, 'apply_group' => $monthsCount > 1 ? 1 : 0]) }}"
                                        data-delete-label="transaksi pembayaran IPL {{ $res->unit_code }} periode {{ $tx['period_label'] }} ({{ $billing->formatRupiah($tx['total_amount']) }})"
                                        class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-[#FECACA] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                        aria-label="Hapus transaksi {{ $tx['receipt_number'] }}"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-sm text-[#52606D]">
                                Belum ada transaksi pembayaran yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-[#E2ECE7] bg-[#FAFDFB] px-5 py-4">
                {{ $payments->links() }}
            </div>
        @endif
    </section>

    {{-- Floating Bulk Action Bar (Only visible when >= 1 row selected) --}}
    <div data-bulk-bar hidden role="region" aria-label="Aksi massal pembayaran" class="bulk-action-bar no-print">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-[#059669] px-2 font-numeric text-xs font-bold text-white" data-bulk-count>0</span>
            <span class="text-xs sm:text-sm font-semibold text-[#0F172A]">transaksi dipilih</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" data-bulk-clear class="rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 min-h-[38px] text-xs font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                Batal Pilih
            </button>
            <button type="button" data-bulk-delete-trigger class="inline-flex items-center gap-1.5 rounded-xl bg-[#DC2626] px-3.5 py-2 min-h-[38px] text-xs font-bold text-white shadow-xs hover:bg-[#B91C1C] cursor-pointer">
                <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Hapus Terpilih</span>
            </button>
        </div>
    </div>

    {{-- Import PDF Native Dialog --}}
    <dialog id="modal-import-pdf" class="modal-lg" closedby="any" aria-labelledby="modal-import-pdf-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-import-pdf-title" class="text-lg font-bold text-[#047857]">Impor Pembayaran IPL dari PDF</h1>
                <p class="text-xs text-[#52606D]">Unggah PDF laporan pemasukan bulanan (format Excel-to-PDF Cluster) lalu pratinjau sebelum disimpan.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form action="{{ route('payments.import-pdf.preview') }}" method="POST" enctype="multipart/form-data" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf

            <div class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-4 space-y-2 text-xs text-[#334155]">
                <p class="font-bold uppercase tracking-wider text-[#047857]">Format PDF yang Didukung Otomatis</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li>Tabel pemasukan IPL dengan kolom <strong>TANGGAL</strong>, <strong>ITEM PEMASUKAN</strong>, <strong>Unit</strong>, serta nominal <strong>CASH</strong> &amp; <strong>TRANSFER</strong>.</li>
                    <li>Otomatis membedakan <strong>Tunai vs Transfer Bank</strong> berdasarkan posisi kolom pada PDF.</li>
                    <li>Otomatis mengenali <strong>Blok &amp; No. Rumah</strong>, rentang periode (termasuk lintas tahun seperti <span class="font-numeric">Jul 24 - Mei 25</span>), cicilan tunggakan, dan pemasukan non-IPL.</li>
                    <li>Menampilkan halaman <strong>Pratinjau &amp; Rekonsiliasi Total</strong> terlebih dahulu sebelum data masuk ke database.</li>
                </ul>
            </div>

            <div>
                <label for="pdf-file-input" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Pilih File PDF Laporan Pemasukan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                </label>
                <input
                    type="file"
                    id="pdf-file-input"
                    name="pdf_file"
                    accept=".pdf,application/pdf"
                    required
                    class="field-input file:mr-3 file:rounded-lg file:border-0 file:bg-[#ECFDF5] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#047857] hover:file:bg-[#D1FAE5]"
                >
                <p class="mt-1 text-[11px] text-[#64748B]">Format .pdf teks/ekspor Excel (maksimal 5 MB).</p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    <i data-lucide="file-up" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Baca &amp; Pratinjau PDF</span>
                </button>
            </div>
        </form>
    </dialog>

    {{-- Edit Payment Native Dialog --}}
    <dialog id="modal-edit-payment" class="modal-lg" closedby="any" aria-labelledby="modal-edit-payment-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-edit-payment-title" class="text-lg font-bold text-[#047857]">Ubah Catatan Pembayaran IPL</h1>
                <p class="text-xs text-[#52606D]" id="edit-pay-period-label"></p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-edit-payment" action="" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" id="edit-pay-apply-group" name="apply_group" value="0">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-pay-billing-month" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Mulai Periode Bulan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input type="month" id="edit-pay-billing-month" name="billing_month" required class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-pay-months-count" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Jumlah Bulan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <div class="flex items-stretch gap-2">
                        <button
                            type="button"
                            data-edit-months-step="-1"
                            aria-label="Kurangi 1 bulan"
                            class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-[#CBD8D2] bg-white text-lg font-bold text-[#334155] hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                        >
                            −
                        </button>
                        <div class="relative flex-1">
                            <input
                                type="number"
                                id="edit-pay-months-count"
                                name="months_count"
                                min="1"
                                max="60"
                                step="1"
                                value="1"
                                inputmode="numeric"
                                required
                                class="field-input font-numeric text-center font-bold !pr-14"
                            >
                            <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-semibold text-[#64748B]" aria-hidden="true">Bulan</span>
                        </div>
                        <button
                            type="button"
                            data-edit-months-step="1"
                            aria-label="Tambah 1 bulan"
                            class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-[#CBD8D2] bg-white text-lg font-bold text-[#334155] hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                        >
                            +
                        </button>
                    </div>
                </div>
            </div>

            <div id="edit-pay-period-preview" class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2.5 text-xs text-[#047857]"></div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-pay-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Total Nominal Transfer</label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input type="text" id="edit-pay-amount" name="amount" inputmode="numeric" data-rupiah-input required class="field-input field-input--with-prefix font-numeric">
                    </div>
                </div>
                <div>
                    <label for="edit-pay-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tanggal Bayar</label>
                    <input type="date" id="edit-pay-date" name="paid_at" required class="field-input font-numeric">
                </div>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Metode Pembayaran</legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach (['Transfer Bank', 'Virtual Account', 'QRIS', 'Tunai', 'E-Wallet'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="edit-pay-method-{{ $idx }}" name="payment_method" value="{{ $method }}">
                            <label for="edit-pay-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-pay-ref" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">No. Bukti / Referensi</label>
                    <input type="text" id="edit-pay-ref" name="reference_code" placeholder="Opsional" class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-pay-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan</label>
                    <input type="text" id="edit-pay-notes" name="notes" placeholder="Opsional" class="field-input">
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </dialog>
@endsection
