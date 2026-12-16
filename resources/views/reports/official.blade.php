@extends('layouts.app')

@section('title', 'Laporan Bulanan Resmi '.$official['month_label'].' · LokaIPL')

@section('content')
    {{-- Top Control Bar (Hidden on Print) --}}
    <div class="no-print mb-5 flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
            <a
                href="{{ route('reports.index') }}"
                class="inline-flex min-h-[40px] items-center justify-center sm:justify-start gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
            >
                <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                <span>Kembali ke Grafik</span>
            </a>

            <form action="{{ route('reports.official') }}" method="GET" data-auto-filter class="flex items-center gap-2 w-full sm:w-auto">
                <label for="official-month" class="sr-only">Pilih Bulan Laporan</label>
                <select id="official-month" name="month" class="field-select field-select--compact !w-full sm:!w-auto font-semibold">
                    @foreach ($official['month_options'] as $optYm => $optLabel)
                        <option value="{{ $optYm }}" @selected($official['month'] === $optYm)>{{ $optLabel }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label for="toggle-official-charts" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#DCE9E2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] shadow-2xs cursor-pointer select-none hover:bg-[#F8FBF9]">
                <input
                    type="checkbox"
                    id="toggle-official-charts"
                    checked
                    class="h-4 w-4 rounded accent-[#059669]"
                >
                <span>Sertakan Grafik</span>
            </label>
            <button
                type="button"
                data-print-page
                class="flex-1 sm:flex-none inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
            >
                <i data-lucide="printer" class="h-4 w-4 shrink-0 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    {{-- Formal Printable Monthly Financial Report Sheet --}}
    <article class="mx-auto max-w-4xl rounded-2xl border border-[#DCE9E2] bg-white p-4 sm:p-10 shadow-sm print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">
        {{-- Letterhead --}}
        <header class="border-b-2 border-[#047857] pb-4 sm:pb-5 text-center">
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.16em] text-[#059669]">Laporan Pertanggungjawaban Kas Bulanan</p>
            <h1 class="mt-1 font-['Fraunces',serif] text-xl sm:text-3xl font-bold uppercase tracking-tight text-[#0F172A]">
                {{ $official['setting']->cluster_name }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm font-semibold text-[#334155]">
                Laporan Keuangan Iuran Pengelolaan Lingkungan (IPL) · Periode <span class="text-[#047857]">{{ $official['month_label'] }}</span>
            </p>
        </header>

        {{-- Quick Summary Boxes (Screen & Print Friendly) --}}
        <div class="mt-5 sm:mt-6 grid grid-cols-1 min-[380px]:grid-cols-2 gap-2.5 sm:gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#64748B]">A. Sisa Saldo</p>
                <p class="mt-1 font-numeric text-sm sm:text-base font-bold text-[#0F172A]">{{ $billing->formatRupiah($official['opening_total']) }}</p>
            </div>
            <div class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#047857]">B. Pemasukan</p>
                <p class="mt-1 font-numeric text-sm sm:text-base font-bold text-[#047857]">+{{ $billing->formatRupiah($official['income_total']) }}</p>
            </div>
            <div class="rounded-xl border border-[#FED7AA] bg-[#FFF7ED] p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#C2410C]">C. Pengeluaran</p>
                <p class="mt-1 font-numeric text-sm sm:text-base font-bold text-[#EA580C]">-{{ $billing->formatRupiah($official['expense_total']) }}</p>
            </div>
            <div class="rounded-xl border border-[#059669] bg-[#047857] p-3 text-white">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#D1FAE5]">D. Saldo Akhir</p>
                <p class="mt-1 font-numeric text-sm sm:text-base font-extrabold text-white">{{ $billing->formatRupiah($official['closing_total']) }}</p>
            </div>
        </div>

        {{-- Main Accounting Statement Table --}}
        <div tabindex="0" role="region" aria-label="Tabel laporan keuangan bulanan" class="mt-6 overflow-x-auto">
            <table class="official-report-table w-full border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="border-y-2 border-[#0F172A] bg-[#F1F6F3] text-left text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#0F172A]">
                        <th scope="col" class="w-11 sm:w-16 px-2 sm:px-3 py-2.5">Kode</th>
                        <th scope="col" class="px-2 sm:px-3 py-2.5">Uraian Kas</th>
                        <th scope="col" class="w-28 sm:w-44 px-2 sm:px-3 py-2.5 text-right whitespace-nowrap">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2ECE7]">
                    {{-- SECTION A: SISA SALDO --}}
                    <tr class="bg-[#F8FBF9]">
                        <th scope="row" class="px-3 py-2.5 font-numeric font-bold text-[#047857]">A</th>
                        <td colspan="2" class="px-3 py-2.5 font-bold uppercase tracking-wide text-[#0F172A]">
                            Sisa Saldo (s/d {{ $official['prev_month_label'] }})
                        </td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-numeric text-xs text-[#64748B]">A.1</td>
                        <td class="px-3 py-2 text-[#334155]">Saldo Kas Tunai (Cash)</td>
                        <td class="px-3 py-2 text-right font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['opening_cash']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-numeric text-xs text-[#64748B]">A.2</td>
                        <td class="px-3 py-2 text-[#334155]">{{ $official['setting']->bank_account_label ?: 'Saldo Rekening Bank Kas Cluster' }}</td>
                        <td class="px-3 py-2 text-right font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['opening_bank']) }}</td>
                    </tr>
                    <tr class="bg-[#F4FAF7] font-bold">
                        <td class="px-3 py-2"></td>
                        <td class="px-3 py-2 text-xs uppercase tracking-wider text-[#047857]">Total Sisa Saldo (A)</td>
                        <td class="px-3 py-2 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah($official['opening_total']) }}</td>
                    </tr>

                    {{-- SECTION B: PEMASUKAN BULAN INI --}}
                    <tr class="bg-[#F8FBF9]">
                        <th scope="row" class="px-3 py-2.5 font-numeric font-bold text-[#047857]">B</th>
                        <td colspan="2" class="px-3 py-2.5 font-bold uppercase tracking-wide text-[#0F172A]">
                            Pemasukan IPL Bulan {{ $official['month_label'] }} ({{ $official['income_count'] }} transaksi)
                        </td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-numeric text-xs text-[#64748B]">B.1</td>
                        <td class="px-3 py-2 text-[#334155]">
                            Penerimaan IPL Tunai / Cash
                            <span class="text-xs text-[#64748B]">({{ $official['income_cash_count'] }} transaksi)</span>
                        </td>
                        <td class="px-3 py-2 text-right font-numeric font-semibold text-[#047857]">{{ $billing->formatRupiah($official['income_cash']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-numeric text-xs text-[#64748B]">B.2</td>
                        <td class="px-3 py-2 text-[#334155]">
                            Penerimaan IPL Transfer Bank / VA / QRIS / E-Wallet
                            <span class="text-xs text-[#64748B]">({{ $official['income_bank_count'] }} transaksi)</span>
                        </td>
                        <td class="px-3 py-2 text-right font-numeric font-semibold text-[#047857]">{{ $billing->formatRupiah($official['income_bank']) }}</td>
                    </tr>
                    <tr class="bg-[#ECFDF5] font-bold">
                        <td class="px-3 py-2"></td>
                        <td class="px-3 py-2 text-xs uppercase tracking-wider text-[#047857]">Total Pemasukan Bulan Ini (B)</td>
                        <td class="px-3 py-2 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah($official['income_total']) }}</td>
                    </tr>

                    {{-- SECTION C: PENGELUARAN BULAN INI --}}
                    <tr class="bg-[#FFF7ED]">
                        <th scope="row" class="px-3 py-2.5 font-numeric font-bold text-[#C2410C]">C</th>
                        <td colspan="2" class="px-3 py-2.5 font-bold uppercase tracking-wide text-[#0F172A]">
                            Pengeluaran Kas Bulan {{ $official['month_label'] }}
                        </td>
                    </tr>

                    {{-- C.1 Pengeluaran Rutin --}}
                    <tr class="bg-[#FFFBF7]">
                        <td class="px-3 py-2 font-numeric text-xs font-bold text-[#C2410C]">C.1</td>
                        <td colspan="2" class="px-3 py-2 text-xs font-bold uppercase tracking-wider text-[#C2410C]">Pengeluaran Rutin</td>
                    </tr>
                    @forelse ($official['routine_expenses'] as $idx => $exp)
                        <tr>
                            <td class="px-3 py-1.5 font-numeric text-xs text-[#64748B]">C.1.{{ $idx + 1 }}</td>
                            <td class="px-3 py-1.5 text-[#334155]">
                                <span class="font-medium text-[#0F172A]">{{ $exp->title }}</span>
                                <span class="block text-[11px] text-[#64748B]">
                                    {{ $exp->spent_at->format('d/m/Y') }} · {{ $exp->category->name }} · {{ $exp->payment_method }}{{ $exp->vendor ? ' · '.$exp->vendor : '' }}
                                </span>
                            </td>
                            <td class="px-3 py-1.5 text-right font-numeric text-[#334155]">{{ $billing->formatRupiah($exp->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-2"></td>
                            <td colspan="2" class="px-3 py-2 text-xs italic text-[#64748B]">Tidak ada pengeluaran rutin tercatat pada bulan ini.</td>
                        </tr>
                    @endforelse
                    <tr class="bg-[#FFFBF7] font-semibold">
                        <td class="px-3 py-2"></td>
                        <td class="px-3 py-2 text-xs text-[#9A3412]">Subtotal Pengeluaran Rutin (C.1)</td>
                        <td class="px-3 py-2 text-right font-numeric text-[#C2410C]">{{ $billing->formatRupiah($official['routine_total']) }}</td>
                    </tr>

                    {{-- C.2 Pengeluaran Non-Rutin --}}
                    <tr class="bg-[#FFFBF7]">
                        <td class="px-3 py-2 font-numeric text-xs font-bold text-[#C2410C]">C.2</td>
                        <td colspan="2" class="px-3 py-2 text-xs font-bold uppercase tracking-wider text-[#C2410C]">Pengeluaran Non-Rutin / Insidental</td>
                    </tr>
                    @forelse ($official['non_routine_expenses'] as $idx => $exp)
                        <tr>
                            <td class="px-3 py-1.5 font-numeric text-xs text-[#64748B]">C.2.{{ $idx + 1 }}</td>
                            <td class="px-3 py-1.5 text-[#334155]">
                                <span class="font-medium text-[#0F172A]">{{ $exp->title }}</span>
                                <span class="block text-[11px] text-[#64748B]">
                                    {{ $exp->spent_at->format('d/m/Y') }} · {{ $exp->category->name }} · {{ $exp->payment_method }}{{ $exp->vendor ? ' · '.$exp->vendor : '' }}
                                </span>
                            </td>
                            <td class="px-3 py-1.5 text-right font-numeric text-[#334155]">{{ $billing->formatRupiah($exp->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-2"></td>
                            <td colspan="2" class="px-3 py-2 text-xs italic text-[#64748B]">Tidak ada pengeluaran non-rutin tercatat pada bulan ini.</td>
                        </tr>
                    @endforelse
                    <tr class="bg-[#FFFBF7] font-semibold">
                        <td class="px-3 py-2"></td>
                        <td class="px-3 py-2 text-xs text-[#9A3412]">Subtotal Pengeluaran Non-Rutin (C.2)</td>
                        <td class="px-3 py-2 text-right font-numeric text-[#C2410C]">{{ $billing->formatRupiah($official['non_routine_total']) }}</td>
                    </tr>

                    <tr class="bg-[#FFEDD5] font-bold">
                        <td class="px-3 py-2.5"></td>
                        <td class="px-3 py-2.5 text-xs uppercase tracking-wider text-[#9A3412]">
                            Total Pengeluaran Bulan Ini (C = C.1 + C.2)
                            <span class="block font-normal normal-case text-[11px] text-[#9A3412]/85">
                                Sumber dana: Tunai {{ $billing->formatRupiah($official['expense_cash']) }} · Rekening Bank {{ $billing->formatRupiah($official['expense_bank']) }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-right font-numeric text-[#C2410C]">{{ $billing->formatRupiah($official['expense_total']) }}</td>
                    </tr>

                    @if ($official['internal_transfers']->count() > 0)
                        <tr class="bg-[#F0F9FF]">
                            <th scope="row" class="px-3 py-2 font-numeric font-bold text-[#0369A1]">C.3</th>
                            <td colspan="2" class="px-3 py-2 font-bold uppercase tracking-wide text-[#0369A1]">
                                Mutasi Internal Antar Kas Tunai &amp; Bank (Tidak Mengubah Total Kas)
                            </td>
                        </tr>
                        @foreach ($official['internal_transfers'] as $trf)
                            <tr>
                                <td class="px-3 py-1.5 font-numeric text-xs text-[#64748B]">{{ $trf->transferred_at->format('d/m') }}</td>
                                <td class="px-3 py-1.5 text-[#334155]">
                                    {{ $trf->directionLabel() }}
                                    @if ($trf->notes)
                                        <span class="text-xs text-[#64748B]">— {{ $trf->notes }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-1.5 text-right font-numeric font-semibold text-[#0369A1]">
                                    ⇄ {{ $billing->formatRupiah($trf->amount) }}
                                </td>
                            </tr>
                        @endforeach
                    @endif

                    {{-- SECTION D: SALDO AKHIR BULAN INI --}}
                    <tr class="bg-[#F8FBF9]">
                        <th scope="row" class="px-3 py-2.5 font-numeric font-bold text-[#047857]">D</th>
                        <td colspan="2" class="px-3 py-2.5 font-bold uppercase tracking-wide text-[#0F172A]">
                            Saldo Akhir Bulan {{ $official['month_label'] }} (A + B − C)
                        </td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-numeric text-xs text-[#64748B]">D.1</td>
                        <td class="px-3 py-2 text-[#334155]">Saldo Akhir Kas Tunai (Cash)</td>
                        <td class="px-3 py-2 text-right font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['closing_cash']) }}</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-numeric text-xs text-[#64748B]">D.2</td>
                        <td class="px-3 py-2 text-[#334155]">{{ $official['setting']->bank_account_label ?: 'Saldo Akhir Rekening Bank Kas Cluster' }}</td>
                        <td class="px-3 py-2 text-right font-numeric font-semibold text-[#0F172A]">{{ $billing->formatRupiah($official['closing_bank']) }}</td>
                    </tr>
                    <tr class="border-y-2 border-[#047857] bg-[#ECFDF5] font-extrabold text-base">
                        <td class="px-3 py-3 font-numeric text-[#047857]">TOTAL</td>
                        <td class="px-3 py-3 text-xs sm:text-sm uppercase tracking-wider text-[#047857]">Total Saldo Kas Akhir Bulan Ini (D)</td>
                        <td class="px-3 py-3 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah($official['closing_total']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Executive Summary Charts (Optional via Toggle, Print-Safe 2-Column Block) --}}
        @php
            $alloc = $report['treasury_surplus']['fund_allocation'];
        @endphp
        <section id="official-print-charts" aria-label="Grafik ringkas laporan bulanan" class="mt-6 break-inside-avoid">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 print:grid-cols-2">
                <div class="rounded-xl border border-[#DCE9E2] bg-[#FCFDFC] p-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">Pemasukan &amp; Pengeluaran ({{ $official['month_label'] }})</h2>
                    <p class="mt-0.5 text-[11px] text-[#64748B]">Perbandingan dana masuk, pengeluaran, dan selisih kas bulan laporan.</p>
                    <div class="relative mt-3 h-48">
                        <canvas
                            data-chart="monthly-income-expense"
                            data-eager-chart="1"
                            data-payload='@json($report['income_vs_expense'])'
                            aria-label="Grafik perbandingan pemasukan dan pengeluaran bulan {{ $official['month_label'] }}"
                        ></canvas>
                    </div>
                </div>

                <div class="rounded-xl border border-[#DCE9E2] bg-[#FCFDFC] p-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">Alokasi Saldo &amp; Kelebihan Dana</h2>
                    <p class="mt-0.5 text-[11px] text-[#64748B]">
                        Kelebihan siap perbaikan: <strong class="font-numeric text-[#4D7C0F]">{{ $billing->formatRupiah($alloc['surplus_available']) }}</strong>
                        · Titipan bayar di muka: <strong class="font-numeric text-[#4338CA]">{{ $billing->formatRupiah($alloc['prepaid_liability']) }}</strong>
                    </p>
                    <div class="relative mt-3 h-48">
                        <canvas
                            data-chart="fund-allocation"
                            data-eager-chart="1"
                            data-payload='@json($alloc)'
                            aria-label="Grafik alokasi saldo akhir dan kelebihan dana siap perbaikan"
                        ></canvas>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3-Column Formal Signatures --}}
        <footer class="mt-10 break-inside-avoid">
            <p class="mb-6 text-right text-xs text-[#52606D]">
                {{ $official['setting']->cluster_name }}, <span class="font-numeric">{{ now()->format('d/m/Y') }}</span>
            </p>

            @php
                $sig1Title = $official['setting']->admin_title ?: 'Admin IPL';
                $sig2Title = $official['setting']->chairman_rt1_title ?: 'Ketua RT 001';
                $sig3Title = $official['setting']->chairman_rt2_title ?: 'Ketua RT 002';
            @endphp
            <div class="grid grid-cols-1 gap-8 sm:grid-cols-3 print:grid-cols-3 text-center">
                <div>
                    <p class="text-xs text-[#52606D]">Dibuat oleh,</p>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ $sig1Title }}</p>
                    <div class="mx-auto mt-16 mb-2 w-40 border-b border-[#64748B]"></div>
                    <p class="text-sm font-bold text-[#0F172A]">{{ $official['setting']->admin_name ?: $sig1Title }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#52606D]">Mengetahui,</p>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ $sig2Title }}</p>
                    <div class="mx-auto mt-16 mb-2 w-40 border-b border-[#64748B]"></div>
                    <p class="text-sm font-bold text-[#0F172A]">{{ $official['setting']->chairman_rt1_name ?: $sig2Title }}</p>
                </div>

                <div>
                    <p class="text-xs text-[#52606D]">Mengetahui,</p>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ $sig3Title }}</p>
                    <div class="mx-auto mt-16 mb-2 w-40 border-b border-[#64748B]"></div>
                    <p class="text-sm font-bold text-[#0F172A]">{{ $official['setting']->chairman_rt2_name ?: $sig3Title }}</p>
                </div>
            </div>

            <p class="mt-8 border-t border-[#E2ECE7] pt-3 text-center text-[11px] text-[#64748B]">
                Dokumen ini disusun otomatis dari buku kas digital <strong>LokaIPL</strong> · {{ $official['setting']->cluster_name }}.
            </p>
        </footer>
    </article>
@endsection
