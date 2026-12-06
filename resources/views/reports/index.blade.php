@extends('layouts.app')

@section('title', 'Laporan Keuangan '.$data['official']['month_label'].' · LokaIPL')

@section('content')
    @php
        $official = $data['official'];
        $daily = $data['daily_trend'];
        $monthlyTrend = $data['monthly_payment_trend'];
    @endphp

    {{-- Header & Auto-Filter Month Picker --}}
    <div class="mb-5 sm:mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Laporan Keuangan &amp; Analisis Kas</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Laporan Keuangan {{ $official['month_label'] }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                {{ $official['setting']->cluster_name }} · Pilih bulan laporan untuk memantau posisi kas (Tunai &amp; Bank) beserta 4 grafik utama.
            </p>
        </div>

        <div class="no-print flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center w-full xl:w-auto">
            <form action="{{ route('reports.index') }}" method="GET" data-auto-filter class="flex items-center gap-2 w-full sm:w-auto">
                <label for="rep-month" class="sr-only">Pilih Bulan Laporan</label>
                <select id="rep-month" name="month" class="field-select field-select--compact !w-full sm:!w-auto font-bold">
                    @foreach ($official['month_options'] as $optYm => $optLabel)
                        <option value="{{ $optYm }}" @selected($data['month'] === $optYm)>{{ $optLabel }}</option>
                    @endforeach
                </select>
            </form>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
                <a
                    href="{{ route('reports.official', ['month' => $data['month']]) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5]"
                >
                    <i data-lucide="file-text" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Cetak Resmi (TTD)</span>
                </a>
                <a
                    href="{{ route('reports.matrix', ['year' => $data['year']]) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5]"
                >
                    <i data-lucide="table-2" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Matriks 12 Bln</span>
                </a>
                <button
                    type="button"
                    data-open-dialog="modal-cluster-settings"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    <i data-lucide="globe" class="h-3.5 w-3.5 shrink-0 text-[#059669]" aria-hidden="true"></i>
                    <span>Saldo Awal &amp; Link</span>
                </button>
                <a
                    href="{{ route('reports.export-csv', ['year' => $data['year'], 'range' => '6m']) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#047857] hover:bg-[#ECFDF5]"
                >
                    <i data-lucide="download" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Export CSV</span>
                </a>
            </div>
        </div>
    </div>

    {{-- 4 Summary Cards (Ringkasan Style — every card shows Kas & Bank breakdown!) --}}
    <section aria-label="Ringkasan posisi kas bulanan" class="mb-5 sm:mb-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
        {{-- 1. Saldo Bulan Lalu --}}
        <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Saldo Bulan Lalu</span>
                        <span class="block text-[11px] text-[#64748B]">{{ $official['prev_month_label'] }}</span>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#F1F5F9] text-[#475569]">
                        <i data-lucide="wallet" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <p data-countup="{{ $official['opening_total'] }}" class="kpi-amount mt-3 font-bold text-[#0F172A]">
                    {{ $billing->formatRupiah($official['opening_total']) }}
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-[#EEF4F1] space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#52606D]">Saldo Kas (Tunai)</span>
                    <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['opening_cash']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#52606D]">Saldo Bank</span>
                    <span class="font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['opening_bank']) }}</span>
                </div>
            </div>
        </article>

        {{-- 2. Pemasukan Bulan Ini --}}
        <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between border-[#A7F3D0] bg-gradient-to-b from-white to-[#ECFDF5]/50">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#047857]">Pemasukan Bulan Ini</span>
                        <span class="block text-[11px] text-[#047857]/80">{{ $official['income_count'] }} transaksi tercatat</span>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#D1FAE5] text-[#059669]">
                        <i data-lucide="arrow-down-left" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <p data-countup="{{ $official['income_total'] }}" class="kpi-amount mt-3 font-bold text-[#047857]">
                    +{{ $billing->formatRupiah($official['income_total']) }}
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-[#D1FAE5] space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#047857]/80">Kas (Tunai)</span>
                    <span class="font-numeric font-semibold text-[#047857]">{{ $billing->formatRupiah($official['income_cash']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#047857]/80">Bank / Transfer</span>
                    <span class="font-numeric font-semibold text-[#047857]">{{ $billing->formatRupiah($official['income_bank']) }}</span>
                </div>
            </div>
        </article>

        {{-- 3. Pengeluaran Bulan Ini --}}
        <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex flex-col justify-between border-[#FED7AA] bg-gradient-to-b from-white to-[#FFF7ED]/60">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#C2410C]">Pengeluaran</span>
                        <span class="block text-[11px] text-[#9A3412]/80">{{ $official['routine_expenses']->count() + $official['non_routine_expenses']->count() }} pos operasional</span>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFEDD5] text-[#EA580C]">
                        <i data-lucide="arrow-up-right" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <p data-countup="{{ $official['expense_total'] }}" class="kpi-amount mt-3 font-bold text-[#EA580C]">
                    -{{ $billing->formatRupiah($official['expense_total']) }}
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-[#FED7AA]/70 space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#9A3412]/80">Kas (Tunai)</span>
                    <span class="font-numeric font-semibold text-[#C2410C]">{{ $billing->formatRupiah($official['expense_cash']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[#9A3412]/80">Bank / Transfer</span>
                    <span class="font-numeric font-semibold text-[#C2410C]">{{ $billing->formatRupiah($official['expense_bank']) }}</span>
                </div>
            </div>
        </article>

        {{-- 4. Saldo Akhir --}}
        <article data-reveal class="treasury-hero p-4 sm:p-5 text-white flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#D1FAE5]">Saldo Akhir</span>
                        <span class="block text-[11px] text-white/85">{{ $official['month_label'] }}</span>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/20 text-white">
                        <i data-lucide="shield-check" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                </div>
                <p data-countup="{{ $official['closing_total'] }}" class="kpi-amount mt-3 font-extrabold text-white">
                    {{ $billing->formatRupiah($official['closing_total']) }}
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-white/20 space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-white/85">Saldo Kas (Tunai)</span>
                    <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($official['closing_cash']) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-white/85">Saldo Bank</span>
                    <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($official['closing_bank']) }}</span>
                </div>
            </div>
        </article>
    </section>

    {{-- ROW 1 OF CHARTS: Grafik Pemasukan & Pengeluaran Bulanan + Grafik Porsi Pengeluaran (Ringkasan Style!) --}}
    <section aria-label="Grafik pemasukan, pengeluaran, dan porsi pengeluaran" class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        {{-- 1. Grafik Pemasukan & Pengeluaran Bulanan --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7 xl:col-span-8">
            <div class="mb-3 sm:mb-4">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Grafik Pemasukan &amp; Pengeluaran Bulanan</h2>
                <p class="text-xs text-[#52606D]">Perbandingan arus kas masuk vs keluar periode <strong>{{ $monthlyTrend['period_label'] }}</strong>.</p>
            </div>
            <div class="relative h-64 sm:h-72 lg:h-80">
                <canvas
                    data-chart="cashflow"
                    data-payload='@json($monthlyTrend)'
                    aria-label="Grafik batang pemasukan dan pengeluaran bulanan periode {{ $monthlyTrend['period_label'] }}"
                ></canvas>
            </div>
        </div>

        {{-- 2. Grafik Porsi Pengeluaran --}}
        <div data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-5 xl:col-span-4 flex flex-col">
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
                    <p class="mt-1 text-xs text-[#64748B]">Catat pengeluaran kas pada bulan ini agar porsi per kategori tampil di sini.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- ROW 2 OF CHARTS: Tren Pembayaran Harian + Grafik Pembayaran Bulanan --}}
    <section aria-label="Grafik tren pembayaran harian dan bulanan" class="mt-5 sm:mt-6 grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12">
        {{-- 3. Grafik Tren Pembayaran Harian di Bulan Laporan --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7 flex flex-col">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Tren Pembayaran Harian ({{ $official['month_label'] }})</h2>
                    <p class="text-xs text-[#52606D]">Pola tanggal pembayaran warga untuk sosialisasi pentingnya bayar di awal bulan.</p>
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

        {{-- 4. Grafik Pembayaran Bulanan (6 Bulan Terakhir) --}}
        <div data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-5 flex flex-col">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Grafik Pembayaran Bulanan</h2>
                <p class="text-xs text-[#52606D]">Tren total penerimaan IPL 6 bulan terakhir (<strong>{{ $monthlyTrend['period_label'] }}</strong>).</p>
            </div>
            <div class="relative h-64 sm:h-72 lg:h-80 flex-1">
                <canvas
                    data-chart="monthly-payment-trend"
                    data-payload='@json($monthlyTrend)'
                    aria-label="Grafik tren pembayaran bulanan 6 bulan terakhir"
                ></canvas>
            </div>
        </div>
    </section>
@endsection
