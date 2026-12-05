@extends('layouts.app')

@section('title', 'Matriks Rekap IPL '.$matrix['year'].' · LokaIPL')

@section('content')
    <div class="mb-5 sm:mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.14em] text-[#059669]">Papan Kontrol Tahunan</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Matriks Rekap IPL Tahun {{ $matrix['year'] }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-[#52606D]">
                Pantau status lunas seluruh unit selama 12 bulan dalam satu layar. Klik ikon <strong class="text-[#EA580C]">Belum</strong> untuk langsung mencatat pembayaran.
            </p>
        </div>

        <div class="no-print flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center w-full xl:w-auto">
            <form action="{{ route('reports.matrix') }}" method="GET" class="grid grid-cols-12 sm:flex items-center gap-2 w-full sm:w-auto">
                <label for="mat-year" class="sr-only">Tahun</label>
                <select id="mat-year" name="year" class="col-span-4 sm:w-auto field-select field-select--compact !w-full sm:!w-auto font-numeric font-bold">
                    @foreach ($years as $yr)
                        <option value="{{ $yr }}" @selected($matrix['year'] === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <label for="mat-block" class="sr-only">Blok</label>
                <select id="mat-block" name="block" class="col-span-5 sm:w-auto field-select field-select--compact !w-full sm:!w-auto font-semibold">
                    <option value="">Semua Blok</option>
                    @foreach ($blocks as $block)
                        <option value="{{ $block }}" @selected($matrix['block'] === $block)>{{ $block }}</option>
                    @endforeach
                </select>
                <button type="submit" class="col-span-3 sm:w-auto min-h-[38px] rounded-xl bg-[#059669] px-3 py-2 text-xs font-semibold text-white hover:bg-[#047857] cursor-pointer">
                    Tampil
                </button>
            </form>

            <div class="grid grid-cols-3 sm:flex items-center gap-2 w-full sm:w-auto">
                <a
                    href="{{ route('reports.index') }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9]"
                >
                    <i data-lucide="arrow-left" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>Laporan</span>
                </a>
                <a
                    href="{{ route('reports.matrix-csv', ['year' => $matrix['year'], 'block' => $matrix['block']]) }}"
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3 py-2 text-xs font-semibold text-[#047857] hover:bg-[#D1FAE5]"
                >
                    <i data-lucide="download" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                    <span>CSV</span>
                </a>
                <button
                    type="button"
                    data-print-page
                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-3 py-2 text-xs font-semibold text-white hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="printer" class="h-3.5 w-3.5 shrink-0 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Cetak</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="mb-5 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div data-reveal class="ledger-card p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#52606D]">Unit Aktif Ditampilkan</p>
            <p class="kpi-amount mt-1 font-bold text-[#0F172A]">{{ $matrix['total_units'] }} <span class="text-xs font-sans font-medium text-[#52606D]">unit</span></p>
        </div>
        <div data-reveal class="ledger-card p-4 border-[#A7F3D0] bg-[#ECFDF5]/60">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#047857]">Bulan Terbayar ({{ $matrix['year'] }})</p>
            <p class="kpi-amount mt-1 font-bold text-[#047857]">{{ number_format($matrix['total_paid_cells'], 0, ',', '.') }} <span class="text-xs font-sans font-medium text-[#047857]/80">bulan lunas</span></p>
        </div>
        <div data-reveal class="ledger-card p-4 border-[#FED7AA] bg-[#FFF7ED]/70">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">Bulan Belum Bayar ({{ $matrix['year'] }})</p>
            <p class="kpi-amount mt-1 font-bold text-[#EA580C]">{{ number_format($matrix['total_unpaid_cells'], 0, ',', '.') }} <span class="text-xs font-sans font-medium text-[#C2410C]/80">bulan tertunggak</span></p>
        </div>
    </div>

    {{-- Legend --}}
    <div class="mb-3 flex flex-wrap items-center gap-3 text-xs text-[#475569]">
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#059669] text-white font-bold text-[10px]">✓</span>
            <span>Lunas (klik untuk kwitansi)</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#D1FAE5] text-[#047857] font-bold text-[10px]">✓</span>
            <span>Lunas (Sinkron Awal)</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#FFEDD5] text-[#C2410C] font-bold text-[10px]">!</span>
            <span>Belum Bayar (klik untuk bayar)</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-[#F1F5F9] text-[#94A3B8] font-bold text-[10px]">—</span>
            <span>Belum Mulai / Akan Datang</span>
        </span>
    </div>

    {{-- 12-Month Matrix Table (Horizontally scrollable on narrow screens with sticky first column) --}}
    <section data-reveal class="ledger-card overflow-hidden">
        <div class="border-b border-[#E2ECE7] px-5 py-3.5 flex items-center justify-between gap-2">
            <h2 id="matrix-table-title" class="text-sm font-bold text-[#0F172A]">
                {{ $setting->cluster_name }} · Rekap Pembayaran IPL {{ $matrix['year'] }}
            </h2>
            <span class="text-xs text-[#64748B]">Geser tabel ke kanan jika di HP</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="matrix-table-title" class="overflow-x-auto">
            <table class="ledger-table w-full text-xs">
                <thead>
                    <tr>
                        <th scope="col" class="sticky left-0 z-10 bg-[#F2F8F5] min-w-[165px] border-r border-[#DCE9E2]">Unit &amp; Warga</th>
                        @foreach ($matrix['months'] as $m)
                            <th scope="col" class="text-center px-2 min-w-[56px]">{{ $m['short'] }}</th>
                        @endforeach
                        <th scope="col" class="text-right min-w-[84px]">Ringkasan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($matrix['rows'] as $row)
                        @php $res = $row['resident']; @endphp
                        <tr>
                            <th scope="row" class="sticky left-0 z-10 bg-white border-r border-[#EEF4F1] text-left">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex shrink-0 rounded-md bg-[#059669] px-1.5 py-0.5 font-numeric text-[11px] font-bold text-white">
                                        {{ $res->unit_code }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate max-w-[120px] sm:max-w-[170px] font-semibold text-[#0F172A]">{{ $res->name }}</p>
                                        <p class="text-[10px] text-[#64748B]">{{ $res->block }}</p>
                                    </div>
                                </div>
                            </th>

                            @foreach ($matrix['months'] as $m)
                                @php $cell = $row['cells'][$m['ym']]; @endphp
                                <td class="text-center !px-1.5">
                                    @if ($cell['status'] === 'lunas' && $cell['payment_id'])
                                        <a
                                            href="{{ route('payments.receipt', $cell['payment_id']) }}"
                                            title="Lunas {{ $m['long'] }} {{ $matrix['year'] }} · Klik lihat kwitansi {{ $cell['receipt_number'] }}"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#059669] text-white font-bold shadow-2xs hover:bg-[#047857]"
                                            aria-label="{{ $res->unit_code }} {{ $m['long'] }} lunas"
                                        >
                                            ✓
                                        </a>
                                    @elseif ($cell['status'] === 'lunas_awal')
                                        <span
                                            title="Lunas (Sinkron Awal) · {{ $m['long'] }} {{ $matrix['year'] }}"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#D1FAE5] text-[#047857] font-bold"
                                        >
                                            ✓
                                        </span>
                                    @elseif ($cell['status'] === 'belum_bayar')
                                        <button
                                            type="button"
                                            data-open-dialog="modal-payment"
                                            data-resident-id="{{ $res->id }}"
                                            data-start-month="{{ $m['ym'] }}"
                                            data-fee="{{ $res->monthly_fee }}"
                                            data-months-count="1"
                                            title="Belum bayar {{ $m['long'] }} {{ $matrix['year'] }} · Klik catat bayar"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-[#FDBA74] bg-[#FFEDD5] text-[#C2410C] font-extrabold hover:bg-[#FED7AA] cursor-pointer"
                                            aria-label="Catat bayar {{ $res->unit_code }} {{ $m['long'] }}"
                                        >
                                            !
                                        </button>
                                    @else
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-[#CBD5E1]" aria-label="Belum berjalan">—</span>
                                    @endif
                                </td>
                            @endforeach

                            <td class="text-right whitespace-nowrap">
                                @if ($row['unpaid_count'] === 0)
                                    <span class="inline-flex rounded-full bg-[#D1FAE5] px-2 py-0.5 text-[11px] font-bold text-[#047857]">Lunas</span>
                                @else
                                    <span class="inline-flex rounded-full bg-[#FFEDD5] px-2 py-0.5 font-numeric text-[11px] font-bold text-[#C2410C]">
                                        -{{ $row['unpaid_count'] }} bln
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="py-12 text-center text-sm text-[#52606D]">
                                Belum ada unit warga aktif untuk ditampilkan pada matriks ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($matrix['rows']) > 0)
                    <tfoot>
                        <tr class="bg-[#ECFDF5] font-bold border-t border-[#A7F3D0]">
                            <th scope="row" class="sticky left-0 z-10 bg-[#ECFDF5] border-r border-[#A7F3D0] px-3 py-3 text-left text-[11px] uppercase tracking-wider text-[#047857]">
                                Total Lunas / Bln
                            </th>
                            @foreach ($matrix['months'] as $m)
                                <td class="px-1.5 py-3 text-center font-numeric text-[11px] text-[#047857]">
                                    {{ $matrix['monthly_paid_counts'][$m['ym']] }}/{{ $matrix['total_units'] }}
                                </td>
                            @endforeach
                            <td class="px-3 py-3 text-right font-numeric text-[11px] text-[#047857]">
                                {{ $matrix['total_paid_cells'] }} bln
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
@endsection
