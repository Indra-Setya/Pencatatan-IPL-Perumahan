<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            const s = localStorage.getItem('color-scheme');
            if (s === 'light' || s === 'dark') {
                document.querySelector('meta[name="color-scheme"]').content = s;
            }
        } catch {}
    </script>
    <meta name="theme-color" content="#059669">
    <title>Transparansi Kas · {{ $setting->cluster_name }}</title>

    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-[#0F172A] antialiased selection:bg-[#10B981]/20 selection:text-[#047857]">
    <header class="app-header no-print sticky top-0 z-30 border-b border-[#DCE9E2]/90 bg-[#F7FAF9]/92 backdrop-blur-md">
        <div class="mx-auto flex w-full max-w-[1440px] items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                <div class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#059669] to-[#10B981] text-white shadow-sm">
                    <i data-lucide="landmark" class="h-5 w-5" aria-hidden="true"></i>
                </div>
                <div class="min-w-0 leading-tight">
                    <span class="block truncate font-['Fraunces',serif] text-base sm:text-lg font-bold text-[#047857]">{{ $setting->cluster_name }}</span>
                    <span class="block text-[10px] sm:text-[11px] font-semibold uppercase tracking-[0.11em] text-[#52606D]">Portal Transparansi Kas Warga</span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    data-theme-toggle
                    title="Ganti Mode Terang / Gelap"
                    class="theme-toggle-btn inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#DCE9E2] bg-white text-[#475569] shadow-2xs hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                >
                    <span class="theme-icon-to-dark inline-flex items-center justify-center">
                        <i data-lucide="moon" class="h-4 w-4" aria-hidden="true"></i>
                        <span class="sr-only">Aktifkan mode gelap</span>
                    </span>
                    <span class="theme-icon-to-light inline-flex items-center justify-center">
                        <i data-lucide="sun" class="h-4 w-4" aria-hidden="true"></i>
                        <span class="sr-only">Aktifkan mode terang</span>
                    </span>
                </button>
                <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-1 text-xs font-bold text-[#047857]">
                    <i data-lucide="globe" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    Mode Baca Saja
                </span>
                <button
                    type="button"
                    data-print-page
                    class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl bg-[#059669] px-3.5 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="printer" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Cetak</span>
                </button>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-[1440px] px-3.5 py-6 sm:px-6 lg:px-8 space-y-6">
        {{-- Top Banner & Period Filter --}}
        <section class="treasury-hero p-5 sm:p-7 text-white">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        Laporan Transparansi Kas IPL
                    </span>
                    <h1 class="mt-2 font-['Fraunces',serif] text-2xl sm:text-3xl font-bold text-white">
                        {{ $setting->cluster_name }} · {{ $official['month_label'] }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-white/90">
                        Kepatuhan IPL bulan ini: <strong class="font-numeric">{{ $paidCount }}/{{ $totalUnits }} Unit ({{ $complianceRate }}%)</strong> · Saldo akhir periode: <strong class="font-numeric">{{ $billing->formatRupiah($official['closing_total']) }}</strong>.
                    </p>
                </div>

                <form action="{{ route('public.transparency', $setting->public_token) }}" method="GET" data-auto-filter class="no-print grid grid-cols-2 sm:flex w-full sm:w-auto items-center gap-2">
                    <label for="pub-month" class="sr-only">Bulan</label>
                    <select id="pub-month" name="month" class="field-select field-select--compact !w-full sm:!w-auto font-semibold text-[#0F172A]">
                        @foreach ($official['month_options'] as $optYm => $optLabel)
                            <option value="{{ $optYm }}" @selected($official['month'] === $optYm)>{{ $optLabel }}</option>
                        @endforeach
                    </select>
                    <label for="pub-block" class="sr-only">Blok</label>
                    <select id="pub-block" name="block" class="field-select field-select--compact !w-full sm:!w-auto font-semibold text-[#0F172A]">
                        <option value="">Semua Blok</option>
                        @foreach ($blocks as $block)
                            <option value="{{ $block }}" @selected($selectedBlock === $block)>{{ $block }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </section>

        {{-- 4 Cash Summary Cards --}}
        <section aria-label="Ringkasan kas periode" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="ledger-card p-4 sm:p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">A. Sisa Saldo</p>
                <p class="kpi-amount mt-1.5 font-bold text-[#0F172A]">{{ $billing->formatRupiah($official['opening_total']) }}</p>
                <p class="mt-1 text-xs text-[#64748B]">Tunai {{ $billing->formatRupiah($official['opening_cash']) }} · Bank {{ $billing->formatRupiah($official['opening_bank']) }}</p>
            </div>
            <div class="ledger-card p-4 sm:p-5 border-[#A7F3D0] bg-[#ECFDF5]/60">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#047857]">B. Pemasukan IPL</p>
                <p class="kpi-amount mt-1.5 font-bold text-[#047857]">+{{ $billing->formatRupiah($official['income_total']) }}</p>
                <p class="mt-1 text-xs text-[#047857]/80">{{ $official['income_count'] }} transaksi tercatat</p>
            </div>
            <div class="ledger-card p-4 sm:p-5 border-[#FED7AA] bg-[#FFF7ED]/70">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">C. Pengeluaran Kas</p>
                <p class="kpi-amount mt-1.5 font-bold text-[#EA580C]">-{{ $billing->formatRupiah($official['expense_total']) }}</p>
                <p class="mt-1 text-xs text-[#9A3412]/80">Rutin {{ $billing->formatRupiah($official['routine_total']) }} · Non-Rutin {{ $billing->formatRupiah($official['non_routine_total']) }}</p>
            </div>
            <div class="ledger-card p-4 sm:p-5 border-[#059669] bg-[#047857] text-white">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#D1FAE5]">D. Saldo Akhir</p>
                <p class="kpi-amount mt-1.5 font-extrabold text-white">{{ $billing->formatRupiah($official['closing_total']) }}</p>
                <p class="mt-1 text-xs text-white/85">Tunai {{ $billing->formatRupiah($official['closing_cash']) }} · Bank {{ $billing->formatRupiah($official['closing_bank']) }}</p>
            </div>
        </section>

        {{-- Two-Column Main Content on Desktop: Left = Cash Statement, Right = Unit Status Roster --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Official Monthly Cash Breakdown --}}
            <section class="ledger-card p-4 sm:p-6 xl:col-span-7">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Rincian Kas Bulan {{ $official['month_label'] }}</h2>
                    <p class="text-xs text-[#52606D]">Pemasukan &amp; rincian pengeluaran operasional (Rutin dan Non-Rutin).</p>
                </div>

                <div tabindex="0" role="region" aria-label="Tabel rincian kas bulanan" class="overflow-x-auto">
                    <table class="official-report-table w-full border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="border-y border-[#CBD8D2] bg-[#F2F8F5] text-left text-[11px] font-bold uppercase tracking-wider text-[#334155]">
                                <th scope="col" class="w-12 px-2 py-2.5">Kode</th>
                                <th scope="col" class="px-2 py-2.5">Uraian</th>
                                <th scope="col" class="px-2 py-2.5 text-right">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEF4F1]">
                            <tr class="bg-[#F8FBF9] font-bold">
                                <td class="px-2 py-2 font-numeric text-[#047857]">A</td>
                                <td class="px-2 py-2">Sisa Saldo (s/d {{ $official['prev_month_label'] }})</td>
                                <td class="px-2 py-2 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah($official['opening_total']) }}</td>
                            </tr>
                            <tr class="bg-[#ECFDF5]/60 font-bold">
                                <td class="px-2 py-2 font-numeric text-[#047857]">B</td>
                                <td class="px-2 py-2">Pemasukan IPL ({{ $official['income_count'] }} transaksi: Tunai {{ $billing->formatRupiah($official['income_cash']) }} · Bank {{ $billing->formatRupiah($official['income_bank']) }})</td>
                                <td class="px-2 py-2 text-right font-numeric text-[#047857]">+{{ $billing->formatRupiah($official['income_total']) }}</td>
                            </tr>
                            <tr class="bg-[#FFF7ED] font-bold">
                                <td class="px-2 py-2 font-numeric text-[#C2410C]">C.1</td>
                                <td colspan="2" class="px-2 py-2 text-xs uppercase tracking-wider text-[#C2410C]">Pengeluaran Rutin</td>
                            </tr>
                            @forelse ($official['routine_expenses'] as $idx => $exp)
                                <tr>
                                    <td class="px-2 py-1.5 font-numeric text-[11px] text-[#64748B]">{{ $idx + 1 }}</td>
                                    <td class="px-2 py-1.5">
                                        <span class="font-medium text-[#0F172A]">{{ $exp->title }}</span>
                                        <span class="block text-[11px] text-[#64748B]">{{ $exp->spent_at->format('d/m/Y') }} · {{ $exp->category->name }}</span>
                                    </td>
                                    <td class="px-2 py-1.5 text-right font-numeric text-[#334155]">{{ $billing->formatRupiah($exp->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-2 py-2"></td>
                                    <td colspan="2" class="px-2 py-2 text-xs italic text-[#64748B]">Tidak ada pengeluaran rutin bulan ini.</td>
                                </tr>
                            @endforelse
                            <tr class="bg-[#FFF7ED] font-bold">
                                <td class="px-2 py-2 font-numeric text-[#C2410C]">C.2</td>
                                <td colspan="2" class="px-2 py-2 text-xs uppercase tracking-wider text-[#C2410C]">Pengeluaran Non-Rutin / Insidental</td>
                            </tr>
                            @forelse ($official['non_routine_expenses'] as $idx => $exp)
                                <tr>
                                    <td class="px-2 py-1.5 font-numeric text-[11px] text-[#64748B]">{{ $idx + 1 }}</td>
                                    <td class="px-2 py-1.5">
                                        <span class="font-medium text-[#0F172A]">{{ $exp->title }}</span>
                                        <span class="block text-[11px] text-[#64748B]">{{ $exp->spent_at->format('d/m/Y') }} · {{ $exp->category->name }}</span>
                                    </td>
                                    <td class="px-2 py-1.5 text-right font-numeric text-[#334155]">{{ $billing->formatRupiah($exp->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-2 py-2"></td>
                                    <td colspan="2" class="px-2 py-2 text-xs italic text-[#64748B]">Tidak ada pengeluaran non-rutin bulan ini.</td>
                                </tr>
                            @endforelse
                            <tr class="bg-[#FFEDD5] font-bold">
                                <td class="px-2 py-2.5 font-numeric text-[#9A3412]">C</td>
                                <td class="px-2 py-2.5 text-xs uppercase tracking-wider text-[#9A3412]">Total Pengeluaran Bulan Ini</td>
                                <td class="px-2 py-2.5 text-right font-numeric text-[#C2410C]">-{{ $billing->formatRupiah($official['expense_total']) }}</td>
                            </tr>
                            <tr class="border-y-2 border-[#047857] bg-[#ECFDF5] font-extrabold">
                                <td class="px-2 py-3 font-numeric text-[#047857]">D</td>
                                <td class="px-2 py-3 text-xs sm:text-sm uppercase tracking-wider text-[#047857]">Saldo Akhir Kas (A + B − C)</td>
                                <td class="px-2 py-3 text-right font-numeric text-[#047857]">{{ $billing->formatRupiah($official['closing_total']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Public Unit Payment Status Roster (Privacy-safe: NO phone numbers or private notes) --}}
            <section class="ledger-card overflow-hidden xl:col-span-5 flex flex-col">
                <div class="border-b border-[#E2ECE7] px-5 py-4 flex items-center justify-between gap-2">
                    <div>
                        <h2 id="public-units-title" class="text-base font-bold text-[#0F172A]">Status Kelunasan per Unit</h2>
                        <p class="text-xs text-[#52606D]">Data kontak &amp; catatan pribadi disembunyikan demi privasi warga.</p>
                    </div>
                    <span class="shrink-0 font-numeric text-xs font-bold text-[#047857]">{{ $units->count() }} unit</span>
                </div>

                <div tabindex="0" role="region" aria-labelledby="public-units-title" class="overflow-y-auto max-h-[600px]">
                    <table class="ledger-table w-full text-xs sm:text-sm">
                        <thead>
                            <tr>
                                <th scope="col">Kode Unit</th>
                                <th scope="col">Terakhir Bayar</th>
                                <th scope="col" class="text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($units as $item)
                                <tr>
                                    <th scope="row" class="text-left">
                                        <span class="inline-flex rounded-md bg-[#059669] px-2 py-0.5 font-numeric text-xs font-bold text-white">
                                            {{ $item['resident']->unit_code }}
                                        </span>
                                        <span class="ml-1.5 text-xs text-[#64748B]">{{ $item['resident']->block }}</span>
                                    </th>
                                    <td class="font-numeric text-xs text-[#334155]">
                                        {{ $item['effective_last_paid_label'] }}
                                    </td>
                                    <td class="text-right">
                                        @if ($item['unpaid_count'] === 0)
                                            <span class="inline-flex rounded-full bg-[#D1FAE5] px-2.5 py-0.5 text-[11px] font-bold text-[#047857]">Lunas</span>
                                        @elseif ($item['overdue_past_count'] === 0)
                                            <span class="inline-flex rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-bold text-[#B45309]">Belum Bln Ini</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-[#FFEDD5] px-2.5 py-0.5 font-numeric text-[11px] font-bold text-[#C2410C]">
                                                {{ $item['unpaid_count'] }} bln belum
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-10 text-center text-sm text-[#52606D]">Belum ada data unit terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <footer class="no-print mt-8 border-t border-[#DCE9E2] py-5 text-center text-xs text-[#64748B]">
        Portal Transparansi Resmi <strong>{{ $setting->cluster_name }}</strong> · Didukung oleh <strong>LokaIPL</strong>
    </footer>
</body>
</html>
