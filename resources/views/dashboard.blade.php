@extends('layouts.app')

@section('title', 'Ringkasan Kas · LokaIPL')

@section('content')
    {{-- Page Heading --}}
    <div class="mb-5 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Buku Kas &amp; Monitoring IPL</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Ringkasan Keuangan Lingkungan
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Pantau pemasukan iuran warga, pengeluaran operasional kas, saldo bersih, serta tunggakan unit secara real-time.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 self-start sm:self-auto rounded-full border border-[#DCE9E2] bg-white px-3.5 py-1.5 sm:px-4 sm:py-2 text-xs font-semibold text-[#334155] shadow-2xs">
            <span class="h-2 w-2 rounded-full bg-[#10B981]"></span>
            <span>Periode: <strong>{{ $data['current_month_label'] }}</strong></span>
        </div>
    </div>

    {{-- Top Bento Grid: Luminous Emerald Treasury Hero + 3 KPI Metrics --}}
    <section aria-label="Ringkasan metrik utama" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div data-reveal class="treasury-hero p-5 sm:p-6 text-white lg:col-span-5 xl:col-span-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        Saldo Kas Bersih
                    </span>
                    <button
                        type="button"
                        data-open-dialog="modal-cluster-settings"
                        class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-white/25 transition-colors cursor-pointer"
                    >
                        <i data-lucide="settings-2" class="h-3 w-3" aria-hidden="true"></i>
                        <span>Atur Saldo Awal</span>
                    </button>
                </div>
                <p data-countup="{{ $data['net_cash_balance'] }}" class="hero-amount mt-4 font-bold text-white">
                    {{ $billing->formatRupiah($data['net_cash_balance']) }}
                </p>
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2 py-0.5 font-medium text-white">
                        Tunai: <strong class="font-numeric">{{ $billing->formatRupiah($data['current_cash_balance']) }}</strong>
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2 py-0.5 font-medium text-white">
                        Bank: <strong class="font-numeric">{{ $billing->formatRupiah($data['current_bank_balance']) }}</strong>
                    </span>
                </div>
                <p class="mt-2 text-xs text-white/90">
                    @if ($data['opening_balance_total'] > 0)
                        Awal <span class="font-numeric font-semibold text-white">{{ $billing->formatRupiah($data['opening_balance_total']) }}</span> ·
                    @endif
                    Masuk <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($data['total_income_all']) }}</span> · Keluar <span class="font-numeric">{{ $billing->formatRupiah($data['total_expense_all']) }}</span>
                </p>
            </div>

            <div class="mt-5 sm:mt-6 pt-4 border-t border-white/20">
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="text-white/90">Kepatuhan IPL {{ $data['current_month_label'] }}</span>
                    <span class="font-numeric font-bold text-white">
                        {{ $data['paid_current_month_count'] }}/{{ $data['active_residents_count'] }} Unit ({{ $data['compliance_rate'] }}%)
                    </span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow="{{ $data['compliance_rate'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase kepatuhan pembayaran IPL bulan ini">
                    <div class="h-full rounded-full bg-white transition-all duration-700" style="width: {{ $data['compliance_rate'] }}%"></div>
                </div>
            </div>
        </div>

        {{-- Mobile Quick-Action Row --}}
        <div class="grid grid-cols-2 gap-2.5 sm:hidden">
            <button
                type="button"
                data-open-dialog="modal-payment"
                class="flex items-center justify-center gap-2 rounded-2xl bg-[#059669] px-3 py-3 text-xs font-bold text-white shadow-sm shadow-[#059669]/25 cursor-pointer"
            >
                <i data-lucide="plus-circle" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Catat Bayar IPL</span>
            </button>
            <button
                type="button"
                data-open-dialog="modal-expense"
                class="flex items-center justify-center gap-2 rounded-2xl border border-[#FED7AA] bg-[#FFF7ED] px-3 py-3 text-xs font-bold text-[#C2410C] cursor-pointer"
            >
                <i data-lucide="minus-circle" class="h-4 w-4" aria-hidden="true"></i>
                <span>Catat Pengeluaran</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:gap-4 sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 lg:col-span-7 xl:col-span-8">
            {{-- KPI 1: Pemasukan Bulan Ini --}}
            <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Pemasukan</span>
                    <div class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-xl bg-[#D1FAE5] text-[#059669]">
                        <i data-lucide="arrow-down-left" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="mt-3 sm:mt-4">
                    <p data-countup="{{ $data['income_this_month'] }}" class="kpi-amount font-bold text-[#047857]">
                        {{ $billing->formatRupiah($data['income_this_month']) }}
                    </p>
                    <p class="mt-1 text-xs text-[#52606D]">
                        Target: <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($data['monthly_target']) }}</span>
                    </p>
                </div>
                <div class="mt-3 sm:mt-4 pt-2.5 border-t border-[#EEF4F1] flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#52606D]">Lalu: <span class="font-numeric">{{ $billing->formatRupiah($data['income_prev_month']) }}</span></span>
                    <a href="{{ route('payments.index') }}" class="link-pill link-pill--emerald shrink-0">
                        <span>Riwayat</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 2: Pengeluaran Bulan Ini --}}
            <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Pengeluaran</span>
                    <div class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFEDD5] text-[#EA580C]">
                        <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="mt-3 sm:mt-4">
                    <p data-countup="{{ $data['expense_this_month'] }}" class="kpi-amount font-bold text-[#C2410C]">
                        {{ $billing->formatRupiah($data['expense_this_month']) }}
                    </p>
                    <p class="mt-1 text-xs text-[#52606D]">
                        <strong class="text-[#0F172A]">{{ $data['expense_this_month_count'] }}</strong> transaksi bln ini
                    </p>
                </div>
                <div class="mt-3 sm:mt-4 pt-2.5 border-t border-[#EEF4F1] flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#52606D]">Lalu: <span class="font-numeric">{{ $billing->formatRupiah($data['expense_prev_month']) }}</span></span>
                    <a href="{{ route('expenses.index') }}" class="link-pill link-pill--orange shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 3: Total Tunggakan Aktif --}}
            <article data-reveal class="lg:col-span-2 xl:col-span-1 ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between {{ $data['arrears_units_count'] > 0 ? 'border-[#FED7AA] bg-gradient-to-b from-white to-[#FFF7ED]' : 'border-[#A7F3D0] bg-gradient-to-b from-white to-[#ECFDF5]' }}">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider {{ $data['arrears_units_count'] > 0 ? 'text-[#C2410C]' : 'text-[#047857]' }}">Total Tunggakan</span>
                    <div class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-xl {{ $data['arrears_units_count'] > 0 ? 'bg-[#FEF3C7] text-[#D97706]' : 'bg-[#D1FAE5] text-[#059669]' }}">
                        <i data-lucide="{{ $data['arrears_units_count'] > 0 ? 'clock-alert' : 'shield-check' }}" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="mt-3 sm:mt-4">
                    <p data-countup="{{ $data['total_arrears_amount'] }}" class="kpi-amount font-bold {{ $data['arrears_units_count'] > 0 ? 'text-[#EA580C]' : 'text-[#059669]' }}">
                        {{ $billing->formatRupiah($data['total_arrears_amount']) }}
                    </p>
                    <p class="mt-1 text-xs text-[#52606D]">
                        Dari <strong class="text-[#EA580C]">{{ $data['arrears_units_count'] }} unit</strong> belum lunas s/d bulan ini
                    </p>
                </div>
                <div class="mt-3 sm:mt-4 pt-2.5 border-t border-[#E2ECE7] flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#52606D]">Otomatis terhitung</span>
                    <a href="{{ route('arrears.index') }}" class="link-pill {{ $data['arrears_units_count'] > 0 ? 'link-pill--orange' : 'link-pill--emerald' }} shrink-0">
                        <span>Tunggakan</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
        </div>
    </section>

    {{-- Charts Row (Viewport-triggered wave animations + visible Rp nominals!) --}}
    <section aria-label="Grafik arus kas dan pengeluaran" class="mt-5 sm:mt-6 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7 xl:col-span-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-3 sm:mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Grafik Arus Kas 6 Bulan Terakhir</h2>
                    <p class="text-xs text-[#52606D]">Nominal Pemasukan IPL vs Pengeluaran Kas tampil langsung di atas setiap batang.</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 self-start sm:self-auto">
                    <a href="{{ route('reports.matrix') }}" class="link-pill link-pill--neutral">
                        <i data-lucide="table-2" aria-hidden="true"></i>
                        <span>Matriks 12 Bln</span>
                    </a>
                    <a href="{{ route('reports.official') }}" class="link-pill link-pill--neutral">
                        <i data-lucide="file-text" aria-hidden="true"></i>
                        <span>Laporan Resmi</span>
                    </a>
                    <a href="{{ route('reports.index') }}" class="link-pill link-pill--emerald">
                        <span>Grafik Lengkap</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="relative h-60 sm:h-72 lg:h-80">
                <canvas
                    data-chart="cashflow"
                    data-payload='@json($data['monthly_series'])'
                    aria-label="Grafik batang arus kas pemasukan dan pengeluaran 6 bulan terakhir"
                ></canvas>
            </div>
        </div>

        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-5 xl:col-span-4 flex flex-col">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Pengeluaran per Kategori</h2>
                <p class="text-xs text-[#52606D]">Distribusi biaya 6 bulan terakhir beserta nominal uang.</p>
            </div>

            @if (count($data['expense_by_category']) > 0)
                <div class="relative h-52 my-1">
                    <canvas
                        data-chart="expense-donut"
                        data-payload='@json($data['expense_by_category'])'
                        aria-label="Grafik donat pengeluaran per kategori"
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
                <div class="flex flex-1 items-center justify-center py-10 text-center text-sm text-[#52606D]">
                    Belum ada data pengeluaran pada periode ini.
                </div>
            @endif
        </div>
    </section>

    {{-- Bottom Row: Recent Transactions + Priority Arrears Collection --}}
    <section class="mt-5 sm:mt-6 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        {{-- Recent Activity Ledger --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-6 xl:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Mutasi Kas Terbaru</h2>
                    <p class="text-xs text-[#52606D]">Catatan pemasukan IPL warga dan pengeluaran operasional terbaru.</p>
                </div>
                <div class="flex items-center gap-1.5">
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

            <div class="divide-y divide-[#EEF4F1]">
                @forelse ($data['recent_activities'] as $act)
                    <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $act['type'] === 'income' ? 'bg-[#D1FAE5] text-[#059669]' : 'bg-[#FFEDD5] text-[#EA580C]' }}">
                                <i data-lucide="{{ $act['type'] === 'income' ? 'arrow-down-left' : 'arrow-up-right' }}" class="h-4 w-4" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#0F172A]">{{ $act['title'] }}</p>
                                <p class="truncate text-xs text-[#52606D]">{{ $act['subtitle'] }} · {{ $act['date']->format('d/m/Y') }}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="font-numeric text-sm font-bold {{ $act['type'] === 'income' ? 'text-[#047857]' : 'text-[#EA580C]' }}">
                                {{ $act['type'] === 'income' ? '+' : '-' }}{{ $billing->formatRupiah($act['amount']) }}
                            </p>
                            <p class="font-numeric text-[11px] text-[#64748B]">{{ $act['reference'] }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-[#52606D]">Belum ada mutasi transaksi.</p>
                @endforelse
            </div>
        </div>

        {{-- Priority Arrears Widget (with Multi-Year Compact Badges: 2024, 2025, Jan 26...) --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-6 xl:col-span-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Prioritas Penagihan</h2>
                    <p class="text-xs text-[#52606D]">Unit dengan tunggakan tertinggi (tahun lama diringkas per tahun).</p>
                </div>
                <a href="{{ route('arrears.index') }}" class="link-pill link-pill--orange shrink-0">
                    <span>Semua ({{ $data['arrears_units_count'] }})</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="space-y-3 flex-1">
                @forelse ($data['top_arrears'] as $item)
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
                    <div class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-6 text-center">
                        <i data-lucide="party-popper" class="mx-auto h-7 w-7 text-[#059669]" aria-hidden="true"></i>
                        <p class="mt-2 text-sm font-bold text-[#047857]">Semua Unit Sudah Lunas!</p>
                        <p class="mt-1 text-xs text-[#52606D]">Tidak ada tunggakan IPL hingga {{ $data['current_month_label'] }}.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-4 rounded-xl border border-[#DCE9E2] bg-[#F4FAF7] px-3.5 py-2.5 text-xs text-[#475569] flex items-center justify-between gap-2">
                <span>Atur pembayaran awal warga s/d bulan lalu?</span>
                <a href="{{ route('residents.index') }}" class="link-pill link-pill--emerald shrink-0">
                    <span>Setup Warga</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>
@endsection
