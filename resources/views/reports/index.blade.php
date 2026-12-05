@extends('layouts.app')

@section('title', 'Laporan Keuangan & Grafik · LokaIPL')

@section('content')
    <div class="mb-5 sm:mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Analisis &amp; Transparansi Kas</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Laporan Keuangan &amp; Grafik IPL
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Periode laporan: <strong>{{ $report['period_label'] }}</strong> · Seluruh grafik menampilkan nominal Rupiah secara langsung.
            </p>
        </div>

        <div class="no-print flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center w-full xl:w-auto">
            <form action="{{ route('reports.index') }}" method="GET" class="grid grid-cols-12 sm:flex items-center gap-2 w-full sm:w-auto">
                <label for="rep-range" class="sr-only">Rentang Periode</label>
                <select id="rep-range" name="range" class="col-span-6 sm:w-auto field-select field-select--compact !w-full sm:!w-auto font-semibold">
                    <option value="6m" @selected($report['range'] === '6m')>6 Bulan</option>
                    <option value="year" @selected($report['range'] === 'year')>1 Tahun (Jan–Des)</option>
                </select>
                <label for="rep-year" class="sr-only">Tahun</label>
                <select id="rep-year" name="year" class="col-span-3 sm:w-auto field-select field-select--compact !w-full sm:!w-auto font-numeric font-bold">
                    @foreach ($years as $yr)
                        <option value="{{ $yr }}" @selected($report['year'] === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <button type="submit" class="col-span-3 sm:w-auto min-h-[38px] rounded-xl bg-[#059669] px-3 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#047857] cursor-pointer">
                    OK
                </button>
            </form>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
                <a
                    href="{{ route('reports.official') }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5]"
                >
                    <i data-lucide="file-text" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Laporan Resmi</span>
                </a>
                <a
                    href="{{ route('reports.matrix', ['year' => $report['year']]) }}"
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
                    <span>Link Warga &amp; Kas</span>
                </button>
                <a
                    href="{{ route('reports.export-csv', ['year' => $report['year'], 'range' => $report['range']]) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#047857] hover:bg-[#ECFDF5]"
                >
                    <i data-lucide="download" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Export CSV</span>
                </a>
                <button
                    type="button"
                    data-print-page
                    class="col-span-2 sm:col-span-1 inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    <i data-lucide="printer" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Cetak</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Period Summary Metrics --}}
    <div class="mb-5 sm:mb-6 grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Total Pemasukan IPL</p>
            <p data-countup="{{ $report['total_income'] }}" class="kpi-amount mt-1.5 font-bold text-[#047857]">{{ $billing->formatRupiah($report['total_income']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">{{ $report['period_label'] }}</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Total Pengeluaran</p>
            <p data-countup="{{ $report['total_expense'] }}" class="kpi-amount mt-1.5 font-bold text-[#EA580C]">{{ $billing->formatRupiah($report['total_expense']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">Seluruh pos operasional</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Surplus / Defisit</p>
            <p data-countup="{{ $report['total_surplus'] }}" class="kpi-amount mt-1.5 font-bold {{ $report['total_surplus'] >= 0 ? 'text-[#059669]' : 'text-[#DC2626]' }}">
                {{ $report['total_surplus'] >= 0 ? '+' : '' }}{{ $billing->formatRupiah($report['total_surplus']) }}
            </p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">Saldo akhir: <span class="font-numeric font-semibold">{{ $billing->formatRupiah($report['ending_balance']) }}</span></p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4 border-[#FED7AA] bg-[#FFF7ED]">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#C2410C]">Piutang / Tunggakan</p>
            <p data-countup="{{ $report['total_arrears'] }}" class="kpi-amount mt-1.5 font-bold text-[#EA580C]">{{ $billing->formatRupiah($report['total_arrears']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">Akumulasi semua blok</p>
        </div>
    </div>

    {{-- Chart Row 1: Monthly Cashflow + Cumulative Cash Balance --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 mb-5">
        <section data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Perbandingan Pemasukan vs Pengeluaran (Rp)</h2>
                <p class="text-xs text-[#52606D]">Nominal uang ditampilkan langsung di atas setiap batang grafik.</p>
            </div>
            <div class="relative h-60 sm:h-72 lg:h-80">
                <canvas
                    data-chart="cashflow"
                    data-payload='@json($report['monthly_series'])'
                    aria-label="Grafik pemasukan dan pengeluaran bulanan dalam Rupiah"
                ></canvas>
            </div>
        </section>

        <section data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-5">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Tren Saldo Kas Kumulatif (Rp)</h2>
                <p class="text-xs text-[#52606D]">Pertumbuhan saldo kas bersih dari bulan ke bulan.</p>
            </div>
            <div class="relative h-60 sm:h-72 lg:h-80">
                <canvas
                    data-chart="balance-trend"
                    data-payload='@json($report['monthly_series'])'
                    aria-label="Grafik tren saldo kas kumulatif dalam Rupiah"
                ></canvas>
            </div>
        </section>
    </div>

    {{-- Chart Row 2: Per-Block Collection vs Arrears + Horizontal Expense Breakdown --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 mb-5 sm:mb-6">
        <section data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-6">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Pemasukan Bulan Ini vs Tunggakan per Blok (Rp)</h2>
                <p class="text-xs text-[#52606D]">Menampilkan persentase kepatuhan dan nominal uang per blok.</p>
            </div>
            <div class="relative h-60 sm:h-72">
                <canvas
                    data-chart="block-collection"
                    data-payload='@json($report['block_stats'])'
                    aria-label="Grafik perbandingan pemasukan dan tunggakan per blok"
                ></canvas>
            </div>
        </section>

        <section data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-6">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Rincian Pengeluaran per Kategori (Rp)</h2>
                <p class="text-xs text-[#52606D]">Total nominal rupiah pengeluaran untuk masing-masing pos biaya.</p>
            </div>
            <div class="relative h-60 sm:h-72">
                <canvas
                    data-chart="expense-horizontal"
                    data-payload='@json($report['expense_by_category'])'
                    aria-label="Grafik batang horizontal pengeluaran per kategori dalam Rupiah"
                ></canvas>
            </div>
        </section>
    </div>

    {{-- Monthly Financial Summary Ledger Table --}}
    <section data-reveal class="ledger-card overflow-hidden">
        <div class="border-b border-[#E2ECE7] px-5 py-4 flex items-center justify-between">
            <h2 id="report-table-title" class="text-sm font-bold text-[#0F172A]">Rekapitulasi Buku Kas Bulanan ({{ $report['period_label'] }})</h2>
            <span class="text-xs text-[#52606D]">Semua angka dalam Rupiah (IDR)</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="report-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Periode Bulan</th>
                        <th scope="col" class="text-right">Pemasukan IPL</th>
                        <th scope="col" class="text-right">Pengeluaran Kas</th>
                        <th scope="col" class="text-right">Surplus / Defisit</th>
                        <th scope="col" class="text-right">Saldo Kas Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['monthly_series']['rows'] as $row)
                        <tr>
                            <th scope="row" class="font-semibold text-[#0F172A]">{{ $row['label'] }}</th>
                            <td data-label="Pemasukan IPL" class="text-right font-numeric font-semibold text-[#047857]">
                                {{ $billing->formatRupiah($row['income']) }}
                            </td>
                            <td data-label="Pengeluaran Kas" class="text-right font-numeric font-semibold text-[#EA580C]">
                                {{ $billing->formatRupiah($row['expense']) }}
                            </td>
                            <td data-label="Surplus / Defisit" class="text-right font-numeric font-bold {{ $row['surplus'] >= 0 ? 'text-[#059669]' : 'text-[#DC2626]' }}">
                                {{ $row['surplus'] >= 0 ? '+' : '' }}{{ $billing->formatRupiah($row['surplus']) }}
                            </td>
                            <td data-label="Saldo Kas Akhir" class="text-right font-numeric font-bold text-[#0F172A]">
                                {{ $billing->formatRupiah($row['balance']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#ECFDF5] font-bold">
                        <th scope="row" class="px-4 py-3 text-left text-xs uppercase tracking-wider text-[#047857]">Total Periode</th>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#047857]">{{ $billing->formatRupiah($report['total_income']) }}</td>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#EA580C]">{{ $billing->formatRupiah($report['total_expense']) }}</td>
                        <td class="px-4 py-3 text-right font-numeric text-sm {{ $report['total_surplus'] >= 0 ? 'text-[#059669]' : 'text-[#DC2626]' }}">
                            {{ $report['total_surplus'] >= 0 ? '+' : '' }}{{ $billing->formatRupiah($report['total_surplus']) }}
                        </td>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#0F172A]">{{ $billing->formatRupiah($report['ending_balance']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection
