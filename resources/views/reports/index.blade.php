@extends('layouts.app')

@section('title', 'Laporan Keuangan '.$data['official']['month_label'].' · LokaIPL')

@section('content')
    @php
        $official = $data['official'];
        $daily = $data['daily_trend'];
        $monthlyTrend = $data['monthly_payment_trend'];
        $ops = $data['operational'];
        $surplus = $data['treasury_surplus'];
        $alloc = $surplus['fund_allocation'];
        $proj = $surplus['forward_projection'];
        $monthBreak = $surplus['month_breakdown'];
        $hasMonthActivity = $official['income_total'] > 0 || $official['expense_total'] > 0;
        $monthlyNetDelta = $official['income_total'] - $official['expense_total'];
        $expenseCount = $official['routine_expenses']->count() + $official['non_routine_expenses']->count();
    @endphp

    {{-- Header & Unified Dashboard Controls --}}
    <div class="mb-5 sm:mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-2 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-[#047857]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#10B981]"></span>
                <span>Dashboard &amp; Laporan Kas</span>
            </div>
            <h1 class="page-title mt-2 font-bold text-[#0F172A]">
                Laporan Keuangan {{ $official['month_label'] }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                {{ $official['setting']->cluster_name }} · Pantau posisi kas, arus pemasukan &amp; pengeluaran, kepatuhan IPL, dan prioritas penagihan dalam satu layar.
            </p>
        </div>

        <div class="no-print flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center w-full xl:w-auto">
            <form action="{{ route('reports.index') }}" method="GET" data-auto-filter class="flex items-center gap-2 w-full sm:w-auto">
                <label for="rep-month" class="sr-only">Pilih Bulan Laporan</label>
                <select id="rep-month" name="month" class="field-select field-select--compact !w-full sm:!w-auto font-bold shadow-2xs">
                    @foreach ($official['month_options'] as $optYm => $optLabel)
                        <option value="{{ $optYm }}" @selected($data['month'] === $optYm)>{{ $optLabel }}</option>
                    @endforeach
                </select>
            </form>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
                <button
                    type="button"
                    data-open-dialog="modal-internal-transfer"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] px-3 py-2 text-xs font-bold text-[#0369A1] hover:bg-[#E0F2FE] cursor-pointer"
                >
                    <i data-lucide="arrow-left-right" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Mutasi Internal</span>
                </button>
                <a
                    href="{{ route('reports.official', ['month' => $data['month']]) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5]"
                >
                    <i data-lucide="file-text" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Cetak Resmi</span>
                </a>
                <a
                    href="{{ route('reports.matrix', ['year' => $data['year']]) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5]"
                >
                    <i data-lucide="table-2" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Matriks 12 Bln</span>
                </a>
                <a
                    href="{{ route('reports.export-csv', ['year' => $data['year'], 'range' => '6m']) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9]"
                >
                    <i data-lucide="download" class="h-3.5 w-3.5 shrink-0 text-[#059669]" aria-hidden="true"></i>
                    <span>CSV</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Mobile Quick-Action Row --}}
    <div class="no-print mb-4 grid grid-cols-2 gap-2.5 sm:hidden">
        <button
            type="button"
            data-open-dialog="modal-payment"
            class="flex min-h-[44px] items-center justify-center gap-2 rounded-2xl bg-[#059669] px-3 py-3 text-xs font-bold text-white shadow-sm shadow-[#059669]/25 cursor-pointer"
        >
            <i data-lucide="plus-circle" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
            <span>Catat Bayar IPL</span>
        </button>
        <button
            type="button"
            data-open-dialog="modal-expense"
            class="flex min-h-[44px] items-center justify-center gap-2 rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] px-3 py-3 text-xs font-bold text-[#C2410C] cursor-pointer"
        >
            <i data-lucide="minus-circle" class="h-4 w-4" aria-hidden="true"></i>
            <span>Catat Pengeluaran</span>
        </button>
    </div>

    @if (! $hasMonthActivity)
        <div role="status" class="mb-4 flex items-center gap-2.5 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-xs sm:text-sm text-[#92400E]">
            <i data-lucide="alert-circle" class="h-4 w-4 shrink-0 text-[#D97706]" aria-hidden="true"></i>
            <p>
                Belum ada pemasukan maupun pengeluaran pada <strong>{{ $official['month_label'] }}</strong>, sehingga <strong>Saldo Akhir</strong> sama dengan <strong>Sisa Saldo Awal</strong>. Pilih bulan bertanda <strong>•</strong> di dropdown jika ingin melihat periode lain yang berisi transaksi.
            </p>
        </div>
    @endif

    {{-- 1. Unified Cashflow Equation Strip: Sisa Saldo Awal + Pemasukan − Pengeluaran = Saldo Akhir --}}
    <section aria-label="Ringkasan rumus arus kas bulanan" data-reveal class="ledger-card mb-4 sm:mb-5 overflow-clip">
        <div class="grid grid-cols-1 xl:grid-cols-[1fr_auto_1fr_auto_1fr_auto_1.15fr] items-stretch">
            {{-- Step 1: Sisa Saldo Awal --}}
            <div class="p-4 sm:p-5 flex flex-col justify-between bg-white">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Sisa Saldo Awal</span>
                            <span class="block text-[11px] text-[#64748B]">Terbawa s/d {{ $official['prev_month_label'] }}</span>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#F1F5F9] text-[#475569]">
                            <i data-lucide="wallet-cards" class="h-4 w-4" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p data-countup="{{ $official['opening_total'] }}" class="kpi-amount mt-3 font-bold text-[#0F172A]">
                        {{ $billing->formatRupiah($official['opening_total']) }}
                    </p>
                </div>
                <div class="mt-3.5 pt-2.5 border-t border-[#EEF4F1] space-y-1 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#64748B]">Saldo Kas (Tunai)</span>
                        <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['opening_cash']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#64748B]">Saldo Bank</span>
                        <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['opening_bank']) }}</span>
                    </div>
                </div>
            </div>

            {{-- Operator + --}}
            <div class="flex items-center justify-center border-y xl:border-y-0 xl:border-x border-[#EEF4F1] bg-[#FAFDFB] py-1.5 xl:px-2.5" aria-hidden="true">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[#ECFDF5] font-numeric text-sm font-extrabold text-[#059669]">+</span>
            </div>

            {{-- Step 2: Pemasukan Bulan Ini --}}
            <div class="p-4 sm:p-5 flex flex-col justify-between bg-gradient-to-b from-[#F4FDF8] to-[#ECFDF5]/55">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#047857]">Pemasukan {{ $official['month_label'] }}</span>
                            <span class="block text-[11px] text-[#047857]/80">{{ $official['income_count'] }} transaksi masuk</span>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#D1FAE5] text-[#059669]">
                            <i data-lucide="arrow-down-left" class="h-4 w-4" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p data-countup="{{ $official['income_total'] }}" class="kpi-amount mt-3 font-bold text-[#047857]">
                        +{{ $billing->formatRupiah($official['income_total']) }}
                    </p>
                </div>
                <div class="mt-3.5 pt-2.5 border-t border-[#D1FAE5] space-y-1 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#047857]/80">Kas (Tunai)</span>
                        <span class="font-numeric font-semibold text-[#047857]">{{ $billing->formatRupiah($official['income_cash']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#047857]/80">Bank / Transfer</span>
                        <span class="font-numeric font-semibold text-[#047857]">{{ $billing->formatRupiah($official['income_bank']) }}</span>
                    </div>
                </div>
            </div>

            {{-- Operator − --}}
            <div class="flex items-center justify-center border-y xl:border-y-0 xl:border-x border-[#EEF4F1] bg-[#FAFDFB] py-1.5 xl:px-2.5" aria-hidden="true">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[#FFF7ED] font-numeric text-sm font-extrabold text-[#EA580C]">−</span>
            </div>

            {{-- Step 3: Pengeluaran Bulan Ini --}}
            <div class="p-4 sm:p-5 flex flex-col justify-between bg-gradient-to-b from-[#FFFBF5] to-[#FFF7ED]/60">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">Pengeluaran {{ $official['month_label'] }}</span>
                            <span class="block text-[11px] text-[#9A3412]/80">{{ $expenseCount }} pos biaya</span>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#FFEDD5] text-[#EA580C]">
                            <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p data-countup="{{ $official['expense_total'] }}" class="kpi-amount mt-3 font-bold text-[#EA580C]">
                        -{{ $billing->formatRupiah($official['expense_total']) }}
                    </p>
                </div>
                <div class="mt-3.5 pt-2.5 border-t border-[#FED7AA]/70 space-y-1 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#9A3412]/80">Kas (Tunai)</span>
                        <span class="font-numeric font-semibold text-[#C2410C]">{{ $billing->formatRupiah($official['expense_cash']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#9A3412]/80">Bank / Transfer</span>
                        <span class="font-numeric font-semibold text-[#C2410C]">{{ $billing->formatRupiah($official['expense_bank']) }}</span>
                    </div>
                </div>
            </div>

            {{-- Operator = --}}
            <div class="flex items-center justify-center border-y xl:border-y-0 xl:border-x border-[#EEF4F1] bg-[#FAFDFB] py-1.5 xl:px-2.5" aria-hidden="true">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[#047857] font-numeric text-sm font-extrabold text-white">=</span>
            </div>

            {{-- Step 4: Saldo Akhir Bulan Ini --}}
            <div class="treasury-hero rounded-none border-0 p-4 sm:p-5 text-white flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#D1FAE5]">Saldo Akhir</span>
                            <span class="block text-[11px] text-white/85">Posisi kas akhir {{ $official['month_label'] }}</span>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/18 text-white">
                            <i data-lucide="shield-check" class="h-4 w-4" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p data-countup="{{ $official['closing_total'] }}" class="kpi-amount mt-3 font-extrabold text-white">
                        {{ $billing->formatRupiah($official['closing_total']) }}
                    </p>
                </div>
                <div class="mt-3.5 pt-2.5 border-t border-white/20 space-y-1 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-white/85">Saldo Kas (Tunai)</span>
                        <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($official['closing_cash']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-white/85">Saldo Bank</span>
                        <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($official['closing_bank']) }}</span>
                    </div>
                    @if ($official['net_cash_transfer'] !== 0)
                        <p class="pt-1 text-[10px] text-[#D1FAE5]">
                            Termasuk mutasi internal: {{ $official['net_cash_transfer'] > 0 ? 'Bank → Kas' : 'Kas → Bank' }} {{ $billing->formatRupiah(abs($official['net_cash_transfer'])) }}
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Compact Operational Status Strip (Compliance · Surplus/Defisit · Tunggakan Aktif) --}}
    <section aria-label="Indikator operasional iuran dan tunggakan" class="mb-5 sm:mb-6 grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-3">
        {{-- Kepatuhan IPL Bulan Laporan --}}
        <article data-reveal class="ledger-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Kepatuhan IPL {{ $official['month_label'] }}</span>
                    <p class="mt-1 flex items-baseline gap-2">
                        <span class="font-numeric text-xl sm:text-2xl font-extrabold text-[#047857]">{{ $ops['compliance_rate'] }}%</span>
                        <span class="text-xs font-medium text-[#52606D]">
                            <strong class="font-numeric text-[#0F172A]">{{ $ops['paid_month_count'] }}/{{ $ops['active_residents_count'] }}</strong> unit lunas
                        </span>
                    </p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#059669]">
                    <i data-lucide="check-circle-2" class="h-4.5 w-4.5" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="h-2 w-full overflow-hidden rounded-full bg-[#E2ECE7]" role="progressbar" aria-valuenow="{{ $ops['compliance_rate'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase kepatuhan pembayaran IPL">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#059669] to-[#10B981] transition-all duration-700" style="width: {{ $ops['compliance_rate'] }}%"></div>
                </div>
                <div class="mt-2 flex items-center justify-between gap-2 text-[11px] text-[#64748B]">
                    <span>Target bulanan: <strong class="font-numeric text-[#334155]">{{ $billing->formatRupiah($ops['monthly_target']) }}</strong></span>
                    <a href="{{ route('residents.index') }}" class="font-semibold text-[#047857] hover:underline">Data Warga →</a>
                </div>
            </div>
        </article>

        {{-- Surplus / Defisit Bulan Laporan --}}
        <article data-reveal class="ledger-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">
                        {{ $monthlyNetDelta >= 0 ? 'Surplus Kas' : 'Defisit Kas' }} {{ $official['month_label'] }}
                    </span>
                    <p class="mt-1 font-numeric text-xl sm:text-2xl font-extrabold {{ $monthlyNetDelta > 0 ? 'text-[#047857]' : ($monthlyNetDelta < 0 ? 'text-[#EA580C]' : 'text-[#334155]') }}">
                        {{ $monthlyNetDelta > 0 ? '+' : '' }}{{ $billing->formatRupiah($monthlyNetDelta) }}
                    </p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $monthlyNetDelta >= 0 ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-[#FFF7ED] text-[#EA580C]' }}">
                    <i data-lucide="{{ $monthlyNetDelta >= 0 ? 'trending-up' : 'trending-down' }}" class="h-4.5 w-4.5" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-3 pt-2.5 border-t border-[#EEF4F1] flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#64748B]">
                <span>Selisih masuk &amp; keluar bulan ini</span>
                <div class="flex items-center gap-2.5 font-semibold">
                    <a href="{{ route('payments.index') }}" class="text-[#047857] hover:underline">Pembayaran</a>
                    <span class="text-[#CBD5E1]" aria-hidden="true">·</span>
                    <a href="{{ route('expenses.index') }}" class="text-[#C2410C] hover:underline">Pengeluaran</a>
                </div>
            </div>
        </article>

        {{-- Tunggakan Aktif Saat Ini --}}
        <article data-reveal class="ledger-card p-4 sm:p-5 flex flex-col justify-between {{ $ops['arrears_units_count'] > 0 ? 'border-[#FED7AA] bg-gradient-to-br from-white to-[#FFF7ED]/70' : 'border-[#A7F3D0] bg-gradient-to-br from-white to-[#ECFDF5]/70' }}">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider {{ $ops['arrears_units_count'] > 0 ? 'text-[#C2410C]' : 'text-[#047857]' }}">Tunggakan Aktif</span>
                    <p class="mt-1 font-numeric text-xl sm:text-2xl font-extrabold {{ $ops['arrears_units_count'] > 0 ? 'text-[#EA580C]' : 'text-[#059669]' }}">
                        {{ $billing->formatRupiah($ops['total_arrears_amount']) }}
                    </p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $ops['arrears_units_count'] > 0 ? 'bg-[#FEF3C7] text-[#D97706]' : 'bg-[#D1FAE5] text-[#059669]' }}">
                    <i data-lucide="{{ $ops['arrears_units_count'] > 0 ? 'clock-alert' : 'party-popper' }}" class="h-4.5 w-4.5" aria-hidden="true"></i>
                </span>
            </div>
            <div class="mt-3 pt-2.5 border-t border-[#E2ECE7] flex items-center justify-between gap-2 text-[11px]">
                <span class="text-[#52606D]">
                    @if ($ops['arrears_units_count'] > 0)
                        <strong class="font-numeric text-[#C2410C]">{{ $ops['arrears_units_count'] }} unit</strong> belum lunas s/d bulan ini
                    @else
                        Seluruh unit aktif sudah lunas
                    @endif
                </span>
                <a href="{{ route('arrears.index') }}" class="link-pill {{ $ops['arrears_units_count'] > 0 ? 'link-pill--orange' : 'link-pill--emerald' }} shrink-0">
                    <span>Tunggakan</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </article>
    </section>

    {{-- 3. Executive Treasury Surplus & Prepaid Projection Section (Presentation-Ready) --}}
    <section aria-label="Analisis kelebihan dana dan proyeksi bayar di muka" class="mb-5 sm:mb-6 space-y-4">
        {{-- Highlight Banner: Kelebihan Dana, Titipan Masa Depan & Ketahanan Kas --}}
        <div data-reveal class="ledger-card overflow-clip border-[#CBE7DA] bg-gradient-to-br from-white via-[#F7FCF9] to-[#F0F9FF]/60 p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-[#E2ECE7] pb-3.5">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#047857]">
                            <i data-lucide="sparkles" class="h-3 w-3" aria-hidden="true"></i>
                            <span>Analisis Kelebihan Dana &amp; Bayar di Muka</span>
                        </span>
                        @if ($alloc['has_surplus'])
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#059669] px-2.5 py-0.5 text-[11px] font-bold text-white">
                                <i data-lucide="check-circle-2" class="h-3 w-3" aria-hidden="true"></i>
                                <span>Dana Perbaikan Tersedia</span>
                            </span>
                        @endif
                    </div>
                    <p class="mt-1.5 text-xs text-[#52606D]">
                        Memisahkan <strong>Kelebihan Dana Murni</strong> (siap dipakai perbaikan/proyek) dari <strong>Dana Titipan Bayar di Muka</strong> dan <strong>Cadangan Wajib Operasional</strong> agar kas tidak defisit di bulan mendatang.
                    </p>
                </div>

                @if ($alloc['runway_months'] !== null)
                    <div class="shrink-0 self-start sm:self-center rounded-2xl border border-[#BAE6FD] bg-white px-3.5 py-2 text-left sm:text-right shadow-2xs">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-[#0369A1]">Ketahanan Kas (Runway)</span>
                        <span class="font-numeric text-lg font-extrabold text-[#0F172A]">{{ number_format($alloc['runway_months'], 1, ',', '.') }} Bulan</span>
                        <span class="block text-[10px] text-[#64748B]">Biaya rutin ~{{ $billing->formatRupiah($alloc['avg_monthly_routine']) }}/bln</span>
                    </div>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border {{ $alloc['has_surplus'] ? 'border-[#A7F3D0] bg-[#ECFDF5]/80' : 'border-[#E2ECE7] bg-white' }} p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider {{ $alloc['has_surplus'] ? 'text-[#047857]' : 'text-[#52606D]' }}">Kelebihan Dana Siap Pakai</span>
                        <span class="h-2.5 w-2.5 rounded-full bg-[#059669]"></span>
                    </div>
                    <p class="mt-1.5 font-numeric text-xl sm:text-2xl font-extrabold {{ $alloc['has_surplus'] ? 'text-[#047857]' : 'text-[#334155]' }}">
                        {{ $billing->formatRupiah($alloc['surplus_available']) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#52606D]">
                        @if ($alloc['has_surplus'])
                            Aman dipakai perbaikan fasilitas tanpa ganggu kas rutin.
                        @else
                            Belum ada surplus bebas di atas titipan &amp; cadangan wajib.
                        @endif
                    </p>
                </div>

                <div class="rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]/80 p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0369A1]">Dana Titipan Bayar di Muka</span>
                        <span class="h-2.5 w-2.5 rounded-full bg-[#0284C7]"></span>
                    </div>
                    <p class="mt-1.5 font-numeric text-xl sm:text-2xl font-extrabold text-[#0369A1]">
                        {{ $billing->formatRupiah($alloc['prepaid_liability']) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#0369A1]/85">
                        Dari <strong class="font-numeric">{{ $alloc['prepaid_units_count'] }} unit</strong> yang sudah lunas bulan mendatang.
                    </p>
                </div>

                <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB]/80 p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#B45309]">Cadangan Wajib Operasional</span>
                        <span class="h-2.5 w-2.5 rounded-full bg-[#F59E0B]"></span>
                    </div>
                    <p class="mt-1.5 font-numeric text-xl sm:text-2xl font-extrabold text-[#B45309]">
                        {{ $billing->formatRupiah($alloc['operational_buffer']) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#92400E]/85">
                        {{ $alloc['buffer_mode'] === 'manual' ? 'Nominal manual dari menu Pengaturan.' : 'Otomatis 1× rata-rata biaya rutin bulanan.' }}
                    </p>
                </div>
            </div>

            @if ($monthBreak['prepaid_ipl'] > 0 || $monthBreak['extra_fund'] > 0 || $monthBreak['discount_given'] > 0 || $alloc['cumulative_extra_fund'] > 0)
                <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-[#E2ECE7] pt-3 text-xs">
                    <span class="font-semibold text-[#475569]">Rincian Transparansi {{ $official['month_label'] }}:</span>
                    @if ($monthBreak['prepaid_ipl'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] px-2.5 py-1 font-medium text-[#0369A1]">
                            Bayar di Muka Masuk: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['prepaid_ipl']) }}</strong>
                        </span>
                    @endif
                    @if ($monthBreak['extra_fund'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 font-medium text-[#047857]">
                            Dana Pengembangan Bln Ini: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['extra_fund']) }}</strong>
                        </span>
                    @endif
                    @if ($alloc['cumulative_extra_fund'] > $monthBreak['extra_fund'])
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-white px-2.5 py-1 font-medium text-[#047857]">
                            Total Dana Pengembangan: <strong class="font-numeric">{{ $billing->formatRupiah($alloc['cumulative_extra_fund']) }}</strong>
                        </span>
                    @endif
                    @if ($monthBreak['discount_given'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-2.5 py-1 font-medium text-[#B45309]">
                            Diskon Promo Diberikan: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['discount_given']) }}</strong>
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- 2 New Executive Charts: Alokasi Saldo & Kelebihan Dana + Proyeksi Pemasukan Terkunci 12 Bulan --}}
        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
            {{-- Chart Baru 1: Komposisi Saldo & Kelebihan Dana --}}
            <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-5 flex flex-col">
                <div class="mb-3">
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Alokasi Saldo &amp; Kelebihan Dana</h2>
                    <p class="text-xs text-[#52606D]">Posisi pembagian Saldo Akhir {{ $official['month_label'] }} ({{ $billing->formatRupiah($alloc['closing_total']) }}).</p>
                </div>
                <div class="relative h-56 flex-1">
                    <canvas
                        data-chart="fund-allocation"
                        data-payload='@json($alloc)'
                        aria-label="Grafik alokasi saldo akhir antara kelebihan dana siap perbaikan, dana titipan bayar di muka, dan cadangan operasional"
                    ></canvas>
                </div>
                <p class="mt-3 rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2 text-[11px] text-[#475569]">
                    <strong>Rumus Sehat:</strong> Kelebihan Dana = Saldo Akhir − Titipan Bayar di Muka − Cadangan Wajib. Nilai positif menandakan dana aman dialokasikan ke proyek perbaikan.
                </p>
            </div>

            {{-- Chart Baru 2: Proyeksi Pemasukan Terkunci 12 Bulan ke Depan --}}
            <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7 flex flex-col">
                <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Proyeksi Pemasukan Terkunci (12 Bulan ke Depan)</h2>
                        <p class="text-xs text-[#52606D]">Iuran periode <strong>{{ $proj['period_label'] }}</strong> yang sudah lunas di muka vs potensi tagihan tersisa.</p>
                    </div>
                    <span class="shrink-0 self-start rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#047857]">
                        Terkunci: <span class="font-numeric">{{ $billing->formatRupiah($proj['total_locked_12m']) }}</span> ({{ $proj['locked_coverage_pct'] }}%)
                    </span>
                </div>
                <div class="relative h-56 sm:h-64 flex-1">
                    <canvas
                        data-chart="forward-projection"
                        data-payload='@json($proj)'
                        aria-label="Grafik proyeksi pemasukan IPL yang sudah lunas di muka untuk 12 bulan ke depan"
                    ></canvas>
                </div>
                <p class="mt-3 rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2 text-[11px] text-[#475569]">
                    <strong>Poin Presentasi Warga:</strong>
                    @if ($proj['total_locked_12m'] > 0)
                        Sebesar <strong>{{ $billing->formatRupiah($proj['total_locked_12m']) }}</strong> iuran 12 bulan ke depan sudah lunas lebih awal. Semakin tinggi batang hijau, semakin stabil kas operasional dan semakin cepat perbaikan fasilitas terealisasi.
                    @else
                        Belum ada pembayaran IPL di muka untuk 12 bulan ke depan. Tawarkan paket <strong>6 Bulan (-{{ (int) ($official['setting']->promo_6m_discount_percent ?? 5) }}%)</strong> atau <strong>12 Bulan (Gratis {{ (int) ($official['setting']->promo_12m_free_months ?? 1) }} Bln)</strong> agar kas cluster terkunci lebih awal.
                    @endif
                </p>
            </div>
        </div>
    </section>

    {{-- 4. 4 Distinct Monthly & Daily Analytics Charts (Zero overlapping data!) --}}
    <section aria-label="Grafik ringkasan bulan laporan" class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        {{-- Grafik 1: Pemasukan & Pengeluaran Bulan Terpilih --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-6 xl:col-span-7 flex flex-col">
            <div class="mb-3 sm:mb-4">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Pemasukan &amp; Pengeluaran ({{ $official['month_label'] }})</h2>
                <p class="text-xs text-[#52606D]">Perbandingan langsung total dana masuk, pengeluaran, dan selisih kas khusus bulan laporan.</p>
            </div>
            <div class="relative h-64 sm:h-72 flex-1">
                <canvas
                    data-chart="monthly-income-expense"
                    data-payload='@json($data['income_vs_expense'])'
                    aria-label="Grafik perbandingan pemasukan dan pengeluaran bulan {{ $official['month_label'] }}"
                ></canvas>
            </div>
        </div>

        {{-- Grafik 2: Porsi Pengeluaran Bulan Terpilih --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-6 xl:col-span-5 flex flex-col">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Porsi Pengeluaran ({{ $official['month_label'] }})</h2>
                <p class="text-xs text-[#52606D]">Distribusi biaya operasional per kategori pada bulan laporan.</p>
            </div>

            @if (count($data['expense_by_category']) > 0)
                <div class="relative h-52 my-1">
                    <canvas
                        data-chart="expense-donut"
                        data-payload='@json($data['expense_by_category'])'
                        aria-label="Grafik donat porsi pengeluaran per kategori bulan {{ $official['month_label'] }}"
                    ></canvas>
                </div>
                <ul class="mt-3 space-y-2 border-t border-[#EEF4F1] pt-3">
                    @foreach ($data['expense_by_category'] as $cat)
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $cat['color'] }}"></span>
                                <span class="truncate font-medium text-[#334155]">{{ $cat['name'] }}</span>
                            </span>
                            <span class="shrink-0 font-numeric font-semibold text-[#0F172A]">
                                {{ $billing->formatRupiah($cat['total']) }}
                                <span class="text-[#64748B] font-normal">({{ $cat['percentage'] }}%)</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-[#DCE9E2] bg-[#F8FBF9] py-12 px-4 text-center">
                    <i data-lucide="receipt-text" class="h-8 w-8 text-[#94A3B8]" aria-hidden="true"></i>
                    <p class="mt-2 text-sm font-bold text-[#334155]">Belum Ada Pengeluaran di {{ $official['month_label'] }}</p>
                    <p class="mt-1 text-xs text-[#64748B]">Catat pengeluaran pada bulan ini agar porsi per kategori tampil di sini.</p>
                </div>
            @endif
        </div>
    </section>

    <section aria-label="Grafik tren pembayaran harian dan 6 bulan" class="mt-4 sm:mt-5 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        {{-- Grafik 3: Tren Pembayaran Harian di Bulan Laporan --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7 flex flex-col">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Tren Pembayaran Harian ({{ $official['month_label'] }})</h2>
                    <p class="text-xs text-[#52606D]">Pola tanggal bayar warga (awal, tengah, atau akhir bulan) untuk edukasi bayar tepat waktu.</p>
                </div>
                @if ($daily['average_day'] !== null)
                    <span class="shrink-0 self-start rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#047857]">
                        Rata-rata: <span class="font-numeric">Tgl {{ $daily['average_day'] }}</span>
                    </span>
                @endif
            </div>

            <div class="mb-3 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                <div class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-[#047857]">Awal (Tgl 1–10)</span>
                        <span class="font-numeric font-extrabold text-[#047857]">{{ $daily['early_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] text-[#047857]/85">
                        {{ $billing->formatRupiah($daily['early_amount']) }} ({{ $daily['early_count'] }} trx)
                    </p>
                </div>
                <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB] px-3 py-2">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-[#B45309]">Tengah (Tgl 11–20)</span>
                        <span class="font-numeric font-extrabold text-[#B45309]">{{ $daily['mid_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] text-[#B45309]/85">
                        {{ $billing->formatRupiah($daily['mid_amount']) }} ({{ $daily['mid_count'] }} trx)
                    </p>
                </div>
                <div class="rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-3 py-2">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-[#C2410C]">Akhir (Tgl 21–{{ count($daily['labels']) }})</span>
                        <span class="font-numeric font-extrabold text-[#C2410C]">{{ $daily['late_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] text-[#C2410C]/85">
                        {{ $billing->formatRupiah($daily['late_amount']) }} ({{ $daily['late_count'] }} trx)
                    </p>
                </div>
            </div>

            <div class="relative h-56 sm:h-64 flex-1">
                <canvas
                    data-chart="daily-payment-trend"
                    data-payload='@json($daily)'
                    aria-label="Grafik tren pembayaran harian tanggal 1 sampai akhir bulan {{ $official['month_label'] }}"
                ></canvas>
            </div>

            <p class="mt-3 rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2 text-xs text-[#475569]">
                <strong>Insight Pembayaran:</strong>
                @if ($daily['total_count'] === 0)
                    Belum ada transaksi pembayaran tercatat pada bulan {{ $official['month_label'] }}.
                @elseif ($daily['early_pct'] >= 60)
                    Sebanyak <strong>{{ $daily['early_pct'] }}%</strong> pembayaran sudah masuk di <strong>awal bulan (Tgl 1–10)</strong>. Konsistensi bayar di awal bulan menjaga operasional satpam, sampah, dan PJU tetap lancar.
                @else
                    Baru <strong>{{ $daily['early_pct'] }}%</strong> pembayaran masuk di <strong>awal bulan (Tgl 1–10)</strong>, sedangkan <strong>{{ $daily['mid_pct'] + $daily['late_pct'] }}%</strong> masuk di tengah/akhir bulan. Membayar di awal bulan sangat membantu kelancaran kas rutin.
                @endif
            </p>
        </div>

        {{-- Grafik 4: Tren Arus Kas & Pembayaran 6 Bulan Terakhir --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-5 flex flex-col">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Tren Pembayaran Bulanan (6 Bulan)</h2>
                <p class="text-xs text-[#52606D]">Pemasukan IPL vs Pengeluaran periode <strong>{{ $monthlyTrend['period_label'] }}</strong>.</p>
            </div>
            <div class="relative h-64 sm:h-72 lg:h-80 flex-1">
                <canvas
                    data-chart="cashflow"
                    data-payload='@json($monthlyTrend)'
                    aria-label="Grafik tren pembayaran dan pengeluaran 6 bulan terakhir"
                ></canvas>
            </div>
        </div>
    </section>

    {{-- 4. Operational Action Panel: Mutasi Kas Bulan Laporan + Prioritas Penagihan --}}
    <section aria-label="Mutasi kas terbaru dan prioritas penagihan" class="mt-4 sm:mt-5 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        {{-- Mutasi Kas Terbaru Bulan Laporan --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-7 flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Mutasi Kas {{ $official['month_label'] }}</h2>
                    <p class="text-xs text-[#52606D]">8 transaksi pemasukan IPL &amp; pengeluaran terbaru di bulan laporan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('payments.index') }}" class="link-pill link-pill--emerald">
                        <span>Pembayaran</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('expenses.index') }}" class="link-pill link-pill--orange">
                        <span>Pengeluaran</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="divide-y divide-[#EEF4F1] flex-1">
                @forelse ($ops['recent_activities'] as $act)
                    <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $act['type'] === 'income' ? 'bg-[#D1FAE5] text-[#059669]' : ($act['type'] === 'transfer' ? 'bg-[#E0F2FE] text-[#0284C7]' : 'bg-[#FFEDD5] text-[#EA580C]') }}">
                                <i data-lucide="{{ $act['type'] === 'income' ? 'arrow-down-left' : ($act['type'] === 'transfer' ? 'arrow-left-right' : 'arrow-up-right') }}" class="h-4 w-4" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0F172A]">{{ $act['title'] }}</p>
                                <p class="truncate text-xs text-[#52606D]">{{ $act['subtitle'] }} · {{ $act['date']->format('d/m/Y') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <div class="text-right">
                                <p class="font-numeric text-sm font-bold {{ $act['type'] === 'income' ? 'text-[#047857]' : ($act['type'] === 'transfer' ? 'text-[#0369A1]' : 'text-[#EA580C]') }}">
                                    {{ $act['type'] === 'income' ? '+' : ($act['type'] === 'transfer' ? '⇄ ' : '-') }}{{ $billing->formatRupiah($act['amount']) }}
                                </p>
                                <p class="font-numeric text-[11px] text-[#64748B]">{{ $act['reference'] }}</p>
                            </div>
                            @if (! empty($act['delete_url']))
                                <button
                                    type="button"
                                    data-open-dialog="modal-confirm-delete"
                                    data-delete-action="{{ $act['delete_url'] }}"
                                    data-delete-label="mutasi internal {{ $act['title'] }} ({{ $act['reference'] }})"
                                    aria-label="Hapus mutasi internal {{ $act['reference'] }}"
                                    class="no-print inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#DCE9E2] bg-[#F8FBF9] py-10 px-4 text-center">
                        <i data-lucide="inbox" class="h-7 w-7 text-[#94A3B8]" aria-hidden="true"></i>
                        <p class="mt-2 text-sm font-bold text-[#334155]">Belum Ada Mutasi di {{ $official['month_label'] }}</p>
                        <p class="mt-1 text-xs text-[#64748B]">Gunakan tombol <strong>Catat Bayar</strong> atau <strong>Pengeluaran</strong> di kanan atas untuk mulai mencatat.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Prioritas Penagihan --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Prioritas Penagihan</h2>
                    <p class="text-xs text-[#52606D]">Unit dengan tunggakan tertinggi saat ini (tahun lama diringkas per tahun).</p>
                </div>
                <a href="{{ route('arrears.index') }}" class="link-pill link-pill--orange shrink-0">
                    <span>Semua ({{ $ops['arrears_units_count'] }})</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="space-y-3 flex-1">
                @forelse ($ops['top_arrears'] as $item)
                    <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex shrink-0 rounded-md bg-[#059669] px-2 py-0.5 font-numeric text-[11px] font-bold text-white">
                                    {{ $item['resident']->unit_code }}
                                </span>
                                <span class="truncate text-sm font-bold text-[#0F172A]">{{ $item['resident']->name }}</span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                @foreach ($item['compact_arrears_badges'] as $badge)
                                    <span class="rounded-md px-1.5 py-0.5 font-numeric text-[10px] font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                                        {{ $badge }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#E2ECE7] shrink-0">
                            <p class="font-numeric text-sm font-bold text-[#EA580C]">{{ $billing->formatRupiah($item['total_arrears']) }}</p>
                            <button
                                type="button"
                                data-open-dialog="modal-payment"
                                data-resident-id="{{ $item['resident']->id }}"
                                data-start-month="{{ $item['next_payable_month'] }}"
                                data-fee="{{ $item['resident']->monthly_fee }}"
                                data-months-count="{{ min(12, $item['unpaid_count']) }}"
                                class="inline-flex min-h-[34px] items-center gap-1 rounded-lg bg-[#059669] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#047857] cursor-pointer"
                            >
                                <i data-lucide="zap" class="h-3.5 w-3.5 text-[#D1FAE5]" aria-hidden="true"></i>
                                <span>Bayar</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-6 text-center">
                        <i data-lucide="party-popper" class="h-7 w-7 text-[#059669]" aria-hidden="true"></i>
                        <p class="mt-2 text-sm font-bold text-[#047857]">Semua Unit Sudah Lunas!</p>
                        <p class="mt-1 text-xs text-[#52606D]">Tidak ada tunggakan IPL yang perlu ditagih saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
