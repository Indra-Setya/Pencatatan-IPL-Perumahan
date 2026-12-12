@extends('layouts.app')

@section('title', 'Monitoring Tunggakan · LokaIPL')

@section('content')
    <div class="mb-5 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#EA580C]">Deteksi Otomatis</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Monitoring Tunggakan IPL Warga
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Tunggakan tahun-tahun lama otomatis diringkas per <strong>tahun</strong> (<span class="font-numeric font-semibold">2023, 2024, 2025</span>), sedangkan tahun berjalan tampil per bulan (<span class="font-numeric font-semibold">Jan 26, Feb 26, ...</span>).
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
            <a
                href="{{ route('arrears.export-csv', request()->query()) }}"
                class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#047857] shadow-2xs hover:bg-[#ECFDF5]"
            >
                <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Export CSV</span>
            </a>
            <a href="{{ route('residents.index') }}" class="link-pill link-pill--emerald justify-center !py-2.5 !px-3.5 !text-xs sm:!text-sm">
                <i data-lucide="calendar-check-2" aria-hidden="true"></i>
                <span>Setup Warga</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    {{-- Arrears KPI Row --}}
    <div class="mb-5 grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div data-reveal class="ledger-card ledger-card--interactive p-4 border-[#FED7AA] bg-gradient-to-br from-white to-[#FFF7ED]">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#C2410C]">Total Nominal Tunggakan</p>
            <p data-countup="{{ $stats['total_arrears'] }}" class="kpi-amount mt-1.5 font-bold text-[#EA580C]">{{ $billing->formatRupiah($stats['total_arrears']) }}</p>
            <p class="mt-1 text-xs text-[#52606D]">Akumulasi {{ $stats['total_unpaid_months'] }} bulan belum lunas</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Unit Belum Lunas</p>
            <p class="kpi-amount mt-1.5 font-bold text-[#0F172A]">{{ $stats['units_with_arrears'] }} <span class="text-xs sm:text-sm font-sans font-medium text-[#52606D]">/ {{ $stats['total_active_units'] }}</span></p>
            <p class="mt-1 text-xs text-[#EA580C]">{{ $stats['critical_units'] }} unit menunggak ≥ 2 bln</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Unit Sudah Lunas</p>
            <p class="kpi-amount mt-1.5 font-bold text-[#059669]">{{ $stats['paid_up_units'] }} <span class="text-xs sm:text-sm font-sans font-medium text-[#52606D]">unit</span></p>
            <p class="mt-1 text-xs text-[#52606D]">Lunas s/d {{ $billing->formatMonthShort($billing->currentMonth()) }}</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4 bg-[#ECFDF5] border-[#A7F3D0]">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#047857]">Status Otomatis</p>
            <p class="mt-1.5 text-sm font-bold text-[#047857]">Berjalan setiap ganti bulan</p>
            <p class="mt-1 text-xs text-[#334155]">Tahun lama diringkas per tahun agar tabel tetap ringkas.</p>
        </div>
    </div>

    {{-- Filter Bar (Auto-Filter) --}}
    <div data-tour="arrears-filter" class="ledger-card p-4 mb-5">
        <search>
            <form action="{{ route('arrears.index') }}" method="GET" data-auto-filter class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
                <div class="{{ ($filters['q'] || $filters['block'] || $filters['severity'] !== 'all') ? 'lg:col-span-5' : 'lg:col-span-6' }}">
                    <label for="arr-q" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Cari Unit / Nama Warga</label>
                    <div class="input-group">
                        <i data-lucide="search" class="input-icon" aria-hidden="true"></i>
                        <input type="search" id="arr-q" name="q" value="{{ $filters['q'] }}" placeholder="Ketik nomor unit, kode bayar (010), atau nama warga..." class="field-input field-input--with-icon">
                    </div>
                </div>
                <div class="lg:col-span-3">
                    <label for="arr-severity" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Kategori Status</label>
                    <select id="arr-severity" name="severity" class="field-select">
                        <option value="all" @selected($filters['severity'] === 'all')>Semua Belum Lunas</option>
                        <option value="critical" @selected($filters['severity'] === 'critical')>Tunggakan ≥ 2 Bulan (Prioritas)</option>
                        <option value="current_only" @selected($filters['severity'] === 'current_only')>Belum Bayar Bulan Ini Saja</option>
                        <option value="lunas" @selected($filters['severity'] === 'lunas')>Sudah Lunas (0 Tunggakan)</option>
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label for="arr-block" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Blok</label>
                    <select id="arr-block" name="block" class="field-select">
                        <option value="">Semua Blok</option>
                        @foreach ($blocks as $block)
                            <option value="{{ $block }}" @selected($filters['block'] === $block)>{{ $block }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($filters['q'] || $filters['block'] || $filters['severity'] !== 'all')
                    <div class="lg:col-span-1">
                        <a href="{{ route('arrears.index') }}" class="w-full inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#CBD8D2] bg-white px-3 py-2.5 text-xs font-semibold text-[#475569] hover:bg-[#F1F5F9]">
                            Reset
                        </a>
                    </div>
                @endif
            </form>
        </search>
    </div>

    {{-- Arrears Table --}}
    <section data-reveal data-tour="arrears-table" class="ledger-card overflow-hidden">
        <div class="border-b border-[#E2ECE7] px-4 sm:px-5 py-3.5 sm:py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="arrears-table-title" class="text-sm font-bold text-[#0F172A]">Daftar Status Tagihan &amp; Tunggakan Unit</h2>
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5">
                <span class="text-xs font-semibold text-[#52606D]">Menampilkan {{ $items->count() }} dari {{ $items->total() }} unit</span>
                <form action="{{ route('arrears.index') }}" method="GET" data-auto-filter class="inline-flex items-center gap-1.5">
                    @foreach (request()->except(['per_page', 'page']) as $qKey => $qVal)
                        @if (is_string($qVal) && $qVal !== '')
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <label for="arr-per-page" class="text-[11px] font-semibold text-[#64748B]">Baris:</label>
                    <select id="arr-per-page" name="per_page" class="field-select field-select--compact !min-h-[32px] !py-1 !text-xs font-numeric font-semibold">
                        @foreach ([25, 50, 100] as $optPerPage)
                            <option value="{{ $optPerPage }}" @selected(($perPage ?? 25) === $optPerPage)>{{ $optPerPage }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div tabindex="0" role="region" aria-labelledby="arrears-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Unit &amp; Warga</th>
                        <th scope="col">Tarif / Bln</th>
                        <th scope="col">Terakhir Bayar</th>
                        <th scope="col">Periode Belum Lunas</th>
                        <th scope="col" class="text-right">Total Tunggakan</th>
                        <th scope="col" class="text-right">Tindakan Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $payNote = filled($setting->payment_instruction ?? null)
                                ? "\n\nInfo Pembayaran:\n".$setting->payment_instruction
                                : '';
                            $codeHint = $item['resident']->payment_code ? " (Kode Bayar: {$item['resident']->payment_code})" : '';
                            $waText = "Yth. Bapak/Ibu {$item['resident']->name} (Unit {$item['resident']->unit_code}{$codeHint}), menginformasikan tagihan IPL yang belum terbayar untuk periode: "
                                .implode(', ', $item['compact_arrears_badges'])
                                ." ({$item['unpaid_count']} bulan) dengan total {$billing->formatRupiah($item['total_arrears'])}. Mohon konfirmasi apabila sudah melakukan pembayaran.{$payNote}\n\nTerima kasih.";
                            $waUrl = $billing->buildWhatsAppUrl($item['resident']->phone, $waText);
                        @endphp
                        <tr data-row-id="arr-{{ $item['resident']->id }}">
                            <th scope="row">
                                <div class="flex items-center gap-2.5">
                                    <span class="inline-flex rounded-md px-2 py-0.5 font-numeric text-xs font-bold {{ $item['unpaid_count'] >= 2 ? 'bg-[#FEE2E2] text-[#B91C1C]' : ($item['unpaid_count'] === 1 ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#D1FAE5] text-[#047857]') }}">
                                        {{ $item['resident']->unit_code }}
                                    </span>
                                    <div class="text-left">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="font-semibold text-[#0F172A]">{{ $item['resident']->name }}</p>
                                            @if ($item['resident']->payment_code)
                                                <span class="inline-flex rounded-md border border-[#BAE6FD] bg-[#F0F9FF] px-1.5 py-0.5 font-numeric text-[10px] font-bold text-[#0369A1]">#{{ $item['resident']->payment_code }}</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-[#64748B]">{{ $item['resident']->block }}{{ $item['resident']->phone ? ' · '.$item['resident']->phone : '' }}</p>
                                    </div>
                                </div>
                            </th>
                            <td data-label="Tarif / Bln" class="font-numeric text-xs font-semibold text-[#334155]">
                                {{ $billing->formatRupiah($item['resident']->monthly_fee) }}
                            </td>
                            <td data-label="Terakhir Bayar">
                                <span class="inline-flex rounded-lg bg-[#EFF6F3] px-2.5 py-1 text-xs font-semibold text-[#334155]">
                                    {{ $item['effective_last_paid_label'] }}
                                </span>
                            </td>
                            <td data-label="Periode Belum Lunas" class="mobile-cell-stack">
                                @if (count($item['compact_arrears_badges']) > 0)
                                    <div class="flex flex-wrap justify-start gap-1">
                                        @foreach ($item['compact_arrears_badges'] as $badge)
                                            <span class="rounded-md px-2 py-0.5 font-numeric text-[11px] font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA]' : ($item['unpaid_count'] >= 2 ? 'bg-[#FFEDD5] text-[#C2410C]' : 'bg-[#FEF3C7] text-[#B45309]') }}">
                                                {{ $badge }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#D1FAE5] px-2.5 py-0.5 text-xs font-bold text-[#047857] w-fit">
                                        <i data-lucide="check" class="h-3 w-3" aria-hidden="true"></i>
                                        Lunas
                                    </span>
                                @endif
                            </td>
                            <td data-label="Total Tunggakan" class="text-right">
                                <span class="font-numeric text-sm font-bold {{ $item['total_arrears'] > 0 ? 'text-[#EA580C]' : 'text-[#059669]' }}">
                                    {{ $billing->formatRupiah($item['total_arrears']) }}
                                </span>
                                @if ($item['unpaid_count'] > 0)
                                    <p class="text-[11px] text-[#64748B]">{{ $item['unpaid_count'] }} bulan</p>
                                @endif
                            </td>
                            <td data-label="Tindakan Cepat" class="mobile-cell-stack text-right">
                                <div class="flex flex-wrap lg:flex-nowrap items-center justify-end gap-1.5">
                                    @if ($item['unpaid_count'] > 0)
                                        @if ($waUrl)
                                            <a
                                                href="{{ $waUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex min-h-[38px] items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1.5 text-xs font-semibold text-[#047857] hover:bg-[#D1FAE5]"
                                                title="Kirim pengingat langsung via WhatsApp ke {{ $item['resident']->phone }}"
                                            >
                                                <i data-lucide="send" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                                <span>Kirim WA</span>
                                            </a>
                                        @endif
                                        <button
                                            type="button"
                                            data-copy-wa="{{ $waText }}"
                                            class="inline-flex min-h-[38px] items-center gap-1 rounded-lg border border-[#CBD8D2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                                            title="Salin pesan pengingat WhatsApp"
                                        >
                                            <i data-lucide="message-square-text" class="h-3.5 w-3.5 text-[#059669]" aria-hidden="true"></i>
                                            <span>Salin</span>
                                        </button>
                                        <button
                                            type="button"
                                            data-open-dialog="modal-payment"
                                            data-resident-id="{{ $item['resident']->id }}"
                                            data-start-month="{{ $item['next_payable_month'] }}"
                                            data-fee="{{ $item['resident']->monthly_fee }}"
                                            data-months-count="{{ min(60, $item['unpaid_count']) }}"
                                            class="inline-flex min-h-[38px] items-center gap-1 rounded-lg bg-[#059669] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#047857] cursor-pointer"
                                        >
                                            <i data-lucide="zap" class="h-3.5 w-3.5 text-[#D1FAE5]" aria-hidden="true"></i>
                                            <span>Catat Bayar</span>
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            data-open-dialog="modal-payment"
                                            data-resident-id="{{ $item['resident']->id }}"
                                            data-start-month="{{ $item['next_payable_month'] }}"
                                            data-fee="{{ $item['resident']->monthly_fee }}"
                                            data-months-count="1"
                                            class="link-pill link-pill--emerald cursor-pointer"
                                        >
                                            <span>Bayar Di Muka</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-[#52606D]">
                                Tidak ada data unit yang cocok dengan filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-[#E2ECE7] bg-[#FAFDFB] px-5 py-4">
                {{ $items->links() }}
            </div>
        @endif
    </section>
@endsection
