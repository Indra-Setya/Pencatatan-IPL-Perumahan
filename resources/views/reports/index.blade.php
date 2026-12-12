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

    {{-- Header & Dashboard Toolbar --}}
    <div class="mb-5 sm:mb-6 print:mb-4 flex flex-col gap-3.5 xl:flex-row xl:items-end xl:justify-between print:flex-row print:items-end print:justify-between">
        <div class="min-w-0">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">
                Buku Kas &amp; Monitoring IPL
            </p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Laporan Keuangan {{ $official['month_label'] }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm print:text-[11px] text-[#52606D]">
                {{ $official['setting']->cluster_name }} · Pantau arus kas masuk, pengeluaran operasional, serta status tunggakan unit secara real-time.
            </p>
        </div>

        {{-- Clean Period Badge Shown Only on Print --}}
        <div class="hidden print:inline-flex shrink-0 items-center gap-1.5 rounded-full border border-[#DCE9E2] bg-white px-3 py-1 text-xs font-semibold text-[#0F172A]">
            <span class="h-2 w-2 rounded-full bg-[#059669]" aria-hidden="true"></span>
            <span>Periode: {{ $official['month_label'] }}</span>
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

    {{-- TIER 1: Signature Editorial Bento — Deep-Emerald Saldo Hero (5 col) + 3 Crisp KPI Cards (7 col) --}}
    <section aria-label="Ringkasan saldo kas dan metrik utama" class="grid grid-cols-1 gap-4 lg:grid-cols-12 print:grid-cols-12 print:gap-3">
        {{-- Left Hero: Saldo Akhir + Kas/Bank Split + Kepatuhan IPL --}}
        <div data-reveal data-tour="report-hero" class="treasury-hero p-5 sm:p-6 print:p-4 text-white lg:col-span-5 xl:col-span-4 print:col-span-5 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        Saldo Kas Akhir
                    </span>
                    <span class="text-[11px] font-medium text-white/80">
                        Sisa Saldo Awal: <strong class="font-numeric text-white">{{ $billing->formatRupiah($official['opening_total']) }}</strong>
                    </span>
                </div>

                <p data-countup="{{ $official['closing_total'] }}" class="hero-amount mt-4 font-bold text-white">
                    {{ $billing->formatRupiah($official['closing_total']) }}
                </p>

                <p class="mt-2.5 text-xs text-white/85">
                    Kas Tunai <strong class="font-numeric text-white">{{ $billing->formatRupiah($official['closing_cash']) }}</strong>
                    <span class="mx-1.5 opacity-50">·</span>
                    Bank <strong class="font-numeric text-white">{{ $billing->formatRupiah($official['closing_bank']) }}</strong>
                </p>

                @if ($official['net_cash_transfer'] !== 0)
                    <p class="mt-1 text-[11px] text-[#A7F3D0]">
                        Mutasi internal: {{ $official['net_cash_transfer'] > 0 ? 'Bank → Kas' : 'Kas → Bank' }} {{ $billing->formatRupiah(abs($official['net_cash_transfer'])) }}
                    </p>
                @endif
            </div>

            <div class="mt-5 pt-4 border-t border-white/15">
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="text-white/90">Kepatuhan IPL {{ $official['month_label'] }}</span>
                    <span class="font-numeric font-bold text-white">
                        {{ $ops['paid_month_count'] }}/{{ $ops['active_residents_count'] }} Unit ({{ $ops['compliance_rate'] }}%)
                    </span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow="{{ $ops['compliance_rate'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase kepatuhan pembayaran IPL bulan laporan">
                    <div class="h-full rounded-full bg-[#6EE7B7] transition-all duration-700" style="width: {{ $ops['compliance_rate'] }}%"></div>
                </div>
            </div>
        </div>

        {{-- Right 3 Crisp White KPI Cards --}}
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3 lg:col-span-7 xl:col-span-8 print:col-span-7 print:grid-cols-3 print:gap-2.5">
            {{-- KPI 1: Pemasukan Bulan Laporan --}}
            <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 print:p-3.5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Pemasukan {{ $official['month_label'] }}</span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#059669]">
                        <i data-lucide="arrow-down-left" class="h-4 w-4" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <p data-countup="{{ $official['income_total'] }}" class="kpi-amount font-bold text-[#0F172A]">
                        +{{ $billing->formatRupiah($official['income_total']) }}
                    </p>
                    <p class="mt-1 text-xs text-[#52606D]">
                        Target bulanan: <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($ops['monthly_target']) }}</span>
                    </p>
                    <p class="mt-1 text-[11px] text-[#64748B]">
                        Tunai <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['income_cash']) }}</span> · Bank <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['income_bank']) }}</span>
                    </p>
                </div>
                <div class="mt-4 pt-2.5 border-t border-[#EEF4F1] flex items-center justify-between gap-2 text-xs">
                    <span class="text-[#64748B]"><strong class="font-numeric text-[#0F172A]">{{ $official['income_count'] }}</strong> bln masuk</span>
                    <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1 font-bold text-[#047857] hover:underline shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 2: Pengeluaran Bulan Laporan --}}
            <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 print:p-3.5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Pengeluaran {{ $official['month_label'] }}</span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#FFF7ED] text-[#EA580C]">
                        <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <p data-countup="{{ $official['expense_total'] }}" class="kpi-amount font-bold text-[#C2410C]">
                        -{{ $billing->formatRupiah($official['expense_total']) }}
                    </p>
                    <p class="mt-1 text-xs text-[#52606D]">
                        Tercatat <strong class="font-numeric text-[#0F172A]">{{ $expenseCount }}</strong> transaksi keluar
                    </p>
                    <p class="mt-1 text-[11px] text-[#64748B]">
                        Tunai <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['expense_cash']) }}</span> · Bank <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['expense_bank']) }}</span>
                    </p>
                </div>
                <div class="mt-4 pt-2.5 border-t border-[#EEF4F1] flex items-center justify-between gap-2 text-xs">
                    <span class="text-[#64748B]">
                        Selisih: <strong class="font-numeric {{ $monthlyNetDelta >= 0 ? 'text-[#047857]' : 'text-[#EA580C]' }}">{{ $monthlyNetDelta >= 0 ? '+' : '' }}{{ $billing->formatRupiah($monthlyNetDelta) }}</strong>
                    </span>
                    <a href="{{ route('expenses.index') }}" class="inline-flex items-center gap-1 font-bold text-[#C2410C] hover:underline shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 3: Total Tunggakan Aktif (Crisp White Card matching reference) --}}
            <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 print:p-3.5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Total Tunggakan</span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $ops['arrears_units_count'] > 0 ? 'bg-[#FEF3C7] text-[#D97706]' : 'bg-[#ECFDF5] text-[#059669]' }}">
                        <i data-lucide="{{ $ops['arrears_units_count'] > 0 ? 'clock-alert' : 'party-popper' }}" class="h-4 w-4" aria-hidden="true"></i>
                    </span>
                </div>
                <div class="mt-3">
                    <p data-countup="{{ $ops['total_arrears_amount'] }}" class="kpi-amount font-bold {{ $ops['arrears_units_count'] > 0 ? 'text-[#C2410C]' : 'text-[#047857]' }}">
                        {{ $billing->formatRupiah($ops['total_arrears_amount']) }}
                    </p>
                    <p class="mt-1 text-xs text-[#52606D]">
                        @if ($ops['arrears_units_count'] > 0)
                            Dari <strong class="font-numeric text-[#C2410C]">{{ $ops['arrears_units_count'] }} unit</strong> belum lunas s/d bulan ini
                        @else
                            Seluruh unit aktif sudah lunas
                        @endif
                    </p>
                </div>
                <div class="mt-4 pt-2.5 border-t border-[#EEF4F1] flex items-center justify-between gap-2 text-xs">
                    <span class="text-[#64748B]">Otomatis terhitung</span>
                    <a href="{{ route('arrears.index') }}" class="inline-flex items-center gap-1 font-bold {{ $ops['arrears_units_count'] > 0 ? 'text-[#C2410C]' : 'text-[#047857]' }} hover:underline shrink-0">
                        <span>Lihat Tunggakan</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
        </div>
    </section>

    {{-- TIER 2: 2 Signature Primary Charts (Arus Kas 6 Bulan + Pengeluaran per Kategori) --}}
    <section aria-label="Grafik arus kas dan pengeluaran per kategori" class="mt-5 print:mt-3.5 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 print:grid-cols-12 print:gap-3">
        {{-- Left (7 col): Grafik Arus Kas 6 Bulan Terakhir --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-4 lg:col-span-7 print:col-span-7 flex flex-col">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Grafik Arus Kas 6 Bulan Terakhir</h2>
                    <p class="text-xs print:text-[10px] text-[#52606D]">Perbandingan Pemasukan IPL vs Pengeluaran Kas periode <strong>{{ $monthlyTrend['period_label'] }}</strong>.</p>
                </div>
                <a href="{{ route('reports.official', ['month' => $data['month']]) }}" class="no-print link-pill link-pill--emerald shrink-0">
                    <span>Laporan Resmi (TTD)</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="relative h-56 sm:h-72 print:h-52 flex-1">
                <canvas
                    data-chart="cashflow"
                    data-payload='@json($monthlyTrend)'
                    aria-label="Grafik arus kas pemasukan dan pengeluaran 6 bulan terakhir"
                ></canvas>
            </div>
        </div>

        {{-- Right (5 col): Pengeluaran per Kategori (Bulan Laporan) --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-4 lg:col-span-5 print:col-span-5 flex flex-col">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Pengeluaran per Kategori ({{ $official['month_label'] }})</h2>
                <p class="text-xs print:text-[10px] text-[#52606D]">Distribusi biaya operasional beserta nominal dan persentasenya.</p>
            </div>

            @if (count($data['expense_by_category']) > 0)
                <div class="relative h-52 print:h-36 my-1">
                    <canvas
                        data-chart="expense-donut"
                        data-payload='@json($data['expense_by_category'])'
                        aria-label="Grafik donat pengeluaran per kategori bulan {{ $official['month_label'] }}"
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
                    <p class="mt-1 text-xs text-[#64748B]">Catat pengeluaran pada bulan ini agar distribusi kategori tampil di sini.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- TIER 3: Operational Ledger & Priority Arrears (7 col + 5 col) --}}
    <section aria-label="Mutasi kas terbaru dan prioritas penagihan" class="mt-5 print:mt-3.5 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 print:grid-cols-12 print:gap-3">
        {{-- Left (7 col): Mutasi Kas Terbaru --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-4 lg:col-span-7 print:col-span-7 flex flex-col">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 print:mb-2.5">
                <div>
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Mutasi Kas {{ $official['month_label'] }}</h2>
                    <p class="text-xs print:text-[10px] text-[#52606D]">Catatan pemasukan IPL (per transfer), pengeluaran, &amp; mutasi internal terbaru.</p>
                </div>
                <div class="no-print flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('payments.index') }}" class="link-pill link-pill--emerald">
                        <span>Pemasukan</span>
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
                    <div class="flex items-center justify-between gap-2 sm:gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                            <div class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-xl {{ $act['type'] === 'income' ? 'bg-[#D1FAE5] text-[#059669]' : ($act['type'] === 'transfer' ? 'bg-[#E0F2FE] text-[#0284C7]' : 'bg-[#FFEDD5] text-[#EA580C]') }}">
                                <i data-lucide="{{ $act['type'] === 'income' ? 'arrow-down-left' : ($act['type'] === 'transfer' ? 'arrow-left-right' : 'arrow-up-right') }}" class="h-4 w-4" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-xs sm:text-sm font-semibold text-[#0F172A]">{{ $act['title'] }}</p>
                                <p class="truncate text-[11px] sm:text-xs text-[#52606D]">{{ $act['subtitle'] }} · {{ $act['date']->format('d/m/Y') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                            <div class="text-right">
                                <p class="font-numeric text-xs sm:text-sm font-bold whitespace-nowrap {{ $act['type'] === 'income' ? 'text-[#047857]' : ($act['type'] === 'transfer' ? 'text-[#0369A1]' : 'text-[#EA580C]') }}">
                                    {{ $act['type'] === 'income' ? '+' : ($act['type'] === 'transfer' ? '⇄ ' : '-') }}{{ $billing->formatRupiah($act['amount']) }}
                                </p>
                                <p class="font-numeric text-[10px] sm:text-[11px] text-[#64748B]">{{ $act['reference'] }}</p>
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

        {{-- Right (5 col): Prioritas Penagihan --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 print:p-4 lg:col-span-5 print:col-span-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4 print:mb-2.5">
                <div>
                    <h2 class="text-sm sm:text-base print:text-xs font-bold text-[#0F172A]">Prioritas Penagihan</h2>
                    <p class="text-xs print:text-[10px] text-[#52606D]">Unit dengan nominal tunggakan tertinggi saat ini.</p>
                </div>
                <a href="{{ route('arrears.index') }}" class="no-print link-pill link-pill--orange shrink-0">
                    <span>Semua ({{ $ops['arrears_units_count'] }})</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="space-y-2.5 print:space-y-1.5 flex-1">
                @forelse ($ops['top_arrears'] as $item)
                    <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3.5 print:p-2.5 flex flex-col sm:flex-row print:flex-row sm:items-center print:items-center justify-between gap-2.5 sm:gap-3 print:gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex shrink-0 rounded-md bg-[#047857] px-2 py-0.5 font-numeric text-[11px] font-bold text-white">
                                    {{ $item['resident']->unit_code }}
                                </span>
                                <span class="truncate text-sm print:text-xs font-bold text-[#0F172A]">{{ $item['resident']->name }}</span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                @foreach ($item['compact_arrears_badges'] as $badge)
                                    <span class="rounded-md px-1.5 py-0.5 font-numeric text-[10px] font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                                        {{ $badge }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex sm:flex-col print:flex-col items-center sm:items-end print:items-end justify-between gap-1.5 pt-2 sm:pt-0 print:pt-0 border-t sm:border-t-0 print:border-t-0 border-[#E2ECE7] shrink-0">
                            <p class="font-numeric text-sm print:text-xs font-bold text-[#EA580C]">{{ $billing->formatRupiah($item['total_arrears']) }}</p>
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
                    <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-6 text-center">
                        <i data-lucide="party-popper" class="h-7 w-7 text-[#059669]" aria-hidden="true"></i>
                        <p class="mt-2 text-sm font-bold text-[#047857]">Semua Unit Sudah Lunas!</p>
                        <p class="mt-1 text-xs text-[#52606D]">Tidak ada tunggakan IPL yang perlu ditagih saat ini.</p>
                    </div>
                @endforelse
            </div>

            <div class="no-print mt-4 rounded-xl border border-[#DCE9E2] bg-[#F4FAF7] px-3.5 py-2.5 text-xs text-[#475569] flex flex-wrap items-center justify-between gap-2">
                <span>Perlu atur pembayaran awal / tarif warga?</span>
                <a href="{{ route('residents.index') }}" class="link-pill link-pill--emerald shrink-0">
                    <span>Setup Warga</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- TIER 4: Analitik Lanjutan & Presentasi Warga (Tampil di layar; disembunyikan saat Cetak agar cetakan ringkas seperti referensi) --}}
    <section data-tour="report-surplus" aria-label="Analitik lanjutan kelebihan dana dan proyeksi bayar di muka" class="no-print mt-7 pt-6 border-t border-[#DCE9E2] space-y-4 sm:space-y-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#047857]">
                    <i data-lucide="sparkles" class="h-3 w-3" aria-hidden="true"></i>
                    <span>Analitik Lanjutan &amp; Presentasi Warga</span>
                </div>
                <h2 class="mt-1.5 text-base sm:text-lg font-bold text-[#0F172A]">Kelebihan Dana, Bayar di Muka &amp; Pola Pembayaran</h2>
            </div>

            @if ($alloc['runway_months'] !== null)
                <div class="shrink-0 self-start sm:self-auto inline-flex items-center gap-2 rounded-full border border-[#BAE6FD] bg-[#F0F9FF] px-3.5 py-1.5 text-xs text-[#0369A1]">
                    <span class="font-semibold">Ketahanan Kas:</span>
                    <strong class="font-numeric text-sm">{{ number_format($alloc['runway_months'], 1, ',', '.') }} Bulan</strong>
                </div>
            @endif
        </div>

        {{-- 3-Pill Executive Breakdown: Kelebihan Dana · Dana Titipan · Cadangan Wajib --}}
        <div data-reveal class="ledger-card overflow-clip p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border {{ $alloc['has_surplus'] ? 'border-[#A7F3D0] bg-[#ECFDF5]/80' : 'border-[#E2ECE7] bg-[#F8FBF9]' }} p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider {{ $alloc['has_surplus'] ? 'text-[#047857]' : 'text-[#52606D]' }}">Kelebihan Dana Siap Pakai</span>
                        @if ($alloc['has_surplus'])
                            <span class="rounded-full bg-[#059669] px-2 py-0.5 text-[10px] font-bold text-white">Dana Perbaikan Tersedia</span>
                        @endif
                    </div>
                    <p class="mt-1.5 font-numeric text-xl font-extrabold {{ $alloc['has_surplus'] ? 'text-[#047857]' : 'text-[#334155]' }}">
                        {{ $billing->formatRupiah($alloc['surplus_available']) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#52606D]">
                        {{ $alloc['has_surplus'] ? 'Aman untuk perbaikan fasilitas tanpa ganggu kas rutin.' : 'Belum ada surplus bebas di atas titipan & cadangan wajib.' }}
                    </p>
                </div>

                <div class="rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]/80 p-3.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#0369A1]">Dana Titipan Bayar di Muka</span>
                    <p class="mt-1.5 font-numeric text-xl font-extrabold text-[#0369A1]">
                        {{ $billing->formatRupiah($alloc['prepaid_liability']) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#0369A1]/85">
                        Dari <strong class="font-numeric">{{ $alloc['prepaid_units_count'] }} unit</strong> lunas bulan mendatang.
                    </p>
                </div>

                <div class="rounded-xl border border-[#FDE68A] bg-[#FFFBEB]/80 p-3.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#B45309]">Cadangan Wajib Operasional</span>
                    <p class="mt-1.5 font-numeric text-xl font-extrabold text-[#B45309]">
                        {{ $billing->formatRupiah($alloc['operational_buffer']) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#92400E]/85">
                        {{ $alloc['buffer_mode'] === 'manual' ? 'Nominal manual dari Pengaturan.' : 'Otomatis 1× rata-rata biaya rutin bulanan.' }}
                    </p>
                </div>
            </div>

            @if ($monthBreak['prepaid_ipl'] > 0 || $monthBreak['extra_fund'] > 0 || $monthBreak['discount_given'] > 0 || $alloc['cumulative_extra_fund'] > 0)
                <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-[#E2ECE7] pt-3 text-xs">
                    <span class="font-semibold text-[#475569]">Transparansi {{ $official['month_label'] }}:</span>
                    @if ($monthBreak['prepaid_ipl'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] px-2.5 py-1 font-medium text-[#0369A1]">
                            Bayar di Muka: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['prepaid_ipl']) }}</strong>
                        </span>
                    @endif
                    @if ($monthBreak['extra_fund'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 py-1 font-medium text-[#047857]">
                            Dana Pengembangan: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['extra_fund']) }}</strong>
                        </span>
                    @endif
                    @if ($monthBreak['discount_given'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-2.5 py-1 font-medium text-[#B45309]">
                            Diskon Promo: <strong class="font-numeric">{{ $billing->formatRupiah($monthBreak['discount_given']) }}</strong>
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Row 4A: Alokasi Saldo & Proyeksi 12 Bulan --}}
        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
            <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-5 flex flex-col">
                <div class="mb-3">
                    <h3 class="text-sm sm:text-base font-bold text-[#0F172A]">Alokasi Saldo &amp; Kelebihan Dana</h3>
                    <p class="text-xs text-[#52606D]">Pembagian Saldo Akhir {{ $official['month_label'] }} ({{ $billing->formatRupiah($alloc['closing_total']) }}).</p>
                </div>
                <div class="relative h-52 sm:h-56 flex-1">
                    <canvas
                        data-chart="fund-allocation"
                        data-payload='@json($alloc)'
                        aria-label="Grafik alokasi saldo akhir antara kelebihan dana, dana titipan bayar di muka, dan cadangan operasional"
                    ></canvas>
                </div>
            </div>

            <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7 flex flex-col">
                <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-[#0F172A]">Proyeksi Pemasukan Terkunci (12 Bulan ke Depan)</h3>
                        <p class="text-xs text-[#52606D]">Periode <strong>{{ $proj['period_label'] }}</strong> — sudah lunas di muka vs potensi tersisa.</p>
                    </div>
                    <span class="shrink-0 self-start rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#047857]">
                        Terkunci: <span class="font-numeric">{{ $billing->formatRupiah($proj['total_locked_12m']) }}</span> ({{ $proj['locked_coverage_pct'] }}%)
                    </span>
                </div>
                <div class="relative h-52 sm:h-64 flex-1">
                    <canvas
                        data-chart="forward-projection"
                        data-payload='@json($proj)'
                        aria-label="Grafik proyeksi pemasukan IPL terkunci untuk 12 bulan ke depan"
                    ></canvas>
                </div>
            </div>
        </div>

        {{-- Row 4B: Pola Pembayaran Harian (Full-Width Clean Card — Tanpa Grafik Duplikat) --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 flex flex-col">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-[#0F172A]">Tren Pembayaran Harian ({{ $official['month_label'] }})</h3>
                    <p class="text-xs text-[#52606D]">Pola tanggal bayar warga (awal, tengah, atau akhir bulan) untuk memantau kedisiplinan iuran.</p>
                </div>
                @if ($daily['average_day'] !== null)
                    <span class="shrink-0 self-start rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1 text-xs font-bold text-[#047857]">
                        Rata-rata: <span class="font-numeric">Tgl {{ $daily['average_day'] }}</span>
                    </span>
                @endif
            </div>

            <div class="mb-4 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                <div class="rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-[#047857]">Awal (Tgl 1–10)</span>
                        <span class="font-numeric font-extrabold text-[#047857]">{{ $daily['early_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] text-[#52606D]">{{ $billing->formatRupiah($daily['early_amount']) }}</p>
                </div>
                <div class="rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-[#B45309]">Tengah (Tgl 11–20)</span>
                        <span class="font-numeric font-extrabold text-[#B45309]">{{ $daily['mid_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] text-[#52606D]">{{ $billing->formatRupiah($daily['mid_amount']) }}</p>
                </div>
                <div class="rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-[#C2410C]">Akhir (Tgl 21–{{ count($daily['labels']) }})</span>
                        <span class="font-numeric font-extrabold text-[#C2410C]">{{ $daily['late_pct'] }}%</span>
                    </div>
                    <p class="mt-0.5 font-numeric text-[11px] text-[#52606D]">{{ $billing->formatRupiah($daily['late_amount']) }}</p>
                </div>
            </div>

            <div class="relative h-56 sm:h-64 flex-1">
                <canvas
                    data-chart="daily-payment-trend"
                    data-payload='@json($daily)'
                    aria-label="Grafik tren pembayaran harian bulan {{ $official['month_label'] }}"
                ></canvas>
            </div>
        </div>
    </section>
@endsection
