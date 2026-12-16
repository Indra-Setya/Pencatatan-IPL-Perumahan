@extends('layouts.app')

@section('title', 'Laporan Keuangan '.$data['official']['month_label'].' · LokaIPL')

@section('content')
    @php
        $official = $data['official'];
        $daily = $data['daily_trend'];
        $monthlyTrend = $data['monthly_payment_trend'];
        $allocatedBalance = $data['monthly_allocated_balance'];
        $ops = $data['operational'];
        $surplus = $data['treasury_surplus'];
        $alloc = $surplus['fund_allocation'];
        $proj = $surplus['forward_projection'];
        $monthBreak = $surplus['month_breakdown'];
        $hasMonthActivity = $official['income_total'] > 0 || $official['expense_total'] > 0;
        $monthlyNetDelta = $official['income_total'] - $official['expense_total'];
        $expenseCount = $official['routine_expenses']->count() + $official['non_routine_expenses']->count();
        $hasExpenseCategories = count($data['expense_by_category']) > 0;
    @endphp

    {{-- Header & Dashboard Toolbar --}}
    <div class="mb-5 sm:mb-6 print:mb-1.5 flex flex-col gap-3.5 print:gap-2 xl:flex-row xl:items-end xl:justify-between print:flex-row print:items-center print:justify-between">
        <div class="min-w-0">
            <p class="text-[11px] sm:text-xs print:text-[8px] font-bold uppercase tracking-[0.14em] text-[#059669]">
                Buku Kas &amp; Monitoring IPL · {{ $official['setting']->cluster_name }}
            </p>
            <h1 class="page-title mt-1 print:mt-0 font-bold text-[#0F172A]">
                Laporan Keuangan {{ $official['month_label'] }}
            </h1>
            <p class="mt-1 print:hidden text-xs sm:text-sm text-[#52606D]">
                {{ $official['setting']->cluster_name }} · Ringkasan saldo kas, arus kas 6 bulan, alokasi hak periode IPL, tunggakan, &amp; proyeksi dana.
            </p>
        </div>

        {{-- Clean Period & Timestamp Badge Shown Only on Print --}}
        <div class="hidden print:flex shrink-0 items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#DCE9E2] bg-white px-2.5 py-0.5 text-[9px] font-bold text-[#0F172A] whitespace-nowrap">
                <span class="h-1.5 w-1.5 rounded-full bg-[#059669]" aria-hidden="true"></span>
                <span>Periode: {{ $official['month_label'] }}</span>
            </span>
            <span class="font-numeric text-[8.5px] text-[#64748B]">Dicetak {{ now()->format('d/m/Y H:i') }} · Hal. 1/2</span>
        </div>

        <div data-tour="report-toolbar" class="no-print flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center w-full xl:w-auto">
            <form action="{{ route('reports.index') }}" method="GET" data-auto-filter class="flex items-center gap-2 w-full sm:w-auto">
                <label for="rep-month" class="sr-only">Pilih Bulan Laporan</label>
                <select id="rep-month" name="month" class="field-select field-select--compact !w-full sm:!w-auto !rounded-full font-bold shadow-2xs">
                    @foreach ($official['month_options'] as $optYm => $optLabel)
                        <option value="{{ $optYm }}" @selected($data['month'] === $optYm)>Periode: {{ $optLabel }}</option>
                    @endforeach
                </select>
            </form>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-1.5 w-full sm:w-auto">
                <button
                    type="button"
                    data-print-page
                    title="Cetak ringkasan visual 1 halaman (kartu saldo, grafik & mutasi) untuk share ke grup WA"
                    class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#047857] shadow-2xs hover:bg-[#D1FAE5] cursor-pointer"
                >
                    <i data-lucide="printer" class="h-3.5 w-3.5 shrink-0 text-[#059669]" aria-hidden="true"></i>
                    <span>Cetak Grafik</span>
                </button>
                <a
                    href="{{ route('reports.official', ['month' => $data['month']]) }}"
                    title="Buka laporan rincian akuntansi formal (A/B/C/D) lengkap dengan kolom tanda tangan pengurus"
                    class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-full border border-[#DCE9E2] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] shadow-2xs hover:border-[#A7F3D0] hover:text-[#047857]"
                >
                    <i data-lucide="file-text" class="h-3.5 w-3.5 shrink-0 text-[#059669]" aria-hidden="true"></i>
                    <span>Laporan Resmi (TTD)</span>
                </a>
                <a
                    href="{{ route('reports.matrix', ['year' => $data['year']]) }}"
                    class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-full border border-[#DCE9E2] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] shadow-2xs hover:border-[#A7F3D0] hover:text-[#047857]"
                >
                    <i data-lucide="table-2" class="h-3.5 w-3.5 shrink-0 text-[#059669]" aria-hidden="true"></i>
                    <span>Matriks 12 Bln</span>
                </a>
                <button
                    type="button"
                    data-open-dialog="modal-internal-transfer"
                    class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-full border border-[#DCE9E2] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] shadow-2xs hover:border-[#BAE6FD] hover:text-[#0369A1] cursor-pointer"
                >
                    <i data-lucide="arrow-left-right" class="h-3.5 w-3.5 shrink-0 text-[#0284C7]" aria-hidden="true"></i>
                    <span>Mutasi Internal</span>
                </button>
                <a
                    href="{{ route('reports.export-csv', ['year' => $data['year'], 'range' => '6m']) }}"
                    class="col-span-2 sm:col-span-1 inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-full border border-[#DCE9E2] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] shadow-2xs hover:border-[#A7F3D0] hover:text-[#047857]"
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

    @php
        $stepSettingsDone = (int) $official['setting']->opening_cash_balance > 0
            || (int) $official['setting']->opening_bank_balance > 0
            || (filled($official['setting']->admin_name) && mb_strtolower(trim((string) $official['setting']->admin_name)) !== 'admin ipl');
        $stepResidentsDone = $ops['active_residents_count'] > 0;
        $stepTransactionDone = $hasMonthActivity || $official['closing_total'] !== $official['opening_total'];
        $stepShareDone = (bool) $official['setting']->public_transparency_enabled && $stepResidentsDone && $stepTransactionDone;
        $completedOnboardingSteps = ($stepSettingsDone ? 1 : 0) + ($stepResidentsDone ? 1 : 0) + ($stepTransactionDone ? 1 : 0) + ($stepShareDone ? 1 : 0);
        $allOnboardingDone = $completedOnboardingSteps === 4;
        $onboardingPublicUrl = route('public.transparency', ['token' => $official['setting']->public_token]);
    @endphp

    {{-- Quick-Start Onboarding Checklist (Automatically hidden once dismissed or complete; re-openable via ? Help button) --}}
    <section
        id="onboarding-checklist-card"
        data-all-done="{{ $allOnboardingDone ? '1' : '0' }}"
        hidden
        aria-labelledby="onboarding-checklist-title"
        class="no-print mb-5 rounded-2xl border border-[#A7F3D0] bg-gradient-to-r from-[#ECFDF5] via-[#F4FDF9] to-white p-4 sm:p-5 shadow-2xs"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#059669] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                        <i data-lucide="compass" class="h-3 w-3" aria-hidden="true"></i>
                        Panduan Mulai Cepat
                    </span>
                    <span class="font-numeric text-xs font-bold text-[#047857]">{{ $completedOnboardingSteps }}/4 Langkah Selesai</span>
                </div>
                <h2 id="onboarding-checklist-title" class="mt-1.5 text-sm sm:text-base font-bold text-[#0F172A]">
                    Baru memakai LokaIPL? Ikuti 4 langkah singkat atau mulai tur layar 1 menit.
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    data-start-tour
                    class="flex-1 sm:flex-none inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="play" class="h-3.5 w-3.5 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Mulai Tur 1 Menit</span>
                </button>
                <button
                    type="button"
                    data-dismiss-onboarding
                    class="inline-flex min-h-[38px] items-center justify-center gap-1 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    <span>Sembunyikan</span>
                </button>
            </div>
        </div>

        <div class="mt-3.5 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <button
                type="button"
                data-open-dialog="modal-cluster-settings"
                class="flex items-start gap-2.5 rounded-xl border {{ $stepSettingsDone ? 'border-[#A7F3D0] bg-white/85' : 'border-[#DCE9E2] bg-white hover:border-[#10B981]' }} p-3 text-left transition cursor-pointer"
            >
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $stepSettingsDone ? 'bg-[#059669] text-white' : 'border border-[#CBD8D2] text-[#64748B]' }}">
                    {{ $stepSettingsDone ? '✓' : '1' }}
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-bold {{ $stepSettingsDone ? 'text-[#047857]' : 'text-[#0F172A]' }}">Atur Cluster &amp; Saldo Awal</span>
                    <span class="mt-0.5 block text-[11px] text-[#52606D]">Nama cluster, tarif default &amp; penandatangan.</span>
                </span>
            </button>

            <a
                href="{{ route('residents.index') }}"
                class="flex items-start gap-2.5 rounded-xl border {{ $stepResidentsDone ? 'border-[#A7F3D0] bg-white/85' : 'border-[#DCE9E2] bg-white hover:border-[#10B981]' }} p-3 text-left transition"
            >
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $stepResidentsDone ? 'bg-[#059669] text-white' : 'border border-[#CBD8D2] text-[#64748B]' }}">
                    {{ $stepResidentsDone ? '✓' : '2' }}
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-bold {{ $stepResidentsDone ? 'text-[#047857]' : 'text-[#0F172A]' }}">Isi / Impor Data Warga</span>
                    <span class="mt-0.5 block text-[11px] text-[#52606D]">{{ $stepResidentsDone ? $ops['active_residents_count'].' unit aktif terdaftar.' : 'Tambah unit atau impor massal CSV/Excel.' }}</span>
                </span>
            </a>

            <button
                type="button"
                data-open-dialog="modal-payment"
                class="flex items-start gap-2.5 rounded-xl border {{ $stepTransactionDone ? 'border-[#A7F3D0] bg-white/85' : 'border-[#DCE9E2] bg-white hover:border-[#10B981]' }} p-3 text-left transition cursor-pointer"
            >
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $stepTransactionDone ? 'bg-[#059669] text-white' : 'border border-[#CBD8D2] text-[#64748B]' }}">
                    {{ $stepTransactionDone ? '✓' : '3' }}
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-bold {{ $stepTransactionDone ? 'text-[#047857]' : 'text-[#0F172A]' }}">Catat Transaksi Pertama</span>
                    <span class="mt-0.5 block text-[11px] text-[#52606D]">Input iuran 1–60 bln atau pengeluaran kas.</span>
                </span>
            </button>

            <button
                type="button"
                data-copy-wa="{{ $onboardingPublicUrl }}"
                data-copy-toast="Link transparansi warga berhasil disalin untuk grup WA!"
                class="flex items-start gap-2.5 rounded-xl border {{ $stepShareDone ? 'border-[#A7F3D0] bg-white/85' : 'border-[#DCE9E2] bg-white hover:border-[#10B981]' }} p-3 text-left transition cursor-pointer"
            >
                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $stepShareDone ? 'bg-[#059669] text-white' : 'border border-[#CBD8D2] text-[#64748B]' }}">
                    {{ $stepShareDone ? '✓' : '4' }}
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-bold {{ $stepShareDone ? 'text-[#047857]' : 'text-[#0F172A]' }}">Bagikan Link Transparansi</span>
                    <span class="mt-0.5 block text-[11px] text-[#52606D]">Klik untuk salin link baca-saja ke grup WA.</span>
                </span>
            </button>
        </div>
    </section>

    @if (! $hasMonthActivity)
        <div role="status" class="no-print mb-4 flex items-center gap-2.5 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-xs sm:text-sm text-[#92400E]">
            <i data-lucide="alert-circle" class="h-4 w-4 shrink-0 text-[#D97706]" aria-hidden="true"></i>
            <p>
                Belum ada pemasukan maupun pengeluaran pada <strong>{{ $official['month_label'] }}</strong>, sehingga <strong>Saldo Akhir</strong> tetap sama dengan <strong>Sisa Saldo Awal</strong>. Pilih bulan bertanda <strong>•</strong> di dropdown untuk melihat periode yang berisi transaksi.
            </p>
        </div>
    @endif

    {{-- TIER 1: Signature Editorial Bento — Deep-Emerald Saldo Hero (4 col) + 3 Crisp KPI Cards (8 col) --}}
    <section aria-label="Ringkasan saldo kas dan metrik utama" class="grid grid-cols-1 gap-4 lg:grid-cols-12 print:grid-cols-12 print:gap-2.5">
        {{-- Left Hero: Saldo Akhir + Kas/Bank Split + Kepatuhan IPL --}}
        <div data-reveal data-tour="report-hero" class="treasury-hero p-5 sm:p-6 print:p-3.5 text-white lg:col-span-4 print:col-span-4 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 print:px-2 print:py-0.5 text-[11px] print:text-[8.5px] font-bold uppercase tracking-wider text-white whitespace-nowrap">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5 print:h-3 print:w-3 shrink-0" aria-hidden="true"></i>
                        Saldo Kas Akhir
                    </span>
                    <span class="text-[11px] print:text-[8.5px] font-medium text-white/80 whitespace-nowrap">
                        <span class="print:hidden">Sisa Saldo Awal:</span><span class="hidden print:inline">Awal:</span> <strong class="font-numeric text-white">{{ $billing->formatRupiah($official['opening_total']) }}</strong>
                    </span>
                </div>

                <p data-countup="{{ $official['closing_total'] }}" class="hero-amount mt-4 print:mt-2.5 font-bold text-white whitespace-nowrap">
                    {{ $billing->formatRupiah($official['closing_total']) }}
                </p>

                <div class="mt-2.5 print:mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs print:text-[9px] text-white/85">
                    <span class="whitespace-nowrap">Kas Tunai <strong class="font-numeric text-white">{{ $billing->formatRupiah($official['closing_cash']) }}</strong></span>
                    <span class="opacity-50" aria-hidden="true">·</span>
                    <span class="whitespace-nowrap">Bank <strong class="font-numeric text-white">{{ $billing->formatRupiah($official['closing_bank']) }}</strong></span>
                </div>

                @if ($official['net_cash_transfer'] !== 0)
                    <p class="mt-1 print:mt-0.5 text-[11px] print:text-[8.5px] text-[#A7F3D0]">
                        Mutasi internal: {{ $official['net_cash_transfer'] > 0 ? 'Bank → Kas' : 'Kas → Bank' }} {{ $billing->formatRupiah(abs($official['net_cash_transfer'])) }}
                    </p>
                @endif
            </div>

            <div class="mt-5 pt-4 print:mt-3 print:pt-2 border-t border-white/15">
                <div class="flex items-center justify-between gap-2 text-xs print:text-[8.5px] mb-2 print:mb-1">
                    <span class="text-white/90 truncate">Kepatuhan IPL {{ $official['month_label'] }}</span>
                    <span class="font-numeric font-bold text-white whitespace-nowrap shrink-0">
                        {{ $ops['paid_month_count'] }}/{{ $ops['active_residents_count'] }} Unit ({{ $ops['compliance_rate'] }}%)
                    </span>
                </div>
                <div class="h-2 print:h-1.5 w-full overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow="{{ $ops['compliance_rate'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase kepatuhan pembayaran IPL bulan laporan">
                    <div class="h-full rounded-full bg-[#6EE7B7] transition-all duration-700" style="width: {{ $ops['compliance_rate'] }}%"></div>
                </div>
            </div>
        </div>

        {{-- Right 3 Distinct Color-Coded KPI Cards (Cyan Pemasukan · Coral Pengeluaran · Violet/Rose Tunggakan) --}}
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3 lg:col-span-8 print:col-span-8 print:grid-cols-3 print:gap-2.5">
            {{-- KPI 1: Pemasukan Bulan Laporan (Sky Cyan) --}}
            <article data-reveal class="kpi-card kpi-card--income ledger-card ledger-card--interactive p-4 sm:p-5 print:p-3 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-1">
                    <span class="text-[11px] print:text-[8.5px] print:leading-tight font-bold uppercase tracking-wider text-[#0369A1]">Pemasukan {{ $official['month_label'] }}</span>
                    <span class="flex h-8 w-8 print:h-6 print:w-6 shrink-0 items-center justify-center rounded-xl print:rounded-lg bg-[#BAE6FD] text-[#0369A1]">
                        <i data-lucide="arrow-down-left" class="h-4 w-4 print:h-3 print:w-3" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mt-3 print:mt-2">
                    <p data-countup="{{ $official['income_total'] }}" class="kpi-amount font-bold text-[#0C4A6E] whitespace-nowrap">
                        {{ $billing->formatRupiah($official['income_total']) }}
                    </p>
                    <p class="mt-1 print:mt-1 text-xs print:text-[9px] print:leading-tight text-[#334155]">
                        Target: <span class="font-numeric font-semibold text-[#0F172A] whitespace-nowrap">{{ $billing->formatRupiah($ops['monthly_target']) }}</span>
                    </p>
                    <div class="mt-1 print:mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0 text-[11px] print:text-[8.5px] print:leading-tight text-[#475569]">
                        <span class="whitespace-nowrap">Tunai <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['income_cash']) }}</span></span>
                        <span aria-hidden="true">·</span>
                        <span class="whitespace-nowrap">Bank <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['income_bank']) }}</span></span>
                    </div>
                </div>
                <div class="mt-4 pt-2.5 print:mt-2.5 print:pt-1.5 border-t border-[#BAE6FD]/80 flex items-center justify-between gap-2 text-xs print:text-[9px]">
                    <span class="text-[#0369A1] whitespace-nowrap"><strong class="font-numeric text-[#0C4A6E]">{{ $official['income_count'] }}</strong> bln masuk</span>
                    <a href="{{ route('payments.index') }}" class="no-print inline-flex items-center gap-1 font-bold text-[#0369A1] hover:underline shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 2: Pengeluaran Bulan Laporan (Warm Coral Orange) --}}
            <article data-reveal class="kpi-card kpi-card--expense ledger-card ledger-card--interactive p-4 sm:p-5 print:p-3 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-1">
                    <span class="text-[11px] print:text-[8.5px] print:leading-tight font-bold uppercase tracking-wider text-[#9A3412]">Pengeluaran {{ $official['month_label'] }}</span>
                    <span class="flex h-8 w-8 print:h-6 print:w-6 shrink-0 items-center justify-center rounded-xl print:rounded-lg bg-[#FED7AA] text-[#C2410C]">
                        <i data-lucide="arrow-up-right" class="h-4 w-4 print:h-3 print:w-3" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mt-3 print:mt-2">
                    <p data-countup="{{ $official['expense_total'] }}" class="kpi-amount font-bold text-[#C2410C] whitespace-nowrap">
                        {{ $billing->formatRupiah($official['expense_total']) }}
                    </p>
                    <p class="mt-1 print:mt-1 text-xs print:text-[9px] print:leading-tight text-[#431407]/80">
                        Tercatat <strong class="font-numeric text-[#0F172A]">{{ $expenseCount }}</strong> transaksi keluar
                    </p>
                    <div class="mt-1 print:mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0 text-[11px] print:text-[8.5px] print:leading-tight text-[#7C2D12]/80">
                        <span class="whitespace-nowrap">Tunai <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['expense_cash']) }}</span></span>
                        <span aria-hidden="true">·</span>
                        <span class="whitespace-nowrap">Bank <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['expense_bank']) }}</span></span>
                    </div>
                </div>
                <div class="mt-4 pt-2.5 print:mt-2.5 print:pt-1.5 border-t border-[#FED7AA]/90 flex items-center justify-between gap-2 text-xs print:text-[9px]">
                    <span class="text-[#9A3412] truncate">
                        Selisih: <strong class="font-numeric whitespace-nowrap {{ $monthlyNetDelta >= 0 ? 'text-[#047857]' : 'text-[#DC2626]' }}">{{ $monthlyNetDelta >= 0 ? '+' : '' }}{{ $billing->formatRupiah($monthlyNetDelta) }}</strong>
                    </span>
                    <a href="{{ route('expenses.index') }}" class="no-print inline-flex items-center gap-1 font-bold text-[#C2410C] hover:underline shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 3: Total Tunggakan Aktif (Crimson Rose if Arrears, Violet if All Paid) --}}
            <article data-reveal class="kpi-card {{ $ops['arrears_units_count'] > 0 ? 'kpi-card--arrears' : 'kpi-card--settled' }} ledger-card ledger-card--interactive p-4 sm:p-5 print:p-3 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-1">
                    <span class="text-[11px] print:text-[8.5px] print:leading-tight font-bold uppercase tracking-wider {{ $ops['arrears_units_count'] > 0 ? 'text-[#991B1B]' : 'text-[#5B21B6]' }}">Total Tunggakan</span>
                    <span class="flex h-8 w-8 print:h-6 print:w-6 shrink-0 items-center justify-center rounded-xl print:rounded-lg {{ $ops['arrears_units_count'] > 0 ? 'bg-[#FECACA] text-[#DC2626]' : 'bg-[#DDD6FE] text-[#6D28D9]' }}">
                        <i data-lucide="{{ $ops['arrears_units_count'] > 0 ? 'clock-alert' : 'party-popper' }}" class="h-4 w-4 print:h-3 print:w-3" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mt-3 print:mt-2">
                    <p data-countup="{{ $ops['total_arrears_amount'] }}" class="kpi-amount font-bold whitespace-nowrap {{ $ops['arrears_units_count'] > 0 ? 'text-[#B91C1C]' : 'text-[#6D28D9]' }}">
                        {{ $billing->formatRupiah($ops['total_arrears_amount']) }}
                    </p>
                    <p class="mt-1 print:mt-1 text-xs print:text-[9px] print:leading-tight {{ $ops['arrears_units_count'] > 0 ? 'text-[#7F1D1D]/85' : 'text-[#4C1D95]/85' }}">
                        @if ($ops['arrears_units_count'] > 0)
                            Dari <strong class="font-numeric text-[#B91C1C]">{{ $ops['arrears_units_count'] }} unit</strong> belum lunas s/d bulan ini
                        @else
                            Seluruh unit aktif sudah lunas
                        @endif
                    </p>
                </div>
                <div class="mt-4 pt-2.5 print:mt-2.5 print:pt-1.5 border-t {{ $ops['arrears_units_count'] > 0 ? 'border-[#FECACA]/90' : 'border-[#DDD6FE]/90' }} flex items-center justify-between gap-2 text-xs print:text-[9px]">
                    <span class="{{ $ops['arrears_units_count'] > 0 ? 'text-[#991B1B]' : 'text-[#5B21B6]' }} truncate">Otomatis terhitung</span>
                    <a href="{{ route('arrears.index') }}" aria-label="Lihat daftar tunggakan" class="no-print inline-flex items-center gap-1 font-bold {{ $ops['arrears_units_count'] > 0 ? 'text-[#B91C1C]' : 'text-[#6D28D9]' }} hover:underline shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
        </div>
    </section>

    {{-- TIER 2: 2 Signature Primary Charts (Arus Kas 6 Bln + Perfect-Circle Side-by-Side Pie Chart Pengeluaran) --}}
    <section aria-label="Grafik arus kas dan pengeluaran per kategori" class="mt-5 print:mt-3 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 print:grid-cols-12 print:gap-2.5">
        {{-- Left: Grafik Arus Kas 6 Bulan Terakhir --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3.5 lg:col-span-7 {{ $hasExpenseCategories ? 'print:col-span-6' : 'print:col-span-8' }} flex flex-col">
            <div class="mb-2 print:mb-1.5 flex flex-wrap items-start justify-between gap-1.5">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Grafik Arus Kas 6 Bulan Terakhir</h2>
                    <p class="text-xs print:text-[9px] text-[#52606D]">Uang fisik masuk (tgl bayar) vs pengeluaran kas (<strong>{{ $monthlyTrend['period_label'] }}</strong>).</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <div class="flex items-center gap-2.5 text-[11px] print:text-[9px] font-semibold text-[#334155]">
                        <span class="inline-flex items-center gap-1">
                            <span class="h-2 w-2 rounded-full bg-[#10B981]" aria-hidden="true"></span>
                            <span>Pemasukan</span>
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="h-2 w-2 rounded-full bg-[#F97316]" aria-hidden="true"></span>
                            <span>Pengeluaran</span>
                        </span>
                    </div>
                    <a href="{{ route('reports.official', ['month' => $data['month']]) }}" class="no-print link-pill link-pill--emerald shrink-0">
                        <span>Laporan Resmi (TTD)</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="relative h-56 sm:h-68 print:h-[210px] flex-1">
                <canvas
                    data-chart="cashflow"
                    data-print-width="{{ $hasExpenseCategories ? 348 : 472 }}"
                    data-print-height="210"
                    data-payload='@json($monthlyTrend)'
                    aria-label="Grafik arus kas pemasukan dan pengeluaran 6 bulan terakhir"
                ></canvas>
            </div>
        </div>

        {{-- Right: Pengeluaran per Kategori — Perfect 1:1 Circle Pie/Donut Side-by-Side with Clear Legend --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3.5 lg:col-span-5 {{ $hasExpenseCategories ? 'print:col-span-6' : 'print:col-span-4' }} flex flex-col">
            <div class="mb-3 print:mb-2 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Pengeluaran per Kategori ({{ $official['month_label'] }})</h2>
                    <p class="text-xs print:text-[9px] text-[#52606D]">Distribusi biaya operasional per pos beserta nominal &amp; persentasenya.</p>
                </div>
                @if ($hasExpenseCategories)
                    <span class="shrink-0 rounded-full border border-[#FED7AA] bg-[#FFF7ED] px-2 py-0.5 font-numeric text-[11px] print:text-[9px] font-bold text-[#C2410C] whitespace-nowrap">
                        Total: {{ $billing->formatRupiah($official['expense_total']) }}
                    </span>
                @endif
            </div>

            @if ($hasExpenseCategories)
                <div class="flex flex-1 flex-col sm:flex-row print:flex-row items-center gap-4 print:gap-3">
                    {{-- Strict 1:1 Square Wrapper so Pie/Donut is ALWAYS a Perfect Circle (never squished/gepeng!) --}}
                    <div class="relative h-44 w-44 sm:h-40 sm:w-40 print:h-[148px] print:w-[148px] aspect-square shrink-0">
                        <canvas
                            data-chart="expense-donut"
                            data-print-width="148"
                            data-print-height="148"
                            data-payload='@json($data['expense_by_category'])'
                            aria-label="Grafik donat pengeluaran per kategori bulan {{ $official['month_label'] }}"
                        ></canvas>
                    </div>
                    <div class="w-full flex-1 min-w-0">
                        <ul class="space-y-1.5 print:space-y-1.5">
                            @foreach ($data['expense_by_category'] as $cat)
                                <li class="flex items-center justify-between gap-2 text-xs print:text-[9.5px] leading-tight">
                                    <span class="flex items-center gap-1.5 min-w-0">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-xs" style="background-color: {{ $cat['color'] }}"></span>
                                        <span class="font-semibold text-[#0F172A] break-words">{{ $cat['name'] }}</span>
                                    </span>
                                    <span class="shrink-0 inline-flex items-center gap-1 font-numeric whitespace-nowrap">
                                        <span class="font-bold text-[#0F172A]">{{ $billing->formatRupiah($cat['total']) }}</span>
                                        <span class="rounded bg-[#F1F5F9] px-1.5 py-0.5 text-[10px] print:text-[8.5px] font-bold text-[#334155]">{{ $cat['percentage'] }}%</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @else
                {{-- Screen Empty State --}}
                <div class="print:hidden flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-[#DCE9E2] bg-[#F8FBF9] py-12 px-4 text-center">
                    <i data-lucide="receipt-text" class="h-8 w-8 text-[#94A3B8]" aria-hidden="true"></i>
                    <p class="mt-2 text-sm font-bold text-[#334155]">Belum Ada Pengeluaran di {{ $official['month_label'] }}</p>
                    <p class="mt-1 text-xs text-[#64748B]">Catat pengeluaran pada bulan ini agar distribusi kategori tampil di sini.</p>
                </div>

                {{-- Print-Only Zero-Waste Compact Status + Transparency Note --}}
                <div class="hidden print:flex flex-1 flex-col justify-between gap-2">
                    <div class="rounded-lg border border-dashed border-[#DCE9E2] bg-[#F8FBF9] px-3 py-2.5 text-[9.5px] text-[#52606D]">
                        <p class="font-bold text-[#0F172A]">Pengeluaran {{ $official['month_label'] }}: Rp 0</p>
                        <p class="mt-0.5">Belum ada transaksi pengeluaran kas pada periode ini.</p>
                    </div>
                    <div class="rounded-lg border border-[#A7F3D0] bg-[#ECFDF5]/70 px-3 py-2 text-[9.5px] text-[#047857] space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span>Kepatuhan IPL:</span>
                            <strong class="font-numeric">{{ $ops['paid_month_count'] }}/{{ $ops['active_residents_count'] }} ({{ $ops['compliance_rate'] }}%)</strong>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Terkunci 12 Bln:</span>
                            <strong class="font-numeric">{{ $billing->formatRupiah($proj['total_locked_12m']) }}</strong>
                        </div>
                        @if ($alloc['runway_months'] !== null)
                            <div class="flex items-center justify-between gap-2">
                                <span>Ketahanan Kas:</span>
                                <strong class="font-numeric">{{ number_format($alloc['runway_months'], 1, ',', '.') }} Bln</strong>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- TIER 3: Per-Month Allocated Balance (Surplus / Minus per Bulan) & Priority Arrears (7 col + 5 col) --}}
    <section aria-label="Surplus atau minus per bulan berdasarkan periode IPL dan prioritas penagihan" class="mt-5 print:mt-3 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 print:grid-cols-12 print:gap-2.5">
        {{-- Left (7 col): Grafik Dana Masuk & Pengeluaran per Periode Bulan (Surplus / Minus) --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3.5 lg:col-span-7 print:col-span-7 flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-1.5 mb-2 print:mb-1">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Surplus / Minus per Bulan (Hak Periode IPL)</h2>
                    <p class="text-xs print:text-[9px] text-[#52606D]">
                        Alokasi iuran ke kas bulan masing-masing (termasuk bayar 1 th) vs pengeluaran ({{ $allocatedBalance['period_label'] }}).
                    </p>
                </div>
                @php
                    $curNet = (int) $allocatedBalance['current_net'];
                    $curNetTone = $curNet < 0
                        ? 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]'
                        : ($curNet > 0
                            ? 'border-[#BFDBFE] bg-[#EFF6FF] text-[#1D4ED8]'
                            : 'border-[#DCE9E2] bg-[#F8FBF9] text-[#475569]');
                    $curNetPrefix = $curNet < 0 ? 'Minus' : ($curNet > 0 ? 'Surplus' : 'Impas');
                @endphp
                <span class="shrink-0 inline-flex items-center gap-1 rounded-full border px-2.5 py-1 print:px-2 print:py-0.5 text-[11px] print:text-[9px] font-bold whitespace-nowrap {{ $curNetTone }}">
                    <span>{{ $curNetPrefix }} {{ $official['month_label'] }}:</span>
                    <span class="font-numeric">{{ $curNet > 0 ? '+' : ($curNet < 0 ? '-' : '') }}{{ $billing->formatRupiah(abs($curNet)) }}</span>
                </span>
            </div>

            {{-- Crisp HTML Legend (Distinct colors & shapes: Bars = Surplus/Minus, Lines = Hak Bln & Pengeluaran) --}}
            <div class="mb-2 print:mb-1 flex flex-wrap items-center justify-end gap-x-3 gap-y-0.5 text-[11px] print:text-[8.5px] font-semibold text-[#334155]">
                <span class="inline-flex items-center gap-1">
                    <span class="h-2.5 w-2.5 rounded-xs bg-[#2563EB]" aria-hidden="true"></span>
                    <span>Surplus (+)</span>
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="h-2.5 w-2.5 rounded-xs bg-[#DC2626]" aria-hidden="true"></span>
                    <span>Minus (-)</span>
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="h-0.5 w-3.5 bg-[#0D9488] rounded-full" aria-hidden="true"></span>
                    <span>Hak Bln</span>
                </span>
                <span class="inline-flex items-center gap-1">
                    <span class="h-0.5 w-3.5 border-t-2 border-dashed border-[#D97706]" aria-hidden="true"></span>
                    <span>Pengeluaran</span>
                </span>
            </div>

            <div class="relative h-60 sm:h-68 print:h-[215px] flex-1">
                <canvas
                    data-chart="monthly-allocated-balance"
                    data-print-width="412"
                    data-print-height="215"
                    data-payload='@json($allocatedBalance)'
                    aria-label="Grafik dana masuk hak bulan, pengeluaran bulanan, dan surplus atau minus per bulan"
                ></canvas>
            </div>

            {{-- Compact 6-Month Surplus / Minus Strip (Net + Masuk / Keluar breakdown for static print clarity) --}}
            <div class="mt-3 print:mt-2 grid grid-cols-3 sm:grid-cols-6 print:grid-cols-6 gap-1.5 print:gap-1.5 border-t border-[#EEF4F1] pt-3 print:pt-2">
                @foreach ($allocatedBalance['rows'] as $row)
                    @php
                        $rowNet = (int) $row['net'];
                        $isSelectedRow = $row['month'] === $data['month'];
                        $rowNetColor = $rowNet < 0 ? 'text-[#DC2626]' : ($rowNet > 0 ? 'text-[#1D4ED8]' : 'text-[#64748B]');
                        $rowBoxStyle = $isSelectedRow
                            ? ($rowNet < 0 ? 'border-[#FECACA] bg-[#FEF2F2]' : 'border-[#BFDBFE] bg-[#EFF6FF]')
                            : ($rowNet < 0 ? 'border-[#FEE2E2] bg-[#FFFBFB]' : 'border-[#E7F0EC] bg-[#F8FBF9]');
                    @endphp
                    <div class="rounded-lg print:rounded-md border px-1.5 py-1.5 print:px-1 print:py-1 text-center {{ $rowBoxStyle }}">
                        <p class="text-[10px] print:text-[8px] font-bold text-[#52606D] truncate">{{ $row['short_label'] }}</p>
                        <p class="mt-0.5 font-numeric text-[10px] print:text-[8.5px] font-extrabold whitespace-nowrap {{ $rowNetColor }}">
                            {{ $rowNet > 0 ? '+' : ($rowNet < 0 ? '-' : '') }}{{ $billing->formatCompactRupiah(abs($rowNet)) }}
                        </p>
                        <p class="mt-0.5 font-numeric text-[8.5px] print:text-[7px] text-[#64748B] truncate" title="Hak Bln {{ $billing->formatRupiah((int) $row['income']) }} vs Keluar {{ $billing->formatRupiah((int) $row['expense']) }}">
                            M {{ str_replace('Rp ', '', $billing->formatCompactRupiah((int) $row['income'])) }} · K {{ str_replace('Rp ', '', $billing->formatCompactRupiah((int) $row['expense'])) }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Right (5 col): Prioritas Penagihan --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3.5 lg:col-span-5 print:col-span-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4 print:mb-2">
                <div>
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Prioritas Penagihan</h2>
                    <p class="text-xs print:text-[9px] text-[#52606D]">Top 5 tunggakan tertinggi ({{ $ops['arrears_units_count'] }} unit belum lunas).</p>
                </div>
                <a href="{{ route('arrears.index') }}" class="no-print link-pill link-pill--orange shrink-0">
                    <span>Semua ({{ $ops['arrears_units_count'] }})</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="space-y-2.5 print:space-y-2 flex-1">
                @forelse ($ops['top_arrears'] as $item)
                    <div class="rounded-xl print:rounded-lg border border-[#E2ECE7] bg-[#F8FBF9] p-3.5 print:px-2.5 print:py-2 flex flex-col sm:flex-row print:flex-row sm:items-center print:items-center justify-between gap-2.5 sm:gap-3 print:gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 print:gap-1.5">
                                <span class="inline-flex shrink-0 rounded-md bg-[#047857] px-2 py-0.5 print:px-1.5 print:py-0.5 font-numeric text-[11px] print:text-[9px] font-bold text-white">
                                    {{ $item['resident']->unit_code }}
                                </span>
                                <span class="truncate text-sm print:text-[10.5px] font-bold text-[#0F172A]">{{ $item['resident']->name }}</span>
                            </div>
                            <div class="mt-1.5 print:mt-1 flex flex-wrap items-center gap-1">
                                @foreach ($item['compact_arrears_badges'] as $badge)
                                    <span class="rounded-md px-1.5 py-0.5 print:px-1.5 print:py-0 font-numeric text-[10px] print:text-[8.5px] font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                                        {{ $badge }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex sm:flex-col print:flex-col items-center sm:items-end print:items-end justify-between gap-1.5 pt-2 sm:pt-0 print:pt-0 border-t sm:border-t-0 print:border-t-0 border-[#E2ECE7] shrink-0">
                            <p class="font-numeric text-sm print:text-[10.5px] font-bold text-[#EA580C] whitespace-nowrap">{{ $billing->formatRupiah($item['total_arrears']) }}</p>
                            <button
                                type="button"
                                data-open-dialog="modal-payment"
                                data-resident-id="{{ $item['resident']->id }}"
                                data-start-month="{{ $item['next_payable_month'] }}"
                                data-fee="{{ $item['resident']->monthly_fee }}"
                                data-months-count="{{ min(60, $item['unpaid_count']) }}"
                                class="no-print inline-flex min-h-[34px] items-center gap-1 rounded-lg bg-[#059669] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#047857] cursor-pointer"
                            >
                                <i data-lucide="zap" class="h-3.5 w-3.5 text-[#D1FAE5]" aria-hidden="true"></i>
                                <span>Bayar</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-6 print:p-4 text-center">
                        <i data-lucide="party-popper" class="h-7 w-7 print:h-6 print:w-6 text-[#059669]" aria-hidden="true"></i>
                        <p class="mt-2 print:mt-1 text-sm print:text-xs font-bold text-[#047857]">Semua Unit Sudah Lunas!</p>
                        <p class="mt-1 text-xs print:text-[9.5px] text-[#52606D]">Tidak ada tunggakan IPL yang perlu ditagih saat ini.</p>
                    </div>
                @endforelse
            </div>

            @if ($ops['arrears_units_count'] > 5)
                <div class="hidden print:flex mt-2 items-center justify-between rounded-lg border border-[#FED7AA] bg-[#FFF7ED] px-2.5 py-1.5 text-[9px] text-[#9A3412]">
                    <span>+ {{ $ops['arrears_units_count'] - 5 }} unit lainnya belum lunas</span>
                    <strong class="font-numeric">Total: {{ $billing->formatRupiah($ops['total_arrears_amount']) }}</strong>
                </div>
            @endif

            <div class="no-print mt-4 rounded-xl border border-[#DCE9E2] bg-[#F4FAF7] px-3.5 py-2.5 text-xs text-[#475569] flex flex-wrap items-center justify-between gap-2">
                <span>Perlu atur pembayaran awal / tarif warga?</span>
                <a href="{{ route('residents.index') }}" class="link-pill link-pill--emerald shrink-0">
                    <span>Setup Warga</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- TIER 4 (LEMBAR 2/2 SAAT CETAK): Mulai dari Kelebihan Dana Siap Pakai + 4 Grafik / Ringkasan di Bawahnya --}}
    <section data-tour="report-surplus" aria-label="Analitik lanjutan kelebihan dana dan proyeksi bayar di muka" class="print-page-break mt-7 print:mt-0 pt-6 print:pt-0 border-t print:border-t-0 border-[#DCE9E2] space-y-4 sm:space-y-5 print:space-y-2.5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between print:flex-row print:items-end print:justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 print:px-2 print:py-0 text-[11px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#047857]">
                    <i data-lucide="sparkles" class="h-3 w-3 print:h-2.5 print:w-2.5" aria-hidden="true"></i>
                    <span>Analitik Lanjutan &amp; Presentasi Warga · {{ $official['setting']->cluster_name }}</span>
                </div>
                <h2 class="mt-1.5 print:mt-0.5 text-base sm:text-lg print:text-sm font-bold text-[#0F172A]">Kelebihan Dana, Bayar di Muka &amp; Pola Pembayaran ({{ $official['month_label'] }})</h2>
            </div>

            <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
                @if ($alloc['runway_months'] !== null)
                    <div class="inline-flex items-center gap-2 rounded-full border border-[#BAE6FD] bg-[#F0F9FF] px-3.5 py-1.5 print:px-2.5 print:py-0.5 text-xs print:text-[9.5px] text-[#0369A1]">
                        <span class="font-semibold">Ketahanan Kas:</span>
                        <strong class="font-numeric text-sm print:text-[10px]">{{ number_format($alloc['runway_months'], 1, ',', '.') }} Bulan</strong>
                    </div>
                @endif
                <span class="hidden print:inline font-numeric text-[8.5px] text-[#64748B]">Hal. 2/2</span>
            </div>
        </div>

        {{-- 3-Pill Executive Breakdown: Kelebihan Dana (Lime) · Dana Titipan (Indigo) · Cadangan Wajib (Bronze Gold) --}}
        <div data-reveal class="ledger-card overflow-clip p-4 sm:p-5 print:p-3">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 print:grid-cols-3 print:gap-2">
                <div class="rounded-xl print:rounded-lg border {{ $alloc['has_surplus'] ? 'border-[#BEF264] bg-[#F7FEE7]/90' : 'border-[#E2ECE7] bg-[#F8FBF9]' }} p-3.5 print:p-2.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] print:text-[8.5px] font-bold uppercase tracking-wider {{ $alloc['has_surplus'] ? 'text-[#4D7C0F]' : 'text-[#52606D]' }}">Kelebihan Dana Siap Pakai</span>
                        @if ($alloc['has_surplus'])
                            <span class="rounded-full bg-[#65A30D] px-2 py-0.5 print:px-1.5 print:py-0 text-[10px] print:text-[7.5px] font-bold text-white whitespace-nowrap">Dana Perbaikan Tersedia</span>
                        @endif
                    </div>
                    <p class="mt-1.5 print:mt-1 font-numeric text-xl print:text-sm font-extrabold {{ $alloc['has_surplus'] ? 'text-[#4D7C0F]' : 'text-[#334155]' }}">
                        {{ $billing->formatRupiah($alloc['surplus_available']) }}
                    </p>
                    <p class="mt-1 print:mt-0.5 text-[11px] print:text-[8.5px] text-[#52606D]">
                        {{ $alloc['has_surplus'] ? 'Aman untuk perbaikan fasilitas tanpa ganggu kas rutin.' : 'Belum ada surplus bebas di atas titipan & cadangan wajib.' }}
                    </p>
                </div>

                <div class="rounded-xl print:rounded-lg border border-[#C7D2FE] bg-[#EEF2FF]/85 p-3.5 print:p-2.5">
                    <span class="text-[11px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#4338CA]">Dana Titipan Bayar di Muka</span>
                    <p class="mt-1.5 print:mt-1 font-numeric text-xl print:text-sm font-extrabold text-[#4338CA]">
                        {{ $billing->formatRupiah($alloc['prepaid_liability']) }}
                    </p>
                    <p class="mt-1 print:mt-0.5 text-[11px] print:text-[8.5px] text-[#4338CA]/85">
                        Dari <strong class="font-numeric">{{ $alloc['prepaid_units_count'] }} unit</strong> lunas bulan mendatang.
                    </p>
                </div>

                <div class="rounded-xl print:rounded-lg border border-[#FDE047] bg-[#FEFCE8]/90 p-3.5 print:p-2.5">
                    <span class="text-[11px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#854D0E]">Cadangan Wajib Operasional</span>
                    <p class="mt-1.5 print:mt-1 font-numeric text-xl print:text-sm font-extrabold text-[#854D0E]">
                        {{ $billing->formatRupiah($alloc['operational_buffer']) }}
                    </p>
                    <p class="mt-1 print:mt-0.5 text-[11px] print:text-[8.5px] text-[#854D0E]/85">
                        {{ $alloc['buffer_mode'] === 'manual' ? 'Nominal manual dari Pengaturan.' : 'Otomatis 1× rata-rata biaya rutin bulanan.' }}
                    </p>
                </div>
            </div>

            @if ($monthBreak['prepaid_ipl'] > 0 || $monthBreak['extra_fund'] > 0 || $monthBreak['discount_given'] > 0 || $alloc['cumulative_extra_fund'] > 0)
                <div class="mt-3.5 print:mt-2 flex flex-wrap items-center gap-2 print:gap-1.5 border-t border-[#E2ECE7] pt-3 print:pt-1.5 text-xs print:text-[9px]">
                    <span class="font-semibold text-[#475569]">Transparansi {{ $official['month_label'] }}:</span>
                    @if ($monthBreak['prepaid_ipl'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] px-2.5 py-1 print:px-2 print:py-0.5 font-medium text-[#0369A1]">
                            Bayar di Muka: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['prepaid_ipl']) }}</strong>
                        </span>
                    @endif
                    @if ($monthBreak['extra_fund'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 print:px-2 print:py-0.5 font-medium text-[#047857]">
                            Dana Pengembangan: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['extra_fund']) }}</strong>
                        </span>
                    @endif
                    @if ($monthBreak['discount_given'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-2.5 py-1 print:px-2 print:py-0.5 font-medium text-[#B45309]">
                            Diskon Promo: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['discount_given']) }}</strong>
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Row 4A: Grafik #1 Alokasi Saldo (5 col) & Grafik #2 Proyeksi 12 Bulan (7 col) --}}
        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 print:grid-cols-12 print:gap-2.5">
            <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3 lg:col-span-5 print:col-span-5 flex flex-col">
                <div class="mb-3 print:mb-1.5">
                    <h3 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Alokasi Saldo &amp; Kelebihan Dana</h3>
                    <p class="text-xs print:text-[9px] text-[#52606D]">Pembagian Saldo Akhir {{ $official['month_label'] }} ({{ $billing->formatRupiah($alloc['closing_total']) }}).</p>
                </div>
                <div class="relative h-52 sm:h-56 print:h-[175px] flex-1">
                    <canvas
                        data-chart="fund-allocation"
                        data-print-width="288"
                        data-print-height="175"
                        data-payload='@json($alloc)'
                        aria-label="Grafik alokasi saldo akhir antara kelebihan dana, dana titipan bayar di muka, dan cadangan operasional"
                    ></canvas>
                </div>
            </div>

            <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3 lg:col-span-7 print:col-span-7 flex flex-col">
                <div class="mb-2 print:mb-1 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between print:flex-row print:items-start print:justify-between">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Proyeksi Pemasukan Terkunci (12 Bulan ke Depan)</h3>
                        <p class="text-xs print:text-[9px] text-[#52606D]">Periode <strong>{{ $proj['period_label'] }}</strong> — lunas di muka vs potensi tersisa.</p>
                    </div>
                    <span class="shrink-0 self-start rounded-xl border border-[#DDD6FE] bg-[#F5F3FF] px-3 py-1.5 print:px-2 print:py-0.5 text-xs print:text-[9px] font-bold text-[#6D28D9] whitespace-nowrap">
                        Terkunci: <span class="font-numeric">{{ $billing->formatRupiah($proj['total_locked_12m']) }}</span> ({{ $proj['locked_coverage_pct'] }}%)
                    </span>
                </div>
                {{-- Crisp HTML Legend for Forward Projection (Violet · Slate · Rose Magenta) --}}
                <div class="mb-2 print:mb-1 flex flex-wrap items-center justify-end gap-x-3 gap-y-0.5 text-[11px] print:text-[8.5px] font-semibold text-[#334155]">
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-[#7C3AED]" aria-hidden="true"></span>
                        <span>Lunas di Muka</span>
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-[#CBD5E1]" aria-hidden="true"></span>
                        <span>Potensi Tersisa</span>
                    </span>
                    @if ((int) ($proj['avg_monthly_routine'] ?? 0) > 0)
                        <span class="inline-flex items-center gap-1">
                            <span class="h-0.5 w-3 border-t-2 border-dashed border-[#E11D48]" aria-hidden="true"></span>
                            <span>Est. Rutin/Bln</span>
                        </span>
                    @endif
                </div>
                <div class="relative h-52 sm:h-64 print:h-[175px] flex-1">
                    <canvas
                        data-chart="forward-projection"
                        data-print-width="412"
                        data-print-height="175"
                        data-payload='@json($proj)'
                        aria-label="Grafik proyeksi pemasukan IPL terkunci untuk 12 bulan ke depan"
                    ></canvas>
                </div>
            </div>
        </div>

        {{-- Row 4B: Grafik #3 Tren Pembayaran Harian (Full-Width 12 col) --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-3 flex flex-col">
            <div class="mb-3 print:mb-1.5 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between print:flex-row print:items-center print:justify-between">
                <div>
                    <h3 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Tren Pembayaran Harian ({{ $official['month_label'] }})</h3>
                    <p class="text-xs print:text-[9px] text-[#52606D]">Pola tanggal bayar warga (awal, tengah, atau akhir bulan) untuk memantau kedisiplinan iuran.</p>
                </div>
                @if ($daily['average_day'] !== null)
                    <span class="shrink-0 self-start rounded-full border border-[#A5F3FC] bg-[#ECFEFF] px-3 py-1 print:px-2 print:py-0.5 text-xs print:text-[9px] font-bold text-[#0E7490] whitespace-nowrap">
                        Rata-rata: <span class="font-numeric">Tgl {{ $daily['average_day'] }}</span>
                    </span>
                @endif
            </div>

            <div class="mb-4 print:mb-2 grid grid-cols-1 sm:grid-cols-3 print:grid-cols-3 gap-2.5 print:gap-2 text-xs print:text-[9px]">
                <div class="rounded-xl print:rounded-lg border border-[#A5F3FC] bg-[#ECFEFF]/70 px-3.5 py-2.5 print:px-2.5 print:py-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="inline-flex items-center gap-1.5 font-bold text-[#0E7490]">
                            <span class="h-2 w-2 rounded-full bg-[#0891B2]" aria-hidden="true"></span>
                            <span>Awal (Tgl 1–10)</span>
                        </span>
                        <span class="font-numeric font-extrabold text-[#0E7490]">{{ $daily['early_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] print:text-[8.5px] text-[#52606D]">{{ $billing->formatRupiah($daily['early_amount']) }} · {{ $daily['early_count'] }} bln</p>
                </div>
                <div class="rounded-xl print:rounded-lg border border-[#F5D0FE] bg-[#FDF4FF]/70 px-3.5 py-2.5 print:px-2.5 print:py-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="inline-flex items-center gap-1.5 font-bold text-[#A21CAF]">
                            <span class="h-2 w-2 rounded-full bg-[#C026D3]" aria-hidden="true"></span>
                            <span>Tengah (Tgl 11–20)</span>
                        </span>
                        <span class="font-numeric font-extrabold text-[#A21CAF]">{{ $daily['mid_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] print:text-[8.5px] text-[#52606D]">{{ $billing->formatRupiah($daily['mid_amount']) }} · {{ $daily['mid_count'] }} bln</p>
                </div>
                <div class="rounded-xl print:rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2.5 print:px-2.5 print:py-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="inline-flex items-center gap-1.5 font-bold text-[#334155]">
                            <span class="h-2 w-2 rounded-full bg-[#64748B]" aria-hidden="true"></span>
                            <span>Akhir (Tgl 21–{{ count($daily['labels']) }})</span>
                        </span>
                        <span class="font-numeric font-extrabold text-[#334155]">{{ $daily['late_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] print:text-[8.5px] text-[#52606D]">{{ $billing->formatRupiah($daily['late_amount']) }} · {{ $daily['late_count'] }} bln</p>
                </div>
            </div>

            <div class="relative h-56 sm:h-64 print:h-[155px] flex-1">
                <canvas
                    data-chart="daily-payment-trend"
                    data-print-width="704"
                    data-print-height="155"
                    data-payload='@json($daily)'
                    aria-label="Grafik tren pembayaran harian bulan {{ $official['month_label'] }}"
                ></canvas>
            </div>
        </div>

        {{-- Row 4C (Print-Only): Panel #4 Ringkasan Angka 6 Bulan Full-Width (Nominal Rupiah Penuh) --}}
        <div class="hidden print:block ledger-card p-3">
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold text-[#0F172A]">Ringkasan Angka 6 Bulan Terakhir ({{ $monthlyTrend['period_label'] }})</h3>
                    <p class="text-[8.5px] text-[#52606D]">Rekonsiliasi uang masuk fisik (tanggal bayar) vs alokasi hak periode IPL, pengeluaran kas, &amp; saldo akhir.</p>
                </div>
                <span class="font-numeric text-[8.5px] font-semibold text-[#047857]">Dalam Rupiah penuh</span>
            </div>
            <table class="w-full border-collapse text-[9px]">
                <thead>
                    <tr class="border-y border-[#DCE9E2] bg-[#F4FAF7] text-[#475569]">
                        <th class="py-1 px-2 text-left font-bold">Periode</th>
                        <th class="py-1 px-2 text-right font-bold">Masuk Fisik (Tgl Bayar)</th>
                        <th class="py-1 px-2 text-right font-bold">Hak IPL Periode</th>
                        <th class="py-1 px-2 text-right font-bold">Pengeluaran Kas</th>
                        <th class="py-1 px-2 text-right font-bold">Surplus / Minus Periode</th>
                        <th class="py-1 px-2 text-right font-bold">Saldo Akhir Kas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF4F1]">
                    @foreach ($monthlyTrend['rows'] as $idx => $cashRow)
                        @php
                            $allocRow = $allocatedBalance['rows'][$idx] ?? ['income' => 0, 'expense' => 0, 'net' => 0];
                            $netVal = (int) $allocRow['net'];
                            $isCurMonth = $cashRow['month'] === $data['month'];
                        @endphp
                        <tr class="{{ $isCurMonth ? 'bg-[#ECFDF5]/80 font-bold' : '' }}">
                            <td class="py-1 px-2 text-[#0F172A] {{ $isCurMonth ? 'font-bold' : 'font-medium' }}">{{ $cashRow['label'] }}</td>
                            <td class="py-1 px-2 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah((int) $cashRow['income']) }}</td>
                            <td class="py-1 px-2 text-right font-numeric text-[#0F172A]">{{ $billing->formatRupiah((int) $allocRow['income']) }}</td>
                            <td class="py-1 px-2 text-right font-numeric text-[#C2410C]">{{ $billing->formatRupiah((int) $cashRow['expense']) }}</td>
                            <td class="py-1 px-2 text-right font-numeric font-bold {{ $netVal < 0 ? 'text-[#DC2626]' : ($netVal > 0 ? 'text-[#0369A1]' : 'text-[#64748B]') }}">
                                {{ $netVal > 0 ? '+' : ($netVal < 0 ? '-' : '') }}{{ $billing->formatRupiah(abs($netVal)) }}
                            </td>
                            <td class="py-1 px-2 text-right font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah((int) $cashRow['balance']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($official['internal_transfers']->isNotEmpty())
            <div data-reveal class="no-print ledger-card p-4 sm:p-5">
                <div class="mb-3 print:mb-1.5 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm print:text-[11px] font-bold text-[#0F172A]">Mutasi Internal {{ $official['month_label'] }} (Bank ↔ Kas Tunai)</h3>
                        <p class="text-xs print:text-[9px] text-[#52606D]">Daftar pemindahan saldo kas &amp; bank pada bulan laporan.</p>
                    </div>
                    <button
                        type="button"
                        data-open-dialog="modal-internal-transfer"
                        class="no-print link-pill link-pill--emerald cursor-pointer"
                    >
                        <span>Catat Mutasi</span>
                        <i data-lucide="plus" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="divide-y divide-[#EEF4F1]">
                    @foreach ($official['internal_transfers'] as $trf)
                        <div data-deletable-item class="flex items-center justify-between gap-3 py-2.5 print:py-1 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs sm:text-sm print:text-[9.5px] font-semibold text-[#0F172A]">{{ $trf->directionLabel() }}</p>
                                <p class="truncate text-[11px] print:text-[8.5px] text-[#52606D]">{{ $trf->notes ?: 'Pemindahan saldo antar Kas Tunai & Bank' }} · {{ $trf->transferred_at->format('d/m/Y') }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <div class="text-right">
                                    <p class="font-numeric text-xs sm:text-sm print:text-[9.5px] font-bold text-[#0369A1] whitespace-nowrap">⇄ {{ $billing->formatRupiah($trf->amount) }}</p>
                                    <p class="font-numeric text-[10px] print:text-[8px] text-[#64748B]">{{ $trf->reference_number }}</p>
                                </div>
                                <button
                                    type="button"
                                    data-open-dialog="modal-confirm-delete"
                                    data-delete-action="{{ route('internal-transfers.destroy', $trf) }}"
                                    data-delete-label="mutasi internal {{ $trf->directionLabel() }} ({{ $trf->reference_number }})"
                                    aria-label="Hapus mutasi internal {{ $trf->reference_number }}"
                                    class="no-print inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[#FECACA] bg-white text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
