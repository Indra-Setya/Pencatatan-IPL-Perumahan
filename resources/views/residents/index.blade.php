@extends('layouts.app')

@section('title', 'Data Warga & Setup Pembayaran Terakhir · LokaIPL')

@section('content')
    <div class="mb-5 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Master Unit &amp; Migrasi Awal</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Data Warga &amp; Setup Pembayaran Terakhir
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Kelola daftar unit/KK dan tentukan <strong>bulan terakhir pembayaran</strong> (misal s/d {{ $previousMonthLabel }}) agar tunggakan bulan berikutnya otomatis terpantau.
            </p>
        </div>

        <div data-tour="residents-actions" class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
            <button
                type="button"
                data-open-dialog="modal-bulk-fee"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] px-3 py-2.5 text-xs sm:text-sm font-bold text-[#0369A1] shadow-2xs hover:bg-[#E0F2FE] cursor-pointer"
            >
                <i data-lucide="banknote" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Ubah Tarif Massal</span>
            </button>
            <a
                href="{{ route('residents.export-csv', request()->only('block')) }}"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2.5 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
            >
                <i data-lucide="download" class="h-4 w-4 shrink-0 text-[#059669]" aria-hidden="true"></i>
                <span>Export</span>
            </a>
            <button
                type="button"
                data-open-dialog="modal-import-residents"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 sm:px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-[#047857] shadow-2xs hover:bg-[#ECFDF5] cursor-pointer"
            >
                <i data-lucide="file-spreadsheet" class="h-4 w-4 shrink-0 text-[#059669]" aria-hidden="true"></i>
                <span>Impor</span>
            </button>
            <button
                type="button"
                data-open-dialog="modal-create-resident"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-3 sm:px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-[#059669]/25 hover:bg-[#047857] cursor-pointer"
            >
                <i data-lucide="user-plus" class="h-4 w-4 shrink-0 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Tambah</span>
            </button>
        </div>
    </div>

    {{-- Migration / Baseline Setup Card --}}
    <section data-reveal data-tour="residents-baseline" aria-labelledby="setup-baseline-title" class="mb-6 rounded-2xl border border-[#A7F3D0] bg-gradient-to-r from-[#ECFDF5] via-[#F4FDF9] to-white p-5 sm:p-6 shadow-2xs">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-[#059669] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    Sinkronisasi Pembayaran Awal (s/d Bulan Lalu)
                </div>
                <h2 id="setup-baseline-title" class="mt-2.5 text-base sm:text-lg font-bold text-[#047857]">
                    Siapkan Status Pembayaran Terakhir Tanpa Input Ulang Riwayat Lama
                </h2>
                <p class="mt-1 text-xs sm:text-sm text-[#334155]">
                    Tentukan <strong>bulan terakhir yang sudah dibayar</strong> (default: bulan lalu <strong>{{ $previousMonthLabel }}</strong>). Sistem otomatis memantau tunggakan sejak bulan berikutnya — dan jika ada unit menunggak bertahun-tahun, tahun lama tampil ringkas per tahun (<span class="font-numeric font-bold text-[#047857]">2023, 2024, 2025</span>).
                </p>
            </div>

            <form action="{{ route('residents.bulk-last-paid') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 shrink-0">
                @csrf
                <input type="hidden" name="scope" value="all_active">
                <div>
                    <label for="bulk-target-month" class="mb-1 block text-xs font-bold uppercase tracking-wider text-[#047857]">Lunas s/d Bulan</label>
                    <input type="month" id="bulk-target-month" name="target_month" value="{{ $previousMonth }}" required class="field-input font-numeric bg-white">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#059669] px-4 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    <i data-lucide="check-check" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Set Semua Aktif s/d Bulan Ini</span>
                </button>
            </form>
        </div>
    </section>

    {{-- Filter Bar (Auto-Filter) --}}
    <div class="ledger-card p-4 mb-5">
        <search>
            <form action="{{ route('residents.index') }}" method="GET" data-auto-filter class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                <div class="{{ ($filters['q'] || $filters['block']) ? 'sm:col-span-7' : 'sm:col-span-8' }}">
                    <label for="res-q" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Cari Unit / Nama Warga</label>
                    <div class="input-group">
                        <i data-lucide="search" class="input-icon" aria-hidden="true"></i>
                        <input type="search" id="res-q" name="q" value="{{ $filters['q'] }}" placeholder="Ketik nama warga, nomor rumah, kode bayar (010), atau no. HP..." class="field-input field-input--with-icon">
                    </div>
                </div>
                <div class="sm:col-span-4">
                    <label for="res-block" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Blok / RT</label>
                    <select id="res-block" name="block" class="field-select">
                        <option value="">Semua Blok</option>
                        @foreach ($blocks as $block)
                            <option value="{{ $block }}" @selected($filters['block'] === $block)>{{ $block }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($filters['q'] || $filters['block'])
                    <div class="sm:col-span-1">
                        <a href="{{ route('residents.index') }}" class="w-full inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#CBD8D2] bg-white px-3 py-2.5 text-xs font-semibold text-[#475569] hover:bg-[#F1F5F9]">
                            Reset
                        </a>
                    </div>
                @endif
            </form>
        </search>
    </div>

    {{-- Residents Roster Table --}}
    <section data-reveal data-tour="residents-table" class="ledger-card overflow-hidden">
        <div class="border-b border-[#E2ECE7] px-4 sm:px-5 py-3.5 sm:py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="residents-table-title" class="text-sm font-bold text-[#0F172A]">Daftar Unit &amp; Kontrol Pembayaran Terakhir</h2>
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5">
                <span
                    data-live-range-shown="{{ $summaries->count() }}"
                    data-live-range-total="{{ $summaries->total() }}"
                    data-live-range-label="unit terdaftar"
                    class="text-xs text-[#52606D]"
                >Menampilkan {{ $summaries->count() }} dari {{ $summaries->total() }} unit terdaftar</span>
                <form action="{{ route('residents.index') }}" method="GET" data-auto-filter class="inline-flex items-center gap-1.5">
                    @foreach (request()->except(['per_page', 'page']) as $qKey => $qVal)
                        @if (is_string($qVal) && $qVal !== '')
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <label for="res-per-page" class="text-[11px] font-semibold text-[#64748B]">Baris:</label>
                    <select id="res-per-page" name="per_page" class="field-select field-select--compact !min-h-[32px] !py-1 !text-xs font-numeric font-semibold">
                        @foreach ([25, 50, 100] as $optPerPage)
                            <option value="{{ $optPerPage }}" @selected(($perPage ?? 25) === $optPerPage)>{{ $optPerPage }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div tabindex="0" role="region" aria-labelledby="residents-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Unit &amp; Nama Warga</th>
                        <th scope="col">Tarif IPL / Bln</th>
                        <th scope="col">Status Saat Ini</th>
                        <th scope="col">Atur Pembayaran Terakhir (s/d Bulan)</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summaries as $item)
                        @php $res = $item['resident']; @endphp
                        <tr data-row-id="res-{{ $res->id }}" data-deletable-item>
                            <th scope="row">
                                <div class="flex items-center gap-2.5">
                                    <span class="inline-flex rounded-md px-2 py-0.5 font-numeric text-xs font-bold {{ $res->is_active ? 'bg-[#059669] text-white' : 'bg-[#E2E8F0] text-[#475569]' }}">
                                        {{ $res->unit_code }}
                                    </span>
                                    <div class="text-left">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="font-semibold text-[#0F172A]">{{ $res->name }}</p>
                                            @if ($res->payment_code)
                                                <span class="inline-flex rounded-md border border-[#BAE6FD] bg-[#F0F9FF] px-1.5 py-0.5 font-numeric text-[10px] font-bold text-[#0369A1]" title="Kode Bayar Transfer">
                                                    #{{ $res->payment_code }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-[#64748B]">{{ $res->block }}{{ $res->phone ? ' · '.$res->phone : '' }}</p>
                                    </div>
                                </div>
                            </th>
                            <td data-label="Tarif IPL" class="font-numeric text-sm font-bold text-[#0F172A]">
                                {{ $billing->formatRupiah($res->monthly_fee) }}
                            </td>
                            <td data-label="Status Saat Ini">
                                @if (! $res->is_active)
                                    <span class="inline-flex rounded-full bg-[#E2E8F0] px-2.5 py-0.5 text-xs font-semibold text-[#475569]">Nonaktif</span>
                                @elseif ($item['unpaid_count'] === 0)
                                    <span class="inline-flex rounded-full bg-[#D1FAE5] px-2.5 py-0.5 text-xs font-bold text-[#047857]">Lunas</span>
                                @elseif ($item['overdue_past_count'] === 0)
                                    <span class="inline-flex rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-xs font-bold text-[#B45309]">Belum Bayar Bulan Ini</span>
                                @else
                                    <div class="flex flex-wrap justify-end sm:justify-start gap-1">
                                        @foreach ($item['compact_arrears_badges'] as $badge)
                                            <span class="rounded-md px-1.5 py-0.5 font-numeric text-[10px] font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">{{ $badge }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td data-label="Terakhir Bayar" class="mobile-cell-stack">
                                <form action="{{ route('residents.last-paid', $res) }}" method="POST" class="flex items-center gap-1.5 w-full sm:w-auto">
                                    @csrf
                                    @method('PATCH')
                                    <label for="last-paid-{{ $res->id }}" class="sr-only">Pembayaran terakhir untuk {{ $res->unit_code }}</label>
                                    <input
                                        type="month"
                                        id="last-paid-{{ $res->id }}"
                                        name="last_paid_month"
                                        value="{{ $item['effective_last_paid_month'] ?? '' }}"
                                        class="field-input flex-1 sm:flex-none sm:!w-auto sm:!min-h-[38px] sm:!py-1 sm:!px-2.5 font-numeric sm:!text-xs min-w-0"
                                    >
                                    <button type="submit" class="shrink-0 min-h-[44px] sm:min-h-[38px] rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5] cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td data-label="Aksi" class="mobile-cell-stack text-right">
                                <div class="flex flex-wrap lg:flex-nowrap items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        data-open-dialog="modal-edit-resident"
                                        data-action="{{ route('residents.update', $res) }}"
                                        data-unit="{{ $res->unit_code }}"
                                        data-payment-code="{{ $res->payment_code }}"
                                        data-block="{{ $res->block }}"
                                        data-name="{{ $res->name }}"
                                        data-phone="{{ $res->phone }}"
                                        data-fee="{{ $res->monthly_fee }}"
                                        data-start="{{ $res->start_billing_month }}"
                                        data-last-paid="{{ $res->last_paid_month }}"
                                        data-active="{{ $res->is_active ? '1' : '0' }}"
                                        data-notes="{{ $res->notes }}"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-[#CBD8D2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                                    >
                                        <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                        <span>Edit</span>
                                    </button>
                                    <button
                                        type="button"
                                        data-open-dialog="modal-confirm-delete"
                                        data-delete-action="{{ route('residents.destroy', $res) }}"
                                        data-delete-label="data warga unit {{ $res->unit_code }} ({{ $res->name }}) beserta seluruh riwayat pembayarannya"
                                        class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-[#FECACA] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                        aria-label="Hapus warga {{ $res->unit_code }}"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-sm text-[#52606D]">
                                Belum ada data warga terdaftar. Klik <strong>Tambah Unit Warga</strong> untuk mulai mengisi data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($summaries->hasPages())
            <div class="border-t border-[#E2ECE7] bg-[#FAFDFB] px-5 py-4">
                {{ $summaries->links() }}
            </div>
        @endif
    </section>

    {{-- Modal: Ubah Tarif Massal (Seluruh Warga Aktif atau Per Blok) --}}
    <dialog id="modal-bulk-fee" closedby="any" aria-labelledby="modal-bulk-fee-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-bulk-fee-title" class="text-lg font-bold text-[#0369A1]">Ubah Tarif IPL Massal</h1>
                <p class="text-xs text-[#52606D]">Perbarui tarif bulanan untuk seluruh unit aktif atau blok tertentu dalam 1 klik.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form action="{{ route('residents.bulk-fee') }}" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf

            <div>
                <label for="bulk-fee-block" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Target Blok</label>
                <select id="bulk-fee-block" name="block" class="field-select">
                    <option value="">Seluruh Unit Aktif (Semua Blok)</option>
                    @foreach ($blocks as $block)
                        <option value="{{ $block }}">{{ $block }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="bulk-fee-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Tarif IPL Baru per Bulan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                </label>
                <div class="input-group">
                    <span class="input-prefix" aria-hidden="true">Rp</span>
                    <input
                        type="text"
                        id="bulk-fee-amount"
                        name="monthly_fee"
                        inputmode="numeric"
                        data-rupiah-input
                        value="{{ number_format((int) ($setting->default_monthly_fee ?? 200000), 0, ',', '.') }}"
                        required
                        class="field-input field-input--with-prefix font-numeric"
                    >
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Tidak mengubah riwayat pembayaran yang sudah tercatat sebelumnya—hanya berlaku untuk perhitungan tagihan &amp; input baru.</p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto rounded-xl bg-[#0284C7] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#0369A1] cursor-pointer">
                    Terapkan Tarif Baru
                </button>
            </div>
        </form>
    </dialog>

    {{-- Modal: Impor Daftar Warga dari CSV / Excel --}}
    <dialog id="modal-import-residents" class="modal-lg" closedby="any" aria-labelledby="modal-import-residents-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-import-residents-title" class="text-lg font-bold text-[#047857]">Impor Daftar Warga (CSV / Excel)</h1>
                <p class="text-xs text-[#52606D]">Tambahkan puluhan unit warga sekaligus tanpa mengetik satu per satu.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form action="{{ route('residents.import-csv') }}" method="POST" enctype="multipart/form-data" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf

            <div class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-4 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#047857]">Langkah 1 · Unduh Template</p>
                        <p class="mt-0.5 text-xs text-[#334155]">Buka di Excel / Google Sheets, isi daftar unit warga, lalu simpan sebagai <strong>CSV</strong>.</p>
                    </div>
                    <a
                        href="{{ route('residents.template-csv') }}"
                        class="inline-flex min-h-[38px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#047857]"
                    >
                        <i data-lucide="download" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        <span>Template CSV</span>
                    </a>
                </div>
                <p class="text-[11px] text-[#475569]">
                    Kolom: <code class="font-numeric font-semibold text-[#047857]">kode_unit, blok, nama_warga, no_hp, tarif_ipl, mulai_ipl, terakhir_bayar, catatan</code>.
                    Mendukung pemisah koma (<code class="font-numeric">,</code>) maupun titik koma (<code class="font-numeric">;</code>). Jika kode unit sudah ada, datanya otomatis diperbarui.
                </p>
            </div>

            <div>
                <label for="csv-file-input" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Langkah 2 · Pilih File CSV Warga <span class="text-[#DC2626]" aria-hidden="true">*</span>
                </label>
                <input
                    type="file"
                    id="csv-file-input"
                    name="csv_file"
                    accept=".csv,.txt,text/csv"
                    required
                    class="field-input file:mr-3 file:rounded-lg file:border-0 file:bg-[#ECFDF5] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#047857] hover:file:bg-[#D1FAE5]"
                >
                <p class="mt-1 text-[11px] text-[#64748B]">Format .csv (maksimal 2 MB). Format bulan: <span class="font-numeric">YYYY-MM</span> (contoh: <span class="font-numeric">{{ $previousMonth }}</span>).</p>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    <i data-lucide="upload" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Impor Sekarang</span>
                </button>
            </div>
        </form>
    </dialog>

    {{-- Modal: Tambah Warga Baru --}}
    <dialog id="modal-create-resident" class="modal-lg" closedby="any" aria-labelledby="modal-create-resident-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-create-resident-title" class="text-lg font-bold text-[#047857]">Tambah Unit Warga</h1>
                <p class="text-xs text-[#52606D]">Default pembayaran terakhir disiapkan s/d bulan lalu ({{ $previousMonthLabel }}).</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-resident-create" action="{{ route('residents.store') }}" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf

            <div id="res-batch-feedback" hidden role="status" aria-live="polite" class="rounded-xl border px-3.5 py-2.5 text-xs"></div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="new-res-unit" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Kode Unit / No. Rumah <span class="text-[#DC2626]">*</span></label>
                    <input type="text" id="new-res-unit" name="unit_code" required placeholder="Misal: B1-11" class="field-input font-numeric">
                </div>
                <div>
                    <label for="new-res-payment-code" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Kode Bayar (Opsional)</label>
                    <input type="text" id="new-res-payment-code" name="payment_code" maxlength="16" placeholder="Misal: 010" class="field-input font-numeric">
                </div>
                <div>
                    <label for="new-res-block" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Blok / RT <span class="text-[#DC2626]">*</span></label>
                    <input type="text" id="new-res-block" name="block" required placeholder="Misal: Blok 1" class="field-input">
                </div>
            </div>

            <div>
                <label for="new-res-name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Nama Kepala Keluarga / Penghuni <span class="text-[#DC2626]">*</span></label>
                <input type="text" id="new-res-name" name="name" required placeholder="Nama lengkap warga" class="field-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-res-phone" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">No. HP / WhatsApp</label>
                    <input type="tel" id="new-res-phone" name="phone" placeholder="0812xxxxxxxx" class="field-input font-numeric">
                </div>
                <div>
                    <label for="new-res-fee" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tarif IPL / Bulan <span class="text-[#DC2626]">*</span></label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input type="text" id="new-res-fee" name="monthly_fee" inputmode="numeric" data-rupiah-input value="{{ number_format((int) ($setting->default_monthly_fee ?? 200000), 0, ',', '.') }}" required class="field-input field-input--with-prefix font-numeric">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-res-start" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Mulai Wajib IPL <span class="text-[#DC2626]">*</span></label>
                    <input type="month" id="new-res-start" name="start_billing_month" value="{{ now()->format('Y-m') }}" required class="field-input font-numeric">
                </div>
                <div>
                    <label for="new-res-last-paid" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Pembayaran Terakhir s/d</label>
                    <input type="month" id="new-res-last-paid" name="last_paid_month" value="{{ $previousMonth }}" class="field-input font-numeric">
                    <p class="mt-1 text-[11px] text-[#52606D]">Kosongkan jika belum pernah bayar.</p>
                </div>
            </div>

            <div>
                <label for="new-res-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan</label>
                <input type="text" id="new-res-notes" name="notes" placeholder="Opsional" class="field-input">
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" id="res-close-btn" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2">
                    <button type="submit" id="res-submit-btn" class="w-full sm:w-auto rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#047857] hover:bg-[#D1FAE5] cursor-pointer">
                        Simpan &amp; Tutup
                    </button>
                    <button
                        type="button"
                        id="res-save-continue-btn"
                        title="Simpan unit warga ini tanpa menutup menu agar cepat input unit berikutnya (Ctrl+Enter)"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
                    >
                        <i data-lucide="zap" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                        <span id="res-save-continue-label">Simpan &amp; Lanjut</span>
                    </button>
                </div>
            </div>
        </form>
    </dialog>

    {{-- Modal: Edit Warga --}}
    <dialog id="modal-edit-resident" class="modal-lg" closedby="any" aria-labelledby="modal-edit-resident-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <h1 id="modal-edit-resident-title" class="text-lg font-bold text-[#047857]">Edit Data Warga</h1>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-edit-resident" action="" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="edit-res-unit" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Kode Unit</label>
                    <input type="text" id="edit-res-unit" name="unit_code" required class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-res-payment-code" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Kode Bayar</label>
                    <input type="text" id="edit-res-payment-code" name="payment_code" maxlength="16" placeholder="010" class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-res-block" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Blok / RT</label>
                    <input type="text" id="edit-res-block" name="block" required class="field-input">
                </div>
            </div>

            <div>
                <label for="edit-res-name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Nama Warga</label>
                <input type="text" id="edit-res-name" name="name" required class="field-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-res-phone" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">No. HP / WA</label>
                    <input type="tel" id="edit-res-phone" name="phone" class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-res-fee" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tarif IPL / Bln</label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input type="text" id="edit-res-fee" name="monthly_fee" inputmode="numeric" data-rupiah-input required class="field-input field-input--with-prefix font-numeric">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-res-start" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Mulai Wajib IPL</label>
                    <input type="month" id="edit-res-start" name="start_billing_month" required class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-res-last-paid" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Terakhir Bayar s/d</label>
                    <input type="month" id="edit-res-last-paid" name="last_paid_month" class="field-input font-numeric">
                </div>
            </div>

            <div>
                <label for="edit-res-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan</label>
                <input type="text" id="edit-res-notes" name="notes" class="field-input">
            </div>

            <label for="edit-res-active" class="inline-flex min-h-[44px] items-center gap-2.5 cursor-pointer select-none">
                <input type="checkbox" id="edit-res-active" name="is_active" value="1" class="h-4 w-4 rounded accent-[#059669]">
                <span class="text-sm font-medium text-[#0F172A]">Unit aktif (wajib iuran bulanan)</span>
            </label>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white hover:bg-[#047857] cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </dialog>
@endsection
