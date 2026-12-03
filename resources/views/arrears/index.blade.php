@extends('layouts.app')

@section('title', 'Tunggakan & Jadwal IPL Saya · LokaIPL')

@section('content')
    @php $profile = $status['profile']; @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#EA580C]">Pengingat &amp; Pengaturan IPL</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Tunggakan &amp; Jadwal IPL Saya
            </h1>
            <p class="mt-1 text-sm text-[#52606D]">
                Tunggakan tahun lama diringkas per <strong>tahun</strong> (misal <span class="font-numeric font-semibold">2023, 2024, 2025</span>), sedangkan tahun berjalan tampil per bulan (<span class="font-numeric font-semibold">Jan 26, Feb 26, ...</span>).
            </p>
        </div>

        @if ($status['unpaid_count'] > 0)
            <button
                type="button"
                data-open-dialog="modal-payment"
                data-start-month="{{ $status['next_payable_month'] }}"
                data-fee="{{ $profile->monthly_fee }}"
                data-months-count="{{ min(12, $status['unpaid_count']) }}"
                class="inline-flex items-center justify-center gap-2 self-start sm:self-auto rounded-xl bg-[#059669] px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-[#059669]/25 hover:bg-[#047857] cursor-pointer"
            >
                <i data-lucide="zap" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                <span>Catat Bayar ({{ $billing->formatRupiah($status['total_arrears']) }})</span>
            </button>
        @endif
    </div>

    {{-- Top Status & Multi-Year Grouped Unpaid List --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 mb-6">
        <section data-reveal class="ledger-card p-5 sm:p-6 lg:col-span-7">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold text-[#0F172A]">Daftar Tagihan &amp; Tunggakan Aktif</h2>
                    <p class="text-xs text-[#52606D]">
                        Terakhir dibayar s/d: <strong>{{ $status['effective_last_paid_label'] }}</strong> · Jatuh tempo setiap tanggal <strong>{{ $profile->due_day }}</strong>
                    </p>
                </div>
                <span data-countup="{{ $status['total_arrears'] }}" class="font-numeric text-lg font-bold {{ $status['total_arrears'] > 0 ? 'text-[#EA580C]' : 'text-[#059669]' }}">
                    {{ $billing->formatRupiah($status['total_arrears']) }}
                </span>
            </div>

            {{-- Compact Multi-Year Pill Strip: e.g. 2023 · 2024 · 2025 · Jan 26 · Feb 26 --}}
            @if (count($status['compact_arrears_badges']) > 0)
                <div class="mb-4 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-3.5 py-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C] mb-1.5">Ringkasan Periode Belum Dibayar</p>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ($status['compact_arrears_badges'] as $badge)
                            <span class="inline-flex items-center rounded-lg px-2.5 py-1 font-numeric text-xs font-bold {{ strlen($badge) === 4 ? 'bg-[#FEE2E2] text-[#B91C1C] border border-[#FECACA]' : 'bg-white text-[#C2410C] border border-[#FDBA74]' }}">
                                {{ $badge }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (count($status['grouped_unpaid_items']) > 0)
                <div class="space-y-2.5">
                    @foreach ($status['grouped_unpaid_items'] as $item)
                        @php $isYearGroup = $item['type'] === 'year'; @endphp
                        <div class="rounded-xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isYearGroup ? 'border-[#FECACA] bg-[#FEF2F2]' : ($item['is_overdue'] ? 'border-[#FED7AA] bg-[#FFF7ED]' : 'border-[#FDE68A] bg-[#FFFBEB]') }}">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isYearGroup ? 'bg-[#FEE2E2] text-[#DC2626]' : ($item['is_overdue'] ? 'bg-[#FFEDD5] text-[#EA580C]' : 'bg-[#FEF3C7] text-[#D97706]') }}">
                                    <i data-lucide="{{ $isYearGroup ? 'calendar' : 'clock-alert' }}" class="h-5 w-5" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-[#0F172A]">
                                            {{ $isYearGroup ? $item['short_label'] : $item['label'] }}
                                        </p>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $isYearGroup ? 'bg-[#FEE2E2] text-[#B91C1C]' : ($item['is_overdue'] ? 'bg-[#FFEDD5] text-[#C2410C]' : 'bg-[#FEF3C7] text-[#B45309]') }}">
                                            {{ $isYearGroup ? 'Tunggakan Tahunan' : ($item['is_overdue'] ? 'Lewat Jatuh Tempo' : 'Tagihan Bulan Ini') }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-[#52606D]">{{ $item['detail'] }}</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-3">
                                <span class="font-numeric text-base font-bold {{ $isYearGroup ? 'text-[#DC2626]' : 'text-[#EA580C]' }}">
                                    {{ $billing->formatRupiah($item['amount']) }}
                                </span>
                                <button
                                    type="button"
                                    data-open-dialog="modal-payment"
                                    data-start-month="{{ $item['start_month'] }}"
                                    data-fee="{{ $profile->monthly_fee }}"
                                    data-months-count="{{ $item['months_count'] }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#059669] px-3 py-2 text-xs font-semibold text-white hover:bg-[#047857] cursor-pointer"
                                >
                                    <i data-lucide="check" class="h-3.5 w-3.5 text-[#D1FAE5]" aria-hidden="true"></i>
                                    <span>{{ $isYearGroup ? 'Bayar '.$item['short_label'] : 'Catat Bayar' }}</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-7 text-center">
                    <i data-lucide="party-popper" class="mx-auto h-8 w-8 text-[#059669]" aria-hidden="true"></i>
                    <p class="mt-2.5 text-base font-bold text-[#047857]">Tidak Ada Tunggakan IPL!</p>
                    <p class="mt-1 text-xs text-[#475569]">
                        Semua kewajiban IPL Anda sampai dengan <strong>{{ $currentMonthLabel }}</strong> sudah lunas. Tagihan bulan depan ({{ $status['next_payable_label'] }}) akan muncul otomatis saat berganti bulan.
                    </p>
                    <button
                        type="button"
                        data-open-dialog="modal-payment"
                        data-start-month="{{ $status['next_payable_month'] }}"
                        data-fee="{{ $profile->monthly_fee }}"
                        data-months-count="1"
                        class="mt-4 inline-flex items-center gap-1.5 rounded-xl border border-[#6EE7B7] bg-white px-4 py-2 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5] cursor-pointer"
                    >
                        <span>Ingin Bayar Di Muka ({{ $status['next_payable_label'] }})?</span>
                    </button>
                </div>
            @endif
        </section>

        {{-- Quick Setup: Pembayaran Terakhir s/d Bulan Lalu --}}
        <section data-reveal class="rounded-2xl border border-[#A7F3D0] bg-gradient-to-br from-[#ECFDF5] via-[#F4FDF9] to-white p-5 sm:p-6 lg:col-span-5 flex flex-col justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-[#059669] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                    <i data-lucide="sparkles" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    Setup Pembayaran Terakhir
                </div>
                <h2 class="mt-3 text-base font-bold text-[#047857]">
                    Atur Pembayaran Terakhir (s/d Bulan Lalu)
                </h2>
                <p class="mt-1 text-xs leading-relaxed text-[#334155]">
                    Tentukan <strong>bulan terakhir IPL Anda sudah lunas</strong> (misal bulan lalu <strong>{{ $previousMonthLabel }}</strong>, atau tahun lama misal Des 2022). Tahun-tahun lama yang belum dibayar otomatis tampil ringkas per <strong>tahun</strong> (<span class="font-numeric font-bold text-[#047857]">2023, 2024, 2025</span>), lalu tahun ini per bulan!
                </p>

                <form action="{{ route('profile.last-paid') }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="quick-last-paid" class="mb-1 block text-xs font-bold uppercase tracking-wider text-[#047857]">
                            Lunas Sampai Dengan Bulan
                        </label>
                        <input
                            type="month"
                            id="quick-last-paid"
                            name="last_paid_month"
                            value="{{ $profile->last_paid_month ?? $previousMonth }}"
                            class="field-input font-numeric bg-white"
                        >
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#059669] px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-[#047857] cursor-pointer">
                            <i data-lucide="check-check" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                            <span>Simpan Bulan Terakhir</span>
                        </button>
                    </div>
                </form>
            </div>

            <p class="mt-4 pt-3 border-t border-[#CBEFE0] text-[11px] text-[#475569]">
                Status saat ini: Lunas s/d <strong>{{ $status['effective_last_paid_label'] }}</strong> · Tagihan berikutnya: <strong>{{ $status['next_payable_label'] }}</strong>
            </p>
        </section>
    </div>

    {{-- 12-Month Visual IPL Calendar --}}
    <section data-reveal class="ledger-card p-5 sm:p-6 mb-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-5">
            <div>
                <h2 class="text-base font-bold text-[#0F172A]">Kalender Status IPL Tahun {{ $selectedYear }}</h2>
                <p class="text-xs text-[#52606D]">Pantau kelunasan IPL 12 bulan penuh dalam satu tampilan.</p>
            </div>
            <form action="{{ route('arrears.index') }}" method="GET" class="flex items-center gap-2">
                <label for="cal-year" class="text-xs font-bold text-[#52606D]">Tahun:</label>
                <select id="cal-year" name="year" class="field-select field-select--compact font-numeric font-bold">
                    @foreach ($years as $yr)
                        <option value="{{ $yr }}" @selected($selectedYear === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#059669] px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-[#047857] cursor-pointer">
                    Lihat
                </button>
            </form>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($calendar as $cell)
                @php
                    $isPaid = in_array($cell['state'], ['paid', 'settled_baseline'], true);
                    $isOverdue = $cell['state'] === 'overdue';
                    $isDue = $cell['state'] === 'due';
                @endphp
                <div class="rounded-xl border p-3.5 flex flex-col justify-between {{ $isPaid ? 'border-[#A7F3D0] bg-[#ECFDF5]' : ($isOverdue ? 'border-[#FECACA] bg-[#FEF2F2]' : ($isDue ? 'border-[#FDE68A] bg-[#FFFBEB]' : 'border-[#E2ECE7] bg-[#F8FAFC]')) }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-[#0F172A]">{{ $cell['month_long'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isPaid ? 'bg-[#D1FAE5] text-[#047857]' : ($isOverdue ? 'bg-[#FEE2E2] text-[#B91C1C]' : ($isDue ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#E2E8F0] text-[#475569]')) }}">
                            {{ $cell['state_label'] }}
                        </span>
                    </div>

                    <div class="mt-3">
                        <p class="font-numeric text-sm font-bold {{ $isPaid ? 'text-[#047857]' : ($isOverdue ? 'text-[#DC2626]' : 'text-[#52606D]') }}">
                            {{ $cell['amount'] > 0 ? $billing->formatRupiah($cell['amount']) : '—' }}
                        </p>
                        @if ($cell['payment'])
                            <p class="mt-0.5 text-[11px] text-[#52606D]">
                                Dibayar {{ $cell['payment']->paid_at->format('d/m/Y') }} · {{ $cell['payment']->payment_method }}
                            </p>
                        @elseif ($cell['state'] !== 'before_start')
                            <p class="mt-0.5 text-[11px] text-[#64748B]">Jatuh tempo {{ $cell['due_date'] }}</p>
                        @endif
                    </div>

                    @if ($isOverdue || $isDue || $cell['state'] === 'upcoming')
                        <div class="mt-3 pt-2.5 border-t border-black/5">
                            <button
                                type="button"
                                data-open-dialog="modal-payment"
                                data-start-month="{{ $cell['month'] }}"
                                data-fee="{{ $profile->monthly_fee }}"
                                data-months-count="1"
                                class="w-full rounded-lg px-2.5 py-1.5 text-xs font-semibold cursor-pointer {{ $isOverdue || $isDue ? 'bg-[#059669] text-white hover:bg-[#047857]' : 'border border-[#CBD8D2] bg-white text-[#334155] hover:bg-[#F1F5F9]' }}"
                            >
                                {{ $cell['state'] === 'upcoming' ? 'Bayar Di Muka' : 'Catat Sudah Bayar' }}
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Full Property / IPL Settings Form --}}
    <section data-reveal id="pengaturan-ipl" class="ledger-card p-5 sm:p-6">
        <div class="mb-5 flex items-center gap-2.5">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#ECFDF5] text-[#059669]">
                <i data-lucide="settings-2" class="h-4 w-4" aria-hidden="true"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-[#0F172A]">Pengaturan Profil Rumah &amp; Tarif IPL</h2>
                <p class="text-xs text-[#52606D]">Sesuaikan nama rumah, tarif IPL bulanan Anda, tanggal jatuh tempo, dan mulai periode IPL.</p>
            </div>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            @method('PUT')

            <div>
                <label for="prof-name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Nama Rumah / Properti</label>
                <input type="text" id="prof-name" name="property_name" value="{{ old('property_name', $profile->property_name) }}" required class="field-input">
            </div>

            <div>
                <label for="prof-unit" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Blok / Nomor Rumah</label>
                <input type="text" id="prof-unit" name="unit_label" value="{{ old('unit_label', $profile->unit_label) }}" placeholder="Misal: Blok B No. 12" class="field-input">
            </div>

            <div>
                <label for="prof-mgmt" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Nama Pengelola / RT</label>
                <input type="text" id="prof-mgmt" name="management_name" value="{{ old('management_name', $profile->management_name) }}" placeholder="Misal: Estate Management / RT 04" class="field-input">
            </div>

            <div>
                <label for="prof-fee" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tarif IPL / Bulan</label>
                <div class="input-group">
                    <span class="input-prefix" aria-hidden="true">Rp</span>
                    <input type="text" id="prof-fee" name="monthly_fee" inputmode="numeric" data-rupiah-input value="{{ old('monthly_fee', number_format($profile->monthly_fee, 0, ',', '.')) }}" required class="field-input field-input--with-prefix font-numeric">
                </div>
            </div>

            <div>
                <label for="prof-due" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tanggal Jatuh Tempo (1–28)</label>
                <input type="number" id="prof-due" name="due_day" min="1" max="28" value="{{ old('due_day', $profile->due_day) }}" required class="field-input font-numeric">
            </div>

            <div>
                <label for="prof-start" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Mulai Wajib IPL</label>
                <input type="month" id="prof-start" name="start_billing_month" value="{{ old('start_billing_month', $profile->start_billing_month) }}" required class="field-input font-numeric">
            </div>

            <div>
                <label for="prof-last-paid" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Pembayaran Terakhir s/d Bulan</label>
                <input type="month" id="prof-last-paid" name="last_paid_month" value="{{ old('last_paid_month', $profile->last_paid_month) }}" class="field-input font-numeric">
            </div>

            <div class="sm:col-span-2">
                <label for="prof-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan / Info Rekening Tujuan Transfer</label>
                <input type="text" id="prof-notes" name="notes" value="{{ old('notes', $profile->notes) }}" placeholder="Misal: BCA 1234567890 a.n. Paguyuban Cluster" class="field-input">
            </div>

            <div class="sm:col-span-2 lg:col-span-3 flex justify-end pt-2">
                <button type="submit" class="rounded-xl bg-[#059669] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    Simpan Pengaturan Rumah
                </button>
            </div>
        </form>
    </section>
@endsection
