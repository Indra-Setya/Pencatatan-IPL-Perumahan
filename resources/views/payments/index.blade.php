@extends('layouts.app')

@section('title', 'Riwayat Pembayaran IPL · LokaIPL')

@section('content')
    @php $profile = $billingStatus['profile']; @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#1B7255]">Kewajiban Bulanan Anda</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Riwayat Pembayaran IPL Saya
            </h1>
            <p class="mt-1 text-sm text-[#5D655E]">
                Simpan seluruh bukti &amp; riwayat bayar IPL Anda ke {{ $profile->management_name ?: 'pengelola lingkungan' }}.
            </p>
        </div>

        <button
            type="button"
            data-open-dialog="modal-payment"
            data-start-month="{{ $billingStatus['next_payable_month'] }}"
            data-fee="{{ $profile->monthly_fee }}"
            data-months-count="{{ max(1, min(12, $billingStatus['unpaid_count'])) }}"
            class="inline-flex items-center justify-center gap-2 self-start sm:self-auto rounded-xl bg-[#059669] px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-[#059669]/25 hover:bg-[#047857] cursor-pointer"
        >
            <i data-lucide="plus-circle" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
            <span>Catat Pembayaran IPL</span>
        </button>
    </div>

    {{-- Summary Strip --}}
    <div class="mb-5 grid grid-cols-1 gap-3 sm:gap-4 sm:grid-cols-3">
        <div data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Total Dibayar (Filter)</p>
                <p data-countup="{{ $filteredTotal }}" class="kpi-amount mt-1 font-bold text-[#047857]">{{ $billing->formatRupiah($filteredTotal) }}</p>
            </div>
            <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-[#D1FAE5] text-[#059669]">
                <i data-lucide="banknote" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex items-center justify-between">
            <div>
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Bulan Tercatat Lunas</p>
                <p class="kpi-amount mt-1 font-bold text-[#0F172A]">{{ number_format($filteredCount, 0, ',', '.') }} <span class="text-xs sm:text-sm font-sans font-medium text-[#52606D]">bulan</span></p>
            </div>
            <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-[#EFF6F3] text-[#334155]">
                <i data-lucide="receipt" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div data-reveal class="ledger-card ledger-card--interactive p-4 sm:p-5 flex items-center justify-between {{ $billingStatus['unpaid_count'] > 0 ? 'border-[#FED7AA] bg-[#FFF7ED]' : 'border-[#A7F3D0] bg-[#ECFDF5]' }}">
            <div>
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-[#52606D]">Terakhir Bayar · Berikutnya</p>
                <p class="mt-1 text-base font-bold text-[#0F172A]">{{ $billingStatus['effective_last_paid_label'] }}</p>
                <p class="text-xs {{ $billingStatus['unpaid_count'] > 0 ? 'text-[#EA580C] font-semibold' : 'text-[#059669]' }}">
                    Berikutnya: {{ $billingStatus['next_payable_label'] }}
                </p>
            </div>
            <div class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl {{ $billingStatus['unpaid_count'] > 0 ? 'bg-[#FFEDD5] text-[#EA580C]' : 'bg-[#D1FAE5] text-[#059669]' }}">
                <i data-lucide="{{ $billingStatus['unpaid_count'] > 0 ? 'clock-alert' : 'check-circle-2' }}" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="ledger-card p-4 mb-5">
        <search>
            <form action="{{ route('payments.index') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                <div class="sm:col-span-5">
                    <label for="filter-q" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Cari No. Bukti / Catatan</label>
                    <div class="input-group">
                        <i data-lucide="search" class="input-icon" aria-hidden="true"></i>
                        <input type="search" id="filter-q" name="q" value="{{ $filters['q'] }}" placeholder="Cari no. kwitansi, kode transfer, catatan..." class="field-input field-input--with-icon">
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label for="filter-year" class="mb-1 block text-xs font-bold uppercase tracking-wider text-[#5D655E]">Tahun</label>
                    <select id="filter-year" name="year" class="field-select font-numeric">
                        <option value="">Semua</option>
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" @selected($filters['year'] === $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label for="filter-method" class="mb-1 block text-xs font-bold uppercase tracking-wider text-[#5D655E]">Metode Bayar</label>
                    <select id="filter-method" name="method" class="field-select">
                        <option value="">Semua Metode</option>
                        @foreach (['Transfer Bank', 'Virtual Account', 'QRIS', 'E-Wallet', 'Tunai'] as $method)
                            <option value="{{ $method }}" @selected($filters['method'] === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 rounded-xl bg-[#059669] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#047857] cursor-pointer">
                        Filter
                    </button>
                    @if ($filters['q'] || $filters['year'] || $filters['method'])
                        <a href="{{ route('payments.index') }}" class="inline-flex items-center justify-center rounded-xl border border-[#DCD6C8] bg-white px-3 py-2.5 text-xs font-semibold text-[#4B544C] hover:bg-[#F5F2EB]">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </search>
    </div>

    {{-- Payments Table --}}
    <section data-reveal class="ledger-card overflow-hidden">
        <div class="border-b border-[#EFECE4] px-5 py-4 flex items-center justify-between">
            <h2 id="payments-table-title" class="text-sm font-bold text-[#171B17]">Daftar Pembayaran IPL Tercatat</h2>
            <span class="text-xs text-[#5D655E]">Menampilkan {{ $payments->count() }} dari {{ $payments->total() }} bulan</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="payments-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col">Periode Bulan</th>
                        <th scope="col">No. Catatan / Bukti</th>
                        <th scope="col">Tanggal Bayar</th>
                        <th scope="col">Metode</th>
                        <th scope="col">Catatan</th>
                        <th scope="col" class="text-right">Nominal</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <th scope="row">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#D4E7DD] bg-[#F2FAF6] px-3 py-1 text-xs font-bold text-[#133A2C]">
                                    <i data-lucide="check-circle-2" class="h-3.5 w-3.5 text-[#1B7255]" aria-hidden="true"></i>
                                    {{ $billing->formatMonthLong($payment->billing_month) }}
                                </span>
                            </th>
                            <td data-label="No. Bukti">
                                <p class="font-numeric text-xs font-semibold text-[#171B17]">{{ $payment->receipt_number }}</p>
                                @if ($payment->reference_code)
                                    <p class="font-numeric text-[11px] text-[#6B736C]">Ref: {{ $payment->reference_code }}</p>
                                @endif
                            </td>
                            <td data-label="Tanggal Bayar" class="font-numeric text-xs text-[#39403A]">
                                {{ $payment->paid_at->format('d/m/Y') }}
                            </td>
                            <td data-label="Metode">
                                <span class="inline-flex rounded-lg bg-[#F3F0E8] px-2.5 py-1 text-xs font-semibold text-[#39403A]">
                                    {{ $payment->payment_method }}
                                </span>
                            </td>
                            <td data-label="Catatan" class="text-xs text-[#5D655E] max-w-[220px]">
                                {{ $payment->notes ?: '—' }}
                                @if ($payment->is_initial_sync)
                                    <span class="ml-1 inline-flex rounded bg-[#EFECE4] px-1.5 py-0.5 text-[10px] font-semibold text-[#5D655E]">Data Awal</span>
                                @endif
                            </td>
                            <td data-label="Nominal" class="text-right font-numeric font-bold text-[#133A2C]">
                                {{ $billing->formatRupiah($payment->amount) }}
                            </td>
                            <td data-label="Aksi" class="text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    data-open-dialog="modal-edit-payment"
                                    data-action="{{ route('payments.update', $payment) }}"
                                    data-period-label="{{ $billing->formatMonthLong($payment->billing_month) }}"
                                    data-amount="{{ $payment->amount }}"
                                    data-date="{{ $payment->paid_at->toDateString() }}"
                                    data-method="{{ $payment->payment_method }}"
                                    data-ref="{{ $payment->reference_code }}"
                                    data-notes="{{ $payment->notes }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#CBD8D2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                                >
                                    <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                    <span>Ubah</span>
                                </button>
                                <button
                                    type="button"
                                    data-open-dialog="modal-confirm-delete"
                                    data-delete-action="{{ route('payments.destroy', $payment) }}"
                                    data-delete-label="pembayaran IPL periode {{ $billing->formatMonthLong($payment->billing_month) }} ({{ $billing->formatRupiah($payment->amount) }})"
                                    class="ml-1 inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                    aria-label="Hapus pembayaran {{ $billing->formatMonthShort($payment->billing_month) }}"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                    <span>Hapus</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-sm text-[#5D655E]">
                                Belum ada catatan pembayaran IPL yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-[#EFECE4] px-5 py-4">
                {{ $payments->links() }}
            </div>
        @endif
    </section>

    {{-- Edit Payment Native Dialog (Bottom-sheet on mobile) --}}
    <dialog id="modal-edit-payment" closedby="any" aria-labelledby="modal-edit-payment-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div>
                <h1 id="modal-edit-payment-title" class="text-lg font-bold text-[#047857]">Ubah Catatan Pembayaran IPL</h1>
                <p class="text-xs text-[#52606D]">Periode: <strong id="edit-pay-period-label"></strong></p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-edit-payment" action="" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-pay-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Nominal IPL</label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input type="text" id="edit-pay-amount" name="amount" inputmode="numeric" data-rupiah-input required class="field-input field-input--with-prefix font-numeric">
                    </div>
                </div>
                <div>
                    <label for="edit-pay-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tanggal Bayar</label>
                    <input type="date" id="edit-pay-date" name="paid_at" required class="field-input font-numeric">
                </div>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Metode Pembayaran</legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach (['Transfer Bank', 'Virtual Account', 'QRIS', 'E-Wallet', 'Tunai'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="edit-pay-method-{{ $idx }}" name="payment_method" value="{{ $method }}">
                            <label for="edit-pay-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-pay-ref" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">No. Bukti / Referensi</label>
                    <input type="text" id="edit-pay-ref" name="reference_code" placeholder="Opsional" class="field-input font-numeric">
                </div>
                <div>
                    <label for="edit-pay-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan</label>
                    <input type="text" id="edit-pay-notes" name="notes" placeholder="Opsional" class="field-input">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-[#059669] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </dialog>
@endsection
