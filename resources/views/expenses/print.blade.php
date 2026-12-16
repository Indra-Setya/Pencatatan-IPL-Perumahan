@extends('layouts.app')

@section('title', 'Cetak Daftar Pengeluaran Kas · LokaIPL')

@section('content')
    {{-- Top Control Bar (Hidden on Print) --}}
    <div class="no-print mb-5 flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('expenses.index', request()->query()) }}"
                class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
            >
                <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                <span>Kembali ke Pengeluaran</span>
            </a>
            <span class="inline-flex items-center gap-1.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-3 py-2 text-xs font-semibold text-[#C2410C]">
                <i data-lucide="list-checks" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>{{ number_format($summary['count'], 0, ',', '.') }} pengeluaran siap cetak</span>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label for="toggle-expense-manual-check" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#DCE9E2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] shadow-2xs cursor-pointer select-none hover:bg-[#F8FBF9]">
                <input
                    type="checkbox"
                    id="toggle-expense-manual-check"
                    data-print-toggle-class="hide-manual-check"
                    data-print-toggle-host="#expense-print-sheet"
                    checked
                    class="h-4 w-4 rounded accent-[#EA580C]"
                >
                <span>Kolom Cek Manual (☐)</span>
            </label>
            <label for="toggle-expense-signature" class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#DCE9E2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] shadow-2xs cursor-pointer select-none hover:bg-[#F8FBF9]">
                <input
                    type="checkbox"
                    id="toggle-expense-signature"
                    data-print-toggle-target="#expense-print-signature"
                    checked
                    class="h-4 w-4 rounded accent-[#EA580C]"
                >
                <span>Baris Paraf &amp; Catatan</span>
            </label>
            <button
                type="button"
                data-print-page
                class="flex-1 sm:flex-none inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-[#EA580C] px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-[#C2410C] cursor-pointer"
            >
                <i data-lucide="printer" class="h-4 w-4 shrink-0 text-[#FFEDD5]" aria-hidden="true"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    {{-- Standalone Printable Expense Control Sheet --}}
    <article id="expense-print-sheet" class="mx-auto max-w-5xl rounded-2xl border border-[#DCE9E2] bg-white p-4 sm:p-8 shadow-sm print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">
        <header class="border-b-2 border-[#C2410C] pb-3.5 print:pb-2.5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between print:flex-row print:items-end print:justify-between">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#EA580C]">Daftar Kontrol Manual · Pengeluaran Kas</p>
                <h1 class="mt-0.5 font-['Fraunces',serif] text-xl sm:text-2xl print:text-lg font-bold text-[#0F172A]">
                    Daftar Pengeluaran Kas — {{ $setting->cluster_name }}
                </h1>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] print:text-[9px]">
                    @forelse ($filterBadges as $badge)
                        <span class="rounded-md border border-[#FED7AA] bg-[#FFF7ED] px-2 py-0.5 font-semibold text-[#C2410C]">{{ $badge }}</span>
                    @empty
                        <span class="rounded-md border border-[#E2ECE7] bg-[#F8FBF9] px-2 py-0.5 font-semibold text-[#52606D]">Semua Bulan &amp; Kategori (Tanpa Filter)</span>
                    @endforelse
                </div>
            </div>
            <div class="text-left sm:text-right print:text-right text-[11px] print:text-[9px] text-[#52606D] shrink-0">
                <p class="font-semibold text-[#0F172A]">Dicetak: <span class="font-numeric">{{ now()->format('d/m/Y H:i') }}</span></p>
                <p>Dokumen rekonsiliasi manual kas keluar</p>
            </div>
        </header>

        {{-- Reconciliation Summary Strip --}}
        <section aria-label="Ringkasan pengeluaran untuk kontrol manual" class="mt-4 print:mt-2.5 grid grid-cols-2 sm:grid-cols-4 print:grid-cols-4 gap-2.5 print:gap-2">
            <div class="rounded-xl print:rounded-lg border border-[#EA580C] bg-[#C2410C] p-3 print:p-2 text-white">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#FFEDD5]">Total Pengeluaran</p>
                <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-extrabold whitespace-nowrap">{{ $billing->formatRupiah($summary['total_amount']) }}</p>
                <p class="mt-0.5 text-[10px] print:text-[8px] text-[#FFEDD5]">{{ number_format($summary['count'], 0, ',', '.') }} catatan keluar</p>
            </div>
            <div class="rounded-xl print:rounded-lg border border-[#FED7AA] bg-[#FFF7ED] p-3 print:p-2">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#C2410C]">Sumber Kas Tunai</p>
                <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-bold text-[#C2410C] whitespace-nowrap">{{ $billing->formatRupiah($summary['cash_total']) }}</p>
                <p class="mt-0.5 text-[10px] print:text-[8px] text-[#9A3412]/80">{{ number_format($summary['cash_count'], 0, ',', '.') }} transaksi tunai</p>
            </div>
            <div class="rounded-xl print:rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] p-3 print:p-2">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#0369A1]">Sumber Rekening Bank</p>
                <p class="mt-1 font-numeric text-sm sm:text-base print:text-xs font-bold text-[#0369A1] whitespace-nowrap">{{ $billing->formatRupiah($summary['bank_total']) }}</p>
                <p class="mt-0.5 text-[10px] print:text-[8px] text-[#0369A1]/80">{{ number_format($summary['bank_count'], 0, ',', '.') }} transaksi non-tunai</p>
            </div>
            <div class="rounded-xl print:rounded-lg border border-[#E2ECE7] bg-[#F8FBF9] p-3 print:p-2">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#52606D]">Rutin vs Non-Rutin</p>
                <p class="mt-1 font-numeric text-[11px] print:text-[8.5px] font-bold text-[#0F172A]">Rutin: {{ $billing->formatRupiah($summary['routine_total']) }} ({{ $summary['routine_count'] }})</p>
                <p class="mt-0.5 font-numeric text-[11px] print:text-[8.5px] font-semibold text-[#C2410C]">Non-Rutin: {{ $billing->formatRupiah($summary['non_routine_total']) }} ({{ $summary['non_routine_count'] }})</p>
            </div>
        </section>

        {{-- Compact Category Subtotal Strip (for quick manual cross-check) --}}
        @if ($categoryBreakdown->count() > 1)
            <section aria-label="Rekap pengeluaran per kategori" class="mt-3 print:mt-2 rounded-xl print:rounded-lg border border-[#E2ECE7] bg-[#FAFDFB] px-3 py-2 print:px-2.5 print:py-1.5">
                <p class="text-[10px] print:text-[8px] font-bold uppercase tracking-wider text-[#52606D] mb-1.5 print:mb-1">Rekap per Kategori</p>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11px] print:text-[8.5px]">
                    @foreach ($categoryBreakdown as $cat)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $cat['color'] }}" aria-hidden="true"></span>
                            <span class="font-semibold text-[#334155]">{{ $cat['name'] }}:</span>
                            <strong class="font-numeric text-[#0F172A]">{{ $billing->formatRupiah($cat['total']) }}</strong>
                            <span class="font-numeric text-[#64748B]">({{ $cat['percentage'] }}%)</span>
                        </span>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Full Unpaginated Table for Manual Audit --}}
        <div tabindex="0" role="region" aria-labelledby="expense-print-table-title" class="mt-4 print:mt-3 overflow-x-auto">
            <h2 id="expense-print-table-title" class="sr-only">Tabel lengkap pengeluaran kas untuk kontrol manual</h2>
            <table class="print-ledger-table w-full border-collapse text-xs print:text-[9.5px]">
                <thead>
                    <tr class="border-y-2 border-[#0F172A] bg-[#FFF7ED] text-left text-[10px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#0F172A]">
                        <th scope="col" class="w-8 px-2 py-2 print:py-1.5 text-center">No</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5 whitespace-nowrap">No. Ref</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5 whitespace-nowrap">Tanggal</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Uraian &amp; Penerima / Toko</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Kategori</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5">Metode</th>
                        <th scope="col" class="px-2 py-2 print:py-1.5 text-right whitespace-nowrap">Nominal (Rp)</th>
                        <th scope="col" class="col-manual-check w-10 px-2 py-2 print:py-1.5 text-center">Cek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2ECE7]">
                    @forelse ($expenses as $idx => $expense)
                        <tr class="{{ $idx % 2 === 1 ? 'bg-[#FFFBF7]' : '' }}">
                            <td class="px-2 py-1.5 print:py-1 text-center font-numeric text-[#64748B]">{{ $idx + 1 }}</td>
                            <th scope="row" class="px-2 py-1.5 print:py-1 text-left font-numeric font-semibold text-[#52606D] whitespace-nowrap">
                                {{ $expense->reference_number }}
                            </th>
                            <td class="px-2 py-1.5 print:py-1 font-numeric text-[#334155] whitespace-nowrap">{{ $expense->spent_at->format('d/m/Y') }}</td>
                            <td class="px-2 py-1.5 print:py-1">
                                <span class="font-semibold text-[#0F172A]">{{ $expense->title }}</span>
                                @if ($expense->vendor || $expense->notes)
                                    <span class="block text-[10px] print:text-[8px] text-[#64748B]">
                                        {{ $expense->vendor }}{{ $expense->vendor && $expense->notes ? ' · ' : '' }}{{ $expense->notes }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-2 py-1.5 print:py-1 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 text-[#334155]">
                                    <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $expense->category?->color ?? '#64748B' }}" aria-hidden="true"></span>
                                    <span>{{ $expense->category?->name ?? '-' }}</span>
                                </span>
                                <span class="block text-[9.5px] print:text-[7.5px] text-[#64748B]">
                                    {{ ($expense->category?->group_type ?? 'rutin') === 'non_rutin' ? 'Non-Rutin' : 'Rutin' }}
                                </span>
                            </td>
                            <td class="px-2 py-1.5 print:py-1 text-[#334155] whitespace-nowrap">{{ $expense->payment_method }}</td>
                            <td class="px-2 py-1.5 print:py-1 text-right font-numeric font-bold text-[#C2410C] whitespace-nowrap">
                                {{ $billing->formatRupiah($expense->amount) }}
                            </td>
                            <td class="col-manual-check px-2 py-1.5 print:py-1 text-center">
                                <span class="manual-check-box" aria-hidden="true"></span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-xs text-[#64748B]">
                                Tidak ada data pengeluaran kas yang sesuai filter untuk dicetak.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($expenses->isNotEmpty())
                    <tfoot>
                        <tr class="border-y-2 border-[#C2410C] bg-[#FFEDD5] font-extrabold text-[#9A3412]">
                            <td colspan="6" class="px-2 py-2 print:py-1.5 text-right text-[11px] print:text-[9px] uppercase tracking-wider">
                                Grand Total ({{ number_format($summary['count'], 0, ',', '.') }} Pengeluaran)
                            </td>
                            <td class="px-2 py-2 print:py-1.5 text-right font-numeric text-xs print:text-[10px] whitespace-nowrap">
                                {{ $billing->formatRupiah($summary['total_amount']) }}
                            </td>
                            <td class="col-manual-check px-2 py-2 print:py-1.5 text-center">
                                <span class="manual-check-box" aria-hidden="true"></span>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- Manual Check Notes & Signatures --}}
        <footer id="expense-print-signature" class="mt-6 print:mt-4 break-inside-avoid">
            <div class="rounded-xl print:rounded-lg border border-dashed border-[#FED7AA] bg-[#FFFBF7] px-3.5 py-2.5 print:px-3 print:py-2">
                <p class="text-[10px] print:text-[8.5px] font-bold uppercase tracking-wider text-[#9A3412]">Catatan Pemeriksaan / Verifikasi Nota Pengeluaran:</p>
                <div class="mt-4 border-b border-dotted border-[#94A3B8]"></div>
                <div class="mt-4 border-b border-dotted border-[#94A3B8]"></div>
            </div>

            <div class="mt-5 print:mt-4 grid grid-cols-1 gap-6 sm:grid-cols-3 print:grid-cols-3 text-center">
                <div>
                    <p class="text-[11px] print:text-[9px] text-[#52606D]">Dicatat oleh,</p>
                    <p class="text-[11px] print:text-[9px] font-bold uppercase tracking-wider text-[#0F172A]">{{ $setting->admin_title ?: 'Admin IPL' }}</p>
                    <div class="mx-auto mt-12 print:mt-10 mb-1.5 w-36 border-b border-[#64748B]"></div>
                    <p class="text-xs print:text-[9.5px] font-bold text-[#0F172A]">{{ $setting->admin_name ?: ($setting->admin_title ?: 'Admin IPL') }}</p>
                </div>
                <div>
                    <p class="text-[11px] print:text-[9px] text-[#52606D]">Diperiksa / Dikontrol oleh,</p>
                    <p class="text-[11px] print:text-[9px] font-bold uppercase tracking-wider text-[#0F172A]">{{ $setting->chairman_rt1_title ?: 'Ketua RT 001' }}</p>
                    <div class="mx-auto mt-12 print:mt-10 mb-1.5 w-36 border-b border-[#64748B]"></div>
                    <p class="text-xs print:text-[9.5px] font-bold text-[#0F172A]">{{ $setting->chairman_rt1_name ?: ($setting->chairman_rt1_title ?: 'Ketua RT 001') }}</p>
                </div>
                <div>
                    <p class="text-[11px] print:text-[9px] text-[#52606D]">Mengetahui,</p>
                    <p class="text-[11px] print:text-[9px] font-bold uppercase tracking-wider text-[#0F172A]">{{ $setting->chairman_rt2_title ?: 'Ketua RT 002' }}</p>
                    <div class="mx-auto mt-12 print:mt-10 mb-1.5 w-36 border-b border-[#64748B]"></div>
                    <p class="text-xs print:text-[9.5px] font-bold text-[#0F172A]">{{ $setting->chairman_rt2_name ?: ($setting->chairman_rt2_title ?: 'Ketua RT 002') }}</p>
                </div>
            </div>

            <p class="mt-5 print:mt-3 border-t border-[#E2ECE7] pt-2 text-center text-[10px] print:text-[8px] text-[#64748B]">
                Daftar Kontrol Manual Pengeluaran Kas · <strong>LokaIPL</strong> · {{ $setting->cluster_name }}
            </p>
        </footer>
    </article>
@endsection
