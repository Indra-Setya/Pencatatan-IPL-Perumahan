@extends('layouts.app')

@section('title', 'Laporan Keuangan & Grafik · LokaIPL')

@section('content')
    <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#1B7255]">Analisis Biaya Hunian Pribadi</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Laporan Keuangan &amp; Grafik IPL
            </h1>
            <p class="mt-1 text-sm text-[#5D655E]">
                Periode laporan: <strong>{{ $report['period_label'] }}</strong> · Seluruh grafik menampilkan nominal uang (Rp) secara langsung.
            </p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-2">
            <form action="{{ route('reports.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <label for="rep-range" class="sr-only">Rentang Periode</label>
                <select id="rep-range" name="range" class="field-select field-select--compact font-semibold">
                    <option value="6m" @selected($report['range'] === '6m')>6 Bulan Terakhir</option>
                    <option value="year" @selected($report['range'] === 'year')>1 Tahun Penuh (Jan–Des)</option>
                </select>
                <label for="rep-year" class="sr-only">Tahun</label>
                <select id="rep-year" name="year" class="field-select field-select--compact font-numeric font-bold">
                    @foreach ($years as $yr)
                        <option value="{{ $yr }}" @selected($report['year'] === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#059669] px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#047857] cursor-pointer">
                    Terapkan
                </button>
            </form>

            <a
                href="{{ route('reports.export-csv', ['year' => $report['year'], 'range' => $report['range']]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-semibold text-[#133A2C] hover:bg-[#F5F2EB]"
            >
                <i data-lucide="download" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Export CSV</span>
            </a>
            <button
                type="button"
                data-print-page
                class="inline-flex items-center gap-1.5 rounded-xl border border-[#DCD6C8] bg-white px-3.5 py-2 text-xs font-semibold text-[#39403A] hover:bg-[#F5F2EB] cursor-pointer"
            >
                <i data-lucide="printer" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Cetak</span>
            </button>
        </div>
    </div>

    {{-- Period Summary Metrics --}}
    <div class="mb-5 sm:mb-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Total Bayar IPL</p>
            <p data-countup="{{ $report['total_ipl'] }}" class="kpi-amount mt-1.5 font-bold text-[#047857]">{{ $billing->formatRupiah($report['total_ipl']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">{{ $report['period_label'] }}</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Pengeluaran Lain</p>
            <p data-countup="{{ $report['total_expense'] }}" class="kpi-amount mt-1.5 font-bold text-[#EA580C]">{{ $billing->formatRupiah($report['total_expense']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">Listrik, air, internet, dll.</p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Total Biaya</p>
            <p data-countup="{{ $report['grand_total'] }}" class="kpi-amount mt-1.5 font-bold text-[#0F172A]">{{ $billing->formatRupiah($report['grand_total']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">Rata-rata: <span class="font-numeric font-semibold">{{ $billing->formatRupiah($report['avg_monthly']) }}</span></p>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4 {{ $report['total_arrears'] > 0 ? 'border-[#FED7AA] bg-[#FFF7ED]' : 'border-[#A7F3D0] bg-[#ECFDF5]' }}">
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider {{ $report['total_arrears'] > 0 ? 'text-[#C2410C]' : 'text-[#047857]' }}">Tunggakan IPL</p>
            <p data-countup="{{ $report['total_arrears'] }}" class="kpi-amount mt-1.5 font-bold {{ $report['total_arrears'] > 0 ? 'text-[#EA580C]' : 'text-[#059669]' }}">{{ $billing->formatRupiah($report['total_arrears']) }}</p>
            <p class="mt-1 text-[11px] sm:text-xs text-[#52606D]">{{ $report['unpaid_count'] > 0 ? $report['unpaid_count'].' bulan belum dibayar' : 'Semua IPL lunas' }}</p>
        </div>
    </div>

    {{-- Chart Row 1: Monthly Bar (IPL vs Other Expense) + Monthly Total Trend --}}
    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-12 mb-5">
        <section data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-7">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Pembayaran IPL vs Pengeluaran Rumah per Bulan (Rp)</h2>
                <p class="text-xs text-[#52606D]">Nominal uang tampil langsung di atas setiap batang grafik.</p>
            </div>
            <div class="relative h-60 sm:h-72 lg:h-80">
                <canvas
                    data-chart="monthly-spending"
                    data-payload='@json($report['monthly_series'])'
                    aria-label="Grafik pembayaran IPL dan pengeluaran rumah bulanan dalam Rupiah"
                ></canvas>
            </div>
        </section>

        <section data-reveal class="ledger-card p-4 sm:p-6 lg:col-span-5">
            <div class="mb-3">
                <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Tren Total Biaya Hunian Bulanan (Rp)</h2>
                <p class="text-xs text-[#52606D]">Total gabungan IPL + seluruh pengeluaran rumah tiap bulan.</p>
            </div>
            <div class="relative h-60 sm:h-72 lg:h-80">
                <canvas
                    data-chart="spending-trend"
                    data-payload='@json($report['monthly_series'])'
                    aria-label="Grafik tren total biaya hunian bulanan dalam Rupiah"
                ></canvas>
            </div>
        </section>
    </div>

    {{-- Chart Row 2: Horizontal Category Breakdown with Full Rp --}}
    <section data-reveal class="ledger-card p-4 sm:p-6 mb-5 sm:mb-6">
        <div class="mb-3">
            <h2 class="text-sm sm:text-base font-bold text-[#0F172A]">Rincian Biaya per Kategori — Termasuk IPL (Rp)</h2>
            <p class="text-xs text-[#52606D]">Nominal Rupiah tampil langsung di ujung setiap batang kategori.</p>
        </div>
        <div class="relative h-64 sm:h-72 lg:h-80">
            <canvas
                data-chart="spending-horizontal"
                data-payload='@json($report['spending_by_category'])'
                aria-label="Grafik batang horizontal rincian pengeluaran per kategori dalam Rupiah"
            ></canvas>
        </div>
    </section>

    {{-- Monthly Financial Summary Table --}}
    <section data-reveal class="ledger-card overflow-hidden">
        <div class="border-b border-[#EFECE4] px-5 py-4 flex items-center justify-between">
            <h2 id="report-table-title" class="text-sm font-bold text-[#171B17]">Rekapitulasi Pengeluaran Bulanan ({{ $report['period_label'] }})</h2>
            <span class="text-xs text-[#5D655E]">Semua angka dalam Rupiah (IDR)</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="report-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Periode Bulan</th>
                        <th scope="col" class="text-right">Pembayaran IPL</th>
                        <th scope="col" class="text-right">Pengeluaran Lain</th>
                        <th scope="col" class="text-right">Total Bulanan</th>
                        <th scope="col" class="text-right">Akumulasi Periode</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['monthly_series']['rows'] as $row)
                        <tr>
                            <th scope="row" class="font-semibold text-[#171B17]">{{ $row['label'] }}</th>
                            <td data-label="Pembayaran IPL" class="text-right font-numeric font-semibold text-[#133A2C]">
                                {{ $billing->formatRupiah($row['ipl']) }}
                            </td>
                            <td data-label="Pengeluaran Lain" class="text-right font-numeric font-semibold text-[#C4462D]">
                                {{ $billing->formatRupiah($row['expense']) }}
                            </td>
                            <td data-label="Total Bulanan" class="text-right font-numeric font-bold text-[#171B17]">
                                {{ $billing->formatRupiah($row['total']) }}
                            </td>
                            <td data-label="Akumulasi" class="text-right font-numeric text-[#5D655E]">
                                {{ $billing->formatRupiah($row['cumulative']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#F5F2EB] font-bold">
                        <th scope="row" class="px-4 py-3 text-left text-xs uppercase tracking-wider text-[#133A2C]">Total Periode</th>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#133A2C]">{{ $billing->formatRupiah($report['total_ipl']) }}</td>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#C4462D]">{{ $billing->formatRupiah($report['total_expense']) }}</td>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#171B17]">{{ $billing->formatRupiah($report['grand_total']) }}</td>
                        <td class="px-4 py-3 text-right font-numeric text-sm text-[#5D655E]">{{ $billing->formatRupiah($report['grand_total']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection
