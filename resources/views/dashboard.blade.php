@extends('layouts.app')

@section('title', 'Ringkasan Catatan IPL · LokaIPL')

@section('content')
    @php
        $status = $data['billing_status'];
        $profile = $status['profile'];
    @endphp

    {{-- Page Heading --}}
    <div class="mb-5 sm:mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">
                Catatan Pribadi · {{ $profile->property_name }}{{ $profile->unit_label ? ' ('.$profile->unit_label.')' : '' }}
            </p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Ringkasan IPL &amp; Pengeluaran Rumah
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Pantau kewajiban IPL rumah Anda, pengeluaran utilitas bulanan, serta pengingat bila ada bulan yang belum dibayar.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 self-start sm:self-auto rounded-full border border-[#DCE9E2] bg-white px-3.5 py-1.5 sm:px-4 sm:py-2 text-xs font-semibold text-[#334155] shadow-2xs">
            <span class="h-2 w-2 rounded-full {{ $status['unpaid_count'] === 0 ? 'bg-[#10B981]' : 'bg-[#EA580C]' }}"></span>
            <span>Periode: <strong>{{ $data['current_month_label'] }}</strong></span>
        </div>
    </div>

    {{-- Top Bento Grid: Personal Treasury Hero + 3 KPI Metrics --}}
    <section aria-label="Ringkasan metrik utama" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div data-reveal class="treasury-hero p-5 sm:p-6 text-white lg:col-span-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                        <i data-lucide="wallet" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        Total Biaya Bulan Ini
                    </span>
                    <span class="text-xs font-medium text-white/85">IPL + Pengeluaran</span>
                </div>
                <p data-countup="{{ $data['total_out_this_month'] }}" class="hero-amount mt-4 font-bold text-white">
                    {{ $billing->formatRupiah($data['total_out_this_month']) }}
                </p>
                <p class="mt-2 text-xs text-white/90">
                    Rata-rata 6 bln: <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($data['avg_monthly_spending']) }}/bln</span> · Bulan lalu: <span class="font-numeric">{{ $billing->formatRupiah($data['total_out_prev_month']) }}</span>
                </p>
            </div>

            <div class="mt-5 sm:mt-6 pt-4 border-t border-white/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-white/80">Status Kewajiban IPL Anda</p>
                    <p class="mt-0.5 text-sm font-bold text-white">
                        {{ $status['status_label'] }}
                    </p>
                </div>
                @if ($status['unpaid_count'] > 0)
                    <button
                        type="button"
                        data-open-dialog="modal-payment"
                        data-start-month="{{ $status['next_payable_month'] }}"
                        data-fee="{{ $profile->monthly_fee }}"
                        data-months-count="{{ min(12, $status['unpaid_count']) }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-xs font-bold text-[#047857] shadow-sm hover:bg-[#ECFDF5] cursor-pointer"
                    >
                        <i data-lucide="zap" class="h-3.5 w-3.5 text-[#059669]" aria-hidden="true"></i>
                        <span>Catat Bayar Sekarang</span>
                    </button>
                @else
                    <span class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-white/20 px-3 py-1.5 text-xs font-bold text-white">
                        <i data-lucide="check-circle-2" class="h-4 w-4" aria-hidden="true"></i>
                        <span>Aman · Tidak Ada Tunggakan</span>
                    </span>
                @endif
            </div>
        </div>

        {{-- Mobile Quick-Action Row (visible only on small phones) --}}
        <div class="grid grid-cols-2 gap-2.5 sm:hidden">
            <button
                type="button"
                data-open-dialog="modal-payment"
                data-start-month="{{ $status['next_payable_month'] }}"
                data-fee="{{ $profile->monthly_fee }}"
                data-months-count="{{ max(1, min(12, $status['unpaid_count'])) }}"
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

        <div class="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-3 lg:col-span-7">
            {{-- KPI 1: Status & Tarif IPL --}}
            <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Bayar IPL</span>
                    <div class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-xl bg-[#D1FAE5] text-[#059669]">
                        <i data-lucide="landmark" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="mt-3 sm:mt-4">
                    <p data-countup="{{ $data['ipl_this_month'] }}" class="kpi-amount font-bold text-[#047857]">
                        {{ $billing->formatRupiah($data['ipl_this_month']) }}
                    </p>
                    <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">
                        Tarif: <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($profile->monthly_fee) }}</span>
                    </p>
                </div>
                <div class="mt-3 sm:mt-4 pt-2.5 border-t border-[#EEF4F1] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                    <span class="truncate text-[#52606D]">s/d <strong>{{ $status['effective_last_paid_label'] }}</strong></span>
                    <a href="{{ route('payments.index') }}" class="link-pill link-pill--emerald shrink-0">
                        <span>Riwayat</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 2: Pengeluaran Rumah Lainnya --}}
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
                    <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">
                        <strong class="text-[#0F172A]">{{ $data['expense_this_month_count'] }}</strong> transaksi bln ini
                    </p>
                </div>
                <div class="mt-3 sm:mt-4 pt-2.5 border-t border-[#EEF4F1] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                    <span class="truncate text-[#52606D]">Lalu: <span class="font-numeric">{{ $billing->formatRupiah($data['expense_prev_month']) }}</span></span>
                    <a href="{{ route('expenses.index') }}" class="link-pill link-pill--orange shrink-0">
                        <span>Detail</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>

            {{-- KPI 3: Tunggakan IPL Saya (Full width on 2-col mobile grid so badges breathe!) --}}
            <article data-reveal class="col-span-2 sm:col-span-1 ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between {{ $status['unpaid_count'] > 0 ? 'border-[#FED7AA] bg-gradient-to-b from-white to-[#FFF7ED]' : 'border-[#A7F3D0] bg-gradient-to-b from-white to-[#ECFDF5]' }}">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider {{ $status['unpaid_count'] > 0 ? 'text-[#C2410C]' : 'text-[#047857]' }}">Tunggakan IPL</span>
                    <div class="flex h-8 w-8 sm:h-9 sm:w-9 shrink-0 items-center justify-center rounded-xl {{ $status['unpaid_count'] > 0 ? 'bg-[#FEF3C7] text-[#D97706]' : 'bg-[#D1FAE5] text-[#059669]' }}">
                        <i data-lucide="{{ $status['unpaid_count'] > 0 ? 'clock-alert' : 'shield-check' }}" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="mt-3 sm:mt-4">
                    <p data-countup="{{ $status['total_arrears'] }}" class="kpi-amount font-bold {{ $status['unpaid_count'] > 0 ? 'text-[#EA580C]' : 'text-[#059669]' }}">
                        {{ $billing->formatRupiah($status['total_arrears']) }}
                    </p>
                    @if (count($status['compact_arrears_badges']) > 0)
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($status['compact_arrears_badges'] as $badge)
                                <span class="rounded-md px-1.5 py-0.5 font-numeric text-[10px] font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#FFEDD5] text-[#C2410C]' }}">{{ $badge }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1.5 text-xs text-[#52606D]">
                            Semua tagihan s/d {{ $billing->formatMonthShort($data['current_month']) }} lunas
                        </p>
                    @endif
                </div>
                <div class="mt-3 sm:mt-4 pt-2.5 border-t border-[#E2ECE7] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                    <span class="text-[#52606D]">Jatuh tempo tgl {{ $profile->due_day }}</span>
                    <a href="{{ route('arrears.index') }}" class="link-pill {{ $status['unpaid_count'] > 0 ? 'link-pill--orange' : 'link-pill--emerald' }} shrink-0">
                        <span>Lihat Jadwal</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
        </div>
    </section>

    {{-- Charts Row (Nominal Rp visible directly on charts!) --}}
    <section aria-label="Grafik pengeluaran bulanan dan kategori" class="mt-5 sm:mt-6 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-8">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between mb-3 sm:mb-4">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Grafik Pembayaran IPL &amp; Pengeluaran 6 Bulan</h2>
                    <p class="text-xs text-[#52606D]">Nominal uang (Rp) tampil langsung di atas setiap batang grafik.</p>
                </div>
                <a href="{{ route('reports.index') }}" class="link-pill link-pill--emerald self-start sm:self-auto">
                    <span>Laporan Lengkap</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="relative h-60 sm:h-72 lg:h-80">
                <canvas
                    data-chart="monthly-spending"
                    data-payload='@json($data['monthly_series'])'
                    aria-label="Grafik batang pembayaran IPL dan pengeluaran rumah 6 bulan terakhir"
                ></canvas>
            </div>
        </div>

        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-4 flex flex-col">
            <div class="mb-3">
                <h2 class="text-base font-bold text-[#171B17]">Komposisi Biaya Rumah</h2>
                <p class="text-xs text-[#5D655E]">Distribusi IPL &amp; pengeluaran lain 6 bulan terakhir (Rp).</p>
            </div>

            @if (count($data['spending_by_category']) > 0)
                <div class="relative h-52 my-1">
                    <canvas
                        data-chart="spending-donut"
                        data-payload='@json($data['spending_by_category'])'
                        aria-label="Grafik donat komposisi biaya rumah"
                    ></canvas>
                </div>
                <ul class="mt-3 space-y-2 border-t border-[#EFECE4] pt-3">
                    @foreach ($data['spending_by_category'] as $cat)
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $cat['color'] }}"></span>
                                <span class="truncate font-medium text-[#2F3530]">{{ $cat['name'] }}</span>
                            </span>
                            <span class="shrink-0 font-numeric font-semibold text-[#171B17]">
                                {{ $billing->formatRupiah($cat['total']) }}
                                <span class="text-[#788078] font-normal">({{ $cat['percentage'] }}%)</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="flex flex-1 items-center justify-center py-10 text-center text-sm text-[#5D655E]">
                    Belum ada catatan pengeluaran pada periode ini.
                </div>
            @endif
        </div>
    </section>

    {{-- Bottom Row: 6-Month Personal IPL Calendar + Recent Transactions --}}
    <section class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- 6-Month IPL Checklist --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-5 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#171B17]">Status IPL 6 Bulan Terakhir</h2>
                    <p class="text-xs text-[#5D655E]">Klik langsung bulan yang belum lunas untuk mencatat pembayaran.</p>
                </div>
                <a href="{{ route('arrears.index') }}" class="link-pill link-pill--emerald shrink-0">
                    <span>12 Bulan</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="grid grid-cols-2 gap-2.5 flex-1">
                @foreach ($data['recent_calendar'] as $cell)
                    @php
                        $isPaid = in_array($cell['state'], ['paid', 'settled_baseline'], true);
                        $isOverdue = $cell['state'] === 'overdue';
                        $isDue = $cell['state'] === 'due';
                    @endphp
                    <div class="rounded-xl border p-3 flex flex-col justify-between {{ $isPaid ? 'border-[#D4E7DD] bg-[#F4FBF7]' : ($isOverdue ? 'border-[#F0C8BE] bg-[#FFF5F2]' : ($isDue ? 'border-[#F1DDB7] bg-[#FFFBF2]' : 'border-[#EAE5DA] bg-[#FAF8F4]')) }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-xs font-bold text-[#171B17]">{{ $cell['month_long'] }}</span>
                            @if ($isPaid)
                                <i data-lucide="check-circle-2" class="h-4 w-4 text-[#1B7255]" aria-hidden="true"></i>
                            @elseif ($isOverdue || $isDue)
                                <i data-lucide="clock-alert" class="h-4 w-4 {{ $isOverdue ? 'text-[#C4462D]' : 'text-[#B87414]' }}" aria-hidden="true"></i>
                            @endif
                        </div>

                        <p class="mt-2 font-numeric text-xs font-bold {{ $isPaid ? 'text-[#133A2C]' : ($isOverdue ? 'text-[#C4462D]' : 'text-[#5D655E]') }}">
                            {{ $cell['amount'] > 0 ? $billing->formatRupiah($cell['amount']) : '-' }}
                        </p>

                        <div class="mt-2 flex items-center justify-between">
                            <span class="text-[11px] font-semibold {{ $isPaid ? 'text-[#1B7255]' : ($isOverdue ? 'text-[#C4462D]' : ($isDue ? 'text-[#9A600B]' : 'text-[#6B736C]')) }}">
                                {{ $cell['state_label'] }}
                            </span>
                            @if ($isOverdue || $isDue)
                                <button
                                    type="button"
                                    data-open-dialog="modal-payment"
                                    data-start-month="{{ $cell['month'] }}"
                                    data-fee="{{ $profile->monthly_fee }}"
                                    data-months-count="1"
                                    class="rounded-md bg-[#059669] px-2 py-0.5 text-[10px] font-bold text-white hover:bg-[#047857] cursor-pointer"
                                >
                                    Bayar
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 rounded-xl border border-[#DCE9E2] bg-[#F4FAF7] px-3.5 py-2.5 text-xs text-[#475569] flex items-center justify-between gap-2">
                <span>Ubah tarif IPL atau pembayaran terakhir?</span>
                <a href="{{ route('arrears.index') }}#pengaturan-ipl" class="link-pill link-pill--emerald shrink-0">
                    <span>Pengaturan</span>
                    <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        {{-- Recent Activity Ledger --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-7">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#171B17]">Catatan Transaksi Terbaru Anda</h2>
                    <p class="text-xs text-[#5D655E]">Gabungan riwayat pembayaran IPL dan pengeluaran rumah terbaru.</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('payments.index') }}" class="link-pill link-pill--emerald">
                        <span>IPL</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('expenses.index') }}" class="link-pill link-pill--orange">
                        <span>Pengeluaran</span>
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="divide-y divide-[#F0ECE3]">
                @forelse ($data['recent_activities'] as $act)
                    <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $act['type'] === 'ipl' ? 'bg-[#E3F3EC] text-[#133A2C]' : 'bg-[#FCEAE5] text-[#C4462D]' }}">
                                <i data-lucide="{{ $act['type'] === 'ipl' ? 'landmark' : 'receipt-text' }}" class="h-4 w-4" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#171B17]">{{ $act['title'] }}</p>
                                <p class="truncate text-xs text-[#5D655E]">{{ $act['subtitle'] }} · {{ $act['date']->format('d/m/Y') }}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="font-numeric text-sm font-bold {{ $act['type'] === 'ipl' ? 'text-[#133A2C]' : 'text-[#C4462D]' }}">
                                {{ $billing->formatRupiah($act['amount']) }}
                            </p>
                            <p class="font-numeric text-[11px] text-[#7D857E]">{{ $act['reference'] }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-[#5D655E]">Belum ada catatan transaksi.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
