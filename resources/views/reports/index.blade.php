@extends('layouts.app')

@section('title', 'Laporan Keuangan '.$data['official']['month_label'].' · LokaIPL')

@section('content')
    @php
        $official = $data['official'];
        $daily = $data['daily_trend'];
        $monthlyTrend = $data['monthly_payment_trend'];
    @endphp

    {{-- Header & Month Picker --}}
    <div class="mb-5 sm:mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Laporan Keuangan &amp; Analisis Bulanan</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Laporan Keuangan {{ $official['month_label'] }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                {{ $official['setting']->cluster_name }} · Pilih bulan laporan untuk melihat saldo, pemasukan, pengeluaran, dan 4 grafik evaluasi kas.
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

    {{-- SECTION 1: 4 Main Financial Position Cards (1. Saldo Lalu, 2. Pemasukan, 3. Pengeluaran, 4. Saldo Akhir) --}}
    <section aria-label="Ringkasan posisi kas bulanan" class="mb-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
        <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">1. Saldo Bulan Lalu</span>
                <span class="rounded-md bg-[#F1F5F9] px-2 py-0.5 text-[10px] font-bold text-[#475569]">{{ $official['prev_month_label'] }}</span>
            </div>
            <p data-countup="{{ $official['opening_total'] }}" class="kpi-amount mt-2 font-bold text-[#0F172A]">
                {{ $billing->formatRupiah($official['opening_total']) }}
            </p>
            <p class="mt-1.5 text-xs text-[#64748B]">
                Tunai <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['opening_cash']) }}</span> ·
                Bank <span class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($official['opening_bank']) }}</span>
            </p>
        </article>

        <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 border-[#A7F3D0] bg-gradient-to-b from-white to-[#ECFDF5]/60">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#047857]">2. Pemasukan Bulan Ini</span>
                <span class="rounded-md bg-[#D1FAE5] px-2 py-0.5 font-numeric text-[10px] font-bold text-[#047857]">{{ $official['income_count'] }} trx</span>
            </div>
            <p data-countup="{{ $official['income_total'] }}" class="kpi-amount mt-2 font-bold text-[#047857]">
                +{{ $billing->formatRupiah($official['income_total']) }}
            </p>
            <p class="mt-1.5 text-xs text-[#047857]/85">
                Tunai <span class="font-numeric font-semibold">{{ $billing->formatRupiah($official['income_cash']) }}</span> ·
                Transfer <span class="font-numeric font-semibold">{{ $billing->formatRupiah($official['income_bank']) }}</span>
            </p>
        </article>

        <article data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 border-[#FED7AA] bg-gradient-to-b from-white to-[#FFF7ED]/70">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">3. Pengeluaran</span>
                <span class="rounded-md bg-[#FFEDD5] px-2 py-0.5 font-numeric text-[10px] font-bold text-[#C2410C]">
                    {{ $official['routine_expenses']->count() + $official['non_routine_expenses']->count() }} pos
                </span>
            </div>
            <p data-countup="{{ $official['expense_total'] }}" class="kpi-amount mt-2 font-bold text-[#EA580C]">
                -{{ $billing->formatRupiah($official['expense_total']) }}
            </p>
            <p class="mt-1.5 text-xs text-[#9A3412]/85">
                Rutin <span class="font-numeric font-semibold">{{ $billing->formatRupiah($official['routine_total']) }}</span> ·
                Non-Rutin <span class="font-numeric font-semibold">{{ $billing->formatRupiah($official['non_routine_total']) }}</span>
            </p>
        </article>

        <article data-reveal class="treasury-hero p-4 sm:p-5 text-white">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#D1FAE5]">4. Saldo Akhir</span>
                <span class="rounded-md bg-white/20 px-2 py-0.5 text-[10px] font-bold text-white">1 + 2 − 3</span>
            </div>
            <p data-countup="{{ $official['closing_total'] }}" class="kpi-amount mt-2 font-extrabold text-white">
                {{ $billing->formatRupiah($official['closing_total']) }}
            </p>
            <p class="mt-1.5 text-xs text-white/90">
                Tunai <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($official['closing_cash']) }}</span> ·
                Bank <span class="font-numeric font-bold text-white">{{ $billing->formatRupiah($official['closing_bank']) }}</span>
            </p>
        </article>
    </section>

    {{-- Detailed Monthly Financial Statement Table (Directly visible!) --}}
    <section data-reveal class="ledger-card overflow-hidden mb-6">
        <div class="border-b border-[#E2ECE7] px-5 py-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="monthly-statement-title" class="text-sm sm:text-base font-bold text-[#0F172A]">
                    Rincian Laporan Kas {{ $official['month_label'] }} — {{ $official['setting']->cluster_name }}
                </h2>
                <p class="text-xs text-[#52606D]">Rekap lengkap Saldo Bulan Lalu, Pemasukan, Pengeluaran Rutin &amp; Non-Rutin, hingga Saldo Akhir.</p>
            </div>
            <a href="{{ route('reports.official', ['month' => $data['month']]) }}" class="link-pill link-pill--emerald no-print">
                <i data-lucide="printer" aria-hidden="true"></i>
                <span>Versi Cetak A4 &amp; TTD</span>
            </a>
        </div>

        <div tabindex="0" role="region" aria-labelledby="monthly-statement-title" class="overflow-x-auto">
            <table class="official-report-table w-full border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-[#CBD8D2] bg-[#F2F8F5] text-left text-[11px] font-bold uppercase tracking-wider text-[#334155]">
                        <th scope="col" class="w-12 sm:w-16 px-3 py-2.5">No</th>
                        <th scope="col" class="px-3 py-2.5">Uraian Kas</th>
                        <th scope="col" class="w-32 sm:w-48 px-3 py-2.5 text-right">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF4F1]">
                    {{-- 1. Saldo Bulan Lalu --}}
                    <tr class="bg-[#F8FBF9] font-bold">
                        <th scope="row" class="px-3 py-2.5 font-numeric text-[#047857]">1</th>
                        <td class="px-3 py-2.5 text-[#0F172A]">
                            Saldo Bulan Lalu ({{ $official['prev_month_label'] }})
                            <span class="block text-[11px] font-normal text-[#64748B]">
                                Tunai: {{ $billing->formatRupiah($official['opening_cash']) }} · {{ $official['setting']->bank_account_label ?: 'Rekening Bank' }}: {{ $billing->formatRupiah($official['opening_bank']) }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-right font-numeric text-[#0F172A]">{{ $billing->formatRupiah($official['opening_total']) }}</td>
                    </tr>

                    {{-- 2. Pemasukan Bulan Ini --}}
                    <tr class="bg-[#ECFDF5]/60 font-bold">
                        <th scope="row" class="px-3 py-2.5 font-numeric text-[#047857]">2</th>
                        <td class="px-3 py-2.5 text-[#047857]">
                            Pemasukan Bulan Ini ({{ $official['income_count'] }} transaksi)
                            <span class="block text-[11px] font-normal text-[#047857]/80">
                                IPL Tunai ({{ $official['income_cash_count'] }} trx): {{ $billing->formatRupiah($official['income_cash']) }} ·
                                IPL Bank/Transfer/QRIS ({{ $official['income_bank_count'] }} trx): {{ $billing->formatRupiah($official['income_bank']) }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-right font-numeric text-[#047857]">+{{ $billing->formatRupiah($official['income_total']) }}</td>
                    </tr>

                    {{-- 3. Pengeluaran --}}
                    <tr class="bg-[#FFF7ED] font-bold">
                        <th scope="row" class="px-3 py-2.5 font-numeric text-[#C2410C]">3</th>
                        <td colspan="2" class="px-3 py-2.5 text-[#C2410C]">
                            Pengeluaran Bulan {{ $official['month_label'] }}
                        </td>
                    </tr>

                    @if ($official['routine_expenses']->count() > 0)
                        <tr class="bg-[#FFFBF7]">
                            <td class="px-3 py-1.5 font-numeric text-[11px] font-bold text-[#9A3412]">3.1</td>
                            <td colspan="2" class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#9A3412]">Pengeluaran Rutin</td>
                        </tr>
                        @foreach ($official['routine_expenses'] as $idx => $exp)
                            <tr>
                                <td class="px-3 py-1.5 font-numeric text-[11px] text-[#64748B]">3.1.{{ $idx + 1 }}</td>
                                <td class="px-3 py-1.5 text-[#334155]">
                                    <span class="font-medium text-[#0F172A]">{{ $exp->title }}</span>
                                    <span class="block text-[11px] text-[#64748B]">{{ $exp->spent_at->format('d/m/Y') }} · {{ $exp->category->name }} · {{ $exp->payment_method }}</span>
                                </td>
                                <td class="px-3 py-1.5 text-right font-numeric text-[#334155]">{{ $billing->formatRupiah($exp->amount) }}</td>
                            </tr>
                        @endforeach
                    @endif

                    @if ($official['non_routine_expenses']->count() > 0)
                        <tr class="bg-[#FFFBF7]">
                            <td class="px-3 py-1.5 font-numeric text-[11px] font-bold text-[#9A3412]">3.2</td>
                            <td colspan="2" class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#9A3412]">Pengeluaran Non-Rutin / Insidental</td>
                        </tr>
                        @foreach ($official['non_routine_expenses'] as $idx => $exp)
                            <tr>
                                <td class="px-3 py-1.5 font-numeric text-[11px] text-[#64748B]">3.2.{{ $idx + 1 }}</td>
                                <td class="px-3 py-1.5 text-[#334155]">
                                    <span class="font-medium text-[#0F172A]">{{ $exp->title }}</span>
                                    <span class="block text-[11px] text-[#64748B]">{{ $exp->spent_at->format('d/m/Y') }} · {{ $exp->category->name }} · {{ $exp->payment_method }}</span>
                                </td>
                                <td class="px-3 py-1.5 text-right font-numeric text-[#334155]">{{ $billing->formatRupiah($exp->amount) }}</td>
                            </tr>
                        @endforeach
                    @endif

                    @if ($official['routine_expenses']->count() === 0 && $official['non_routine_expenses']->count() === 0)
                        <tr>
                            <td class="px-3 py-2"></td>
                            <td colspan="2" class="px-3 py-2 text-xs italic text-[#64748B]">Belum ada pengeluaran tercatat pada bulan {{ $official['month_label'] }}.</td>
                        </tr>
                    @endif

                    <tr class="bg-[#FFEDD5]/75 font-bold">
                        <td class="px-3 py-2"></td>
                        <td class="px-3 py-2 text-xs uppercase tracking-wider text-[#9A3412]">
                            Total Pengeluaran (Rutin {{ $billing->formatRupiah($official['routine_total']) }} + Non-Rutin {{ $billing->formatRupiah($official['non_routine_total']) }})
                        </td>
                        <td class="px-3 py-2 text-right font-numeric text-[#C2410C]">-{{ $billing->formatRupiah($official['expense_total']) }}</td>
                    </tr>

                    {{-- 4. Saldo Akhir --}}
                    <tr class="border-t-2 border-[#047857] bg-[#ECFDF5] font-extrabold text-sm sm:text-base">
                        <th scope="row" class="px-3 py-3 font-numeric text-[#047857]">4</th>
                        <td class="px-3 py-3 text-[#047857]">
                            Saldo Akhir {{ $official['month_label'] }} (1 + 2 − 3)
                            <span class="block text-[11px] font-semibold text-[#047857]/85">
                                Tunai: {{ $billing->formatRupiah($official['closing_cash']) }} · {{ $official['setting']->bank_account_label ?: 'Rekening Bank' }}: {{ $billing->formatRupiah($official['closing_bank']) }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah($official['closing_total']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- SECTION 2: 4 Analytics Charts --}}
    <div class="mb-3 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#059669]">Visualisasi &amp; Evaluasi Kas</p>
            <h2 class="text-lg sm:text-xl font-bold text-[#0F172A]">Grafik Keuangan &amp; Pola Pembayaran Warga</h2>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
        {{-- Grafik 1: Pemasukan & Pengeluaran Bulan Terpilih --}}
        <section data-reveal class="ledger-card p-4 sm:p-6 xl:col-span-5 flex flex-col">
            <div class="mb-3">
                <span class="inline-flex rounded-full bg-[#ECFDF5] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#047857]">Grafik 1</span>
                <h3 class="mt-1 text-sm sm:text-base font-bold text-[#0F172A]">Pemasukan &amp; Pengeluaran ({{ $official['month_label'] }})</h3>
                <p class="text-xs text-[#52606D]">Perbandingan langsung total dana masuk vs biaya keluar serta selisih kas bulan ini.</p>
            </div>
            <div class="relative h-64 sm:h-72 flex-1">
                <canvas
                    data-chart="monthly-income-expense"
                    data-payload='@json($data['income_vs_expense'])'
                    aria-label="Grafik perbandingan pemasukan dan pengeluaran bulan {{ $official['month_label'] }}"
                ></canvas>
            </div>
        </section>

        {{-- Grafik 2: Tren Pembayaran Harian (Awal vs Tengah vs Akhir Bulan) --}}
        <section data-reveal class="ledger-card p-4 sm:p-6 xl:col-span-7 flex flex-col">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <span class="inline-flex rounded-full bg-[#ECFDF5] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#047857]">Grafik 2</span>
                    <h3 class="mt-1 text-sm sm:text-base font-bold text-[#0F172A]">Tren Pembayaran Harian ({{ $official['month_label'] }})</h3>
                    <p class="text-xs text-[#52606D]">Melihat waktu pembayaran warga (awal, tengah, atau akhir bulan) untuk sosialisasi pentingnya bayar di awal bulan.</p>
                </div>
                @if ($daily['average_day'] !== null)
                    <span class="shrink-0 self-start rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1.5 text-xs font-bold text-[#047857]">
                        Rata-rata: <span class="font-numeric">Tgl {{ $daily['average_day'] }}</span>
                    </span>
                @endif
            </div>

            {{-- Early / Mid / Late Bucket Pills --}}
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

            <div class="relative h-56 sm:h-64">
                <canvas
                    data-chart="daily-payment-trend"
                    data-payload='@json($daily)'
                    aria-label="Grafik tren pembayaran harian tanggal 1 sampai akhir bulan {{ $official['month_label'] }}"
                ></canvas>
            </div>

            <p class="mt-3 rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] px-3.5 py-2 text-xs text-[#475569]">
                <strong>Catatan Sosialisasi Warga:</strong>
                @if ($daily['total_count'] === 0)
                    Belum ada transaksi pembayaran tercatat pada bulan {{ $official['month_label'] }}.
                @elseif ($daily['early_pct'] >= 60)
                    Sebanyak <strong>{{ $daily['early_pct'] }}%</strong> pembayaran sudah masuk di <strong>awal bulan (Tgl 1–10)</strong>. Konsistensi bayar di awal bulan menjaga kelancaran operasional rutin (satpam, sampah, PJU) tepat waktu.
                @else
                    Baru <strong>{{ $daily['early_pct'] }}%</strong> dana masuk di <strong>awal bulan (Tgl 1–10)</strong>, sedangkan <strong>{{ $daily['mid_pct'] + $daily['late_pct'] }}%</strong> baru masuk di tengah/akhir bulan. Pembayaran di awal bulan sangat penting agar honor satpam, sampah, dan listrik PJU tidak tertunda.
                @endif
            </p>
        </section>

        {{-- Grafik 3: Rincian Pengeluaran per Kategori --}}
        <section data-reveal class="ledger-card p-4 sm:p-6 xl:col-span-6 flex flex-col">
            <div class="mb-3">
                <span class="inline-flex rounded-full bg-[#FFF7ED] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#C2410C]">Grafik 3</span>
                <h3 class="mt-1 text-sm sm:text-base font-bold text-[#0F172A]">Rincian Pengeluaran per Kategori ({{ $official['month_label'] }})</h3>
                <p class="text-xs text-[#52606D]">Distribusi nominal biaya operasional kas per pos kategori pada bulan terpilih.</p>
            </div>

            @if (count($data['expense_by_category']) > 0)
                <div class="relative h-64 sm:h-72 flex-1">
                    <canvas
                        data-chart="expense-horizontal"
                        data-payload='@json($data['expense_by_category'])'
                        aria-label="Grafik rincian pengeluaran per kategori bulan {{ $official['month_label'] }}"
                    ></canvas>
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-[#DCE9E2] bg-[#F8FBF9] py-12 px-4 text-center">
                    <i data-lucide="receipt-text" class="h-8 w-8 text-[#94A3B8]" aria-hidden="true"></i>
                    <p class="mt-2 text-sm font-bold text-[#334155]">Belum Ada Pengeluaran di {{ $official['month_label'] }}</p>
                    <p class="mt-1 text-xs text-[#64748B]">Catat pengeluaran kas terlebih dahulu agar grafik rincian per kategori tampil di sini.</p>
                </div>
            @endif
        </section>

        {{-- Grafik 4: Tren Pembayaran per Bulan (6 Bulan Terakhir) --}}
        <section data-reveal class="ledger-card p-4 sm:p-6 xl:col-span-6 flex flex-col">
            <div class="mb-3">
                <span class="inline-flex rounded-full bg-[#ECFDF5] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#047857]">Grafik 4</span>
                <h3 class="mt-1 text-sm sm:text-base font-bold text-[#0F172A]">Tren Pembayaran per Bulan (6 Bulan Terakhir)</h3>
                <p class="text-xs text-[#52606D]">Perkembangan total pemasukan IPL periode <strong>{{ $monthlyTrend['period_label'] }}</strong>.</p>
            </div>
            <div class="relative h-64 sm:h-72 flex-1">
                <canvas
                    data-chart="monthly-payment-trend"
                    data-payload='@json($monthlyTrend)'
                    aria-label="Grafik tren pembayaran per bulan 6 bulan terakhir"
                ></canvas>
            </div>
        </section>
    </div>
@endsection
