@extends('layouts.app')

@section('title', 'Kwitansi '.$payment->receipt_number.' · LokaIPL')

@section('content')
    @php
        $monthsCount = $group['months_count'] ?? 1;
        $periodLong = $group['period_long_label'] ?? $billing->formatMonthLong($payment->billing_month);
        $totalPaidInt = $group['total_amount'] ?? (int) $payment->amount;
        $amountFormatted = $billing->formatRupiah($totalPaidInt);
        $discountAmt = (int) ($group['total_discount'] ?? ($payment->discount_amount ?? 0));
        $extraFundAmt = (int) ($group['total_extra_fund'] ?? ($payment->extra_fund_amount ?? 0));
        $grossIplAmt = max(0, $totalPaidInt - $extraFundAmt + $discountAmt);
        $paidDateFormatted = $payment->paid_at->format('d/m/Y');
        $adminTitle = $setting->admin_title ?: 'Admin IPL';
        $waReceiptText = "*KWITANSI PEMBAYARAN IPL - {$setting->cluster_name}*\n"
            ."No. Kwitansi: {$payment->receipt_number}\n"
            ."Status: LUNAS\n\n"
            ."Unit / Blok: {$payment->resident->unit_code} ({$payment->resident->block})\n"
            ."Nama Warga: {$payment->resident->name}\n"
            ."Periode IPL: {$periodLong}".($monthsCount > 1 && ! str_contains($periodLong, 'Bulan') ? " ({$monthsCount} Bulan)" : '')."\n"
            .($discountAmt > 0 ? "Diskon Bayar di Muka: -{$billing->formatRupiah($discountAmt)}\n" : '')
            .($extraFundAmt > 0 ? "Dana Pengembangan: +{$billing->formatRupiah($extraFundAmt)}\n" : '')
            ."Jumlah Bayar: {$amountFormatted}\n"
            ."Tanggal Bayar: {$paidDateFormatted}\n"
            ."Metode: {$payment->payment_method}"
            .($payment->reference_code ? "\nNo. Referensi: {$payment->reference_code}" : '')
            .($payment->notes ? "\nCatatan: {$payment->notes}" : '')
            .($setting->payment_instruction ? "\n\nInfo Pembayaran:\n{$setting->payment_instruction}" : '')
            ."\n\nTerima kasih atas pembayaran iuran tepat waktu.\n"
            ."— ".($setting->admin_name ?: $adminTitle)." ({$setting->cluster_name})";
        $waReceiptUrl = $billing->buildWhatsAppUrl($payment->resident->phone, $waReceiptText);
    @endphp

    <div class="mx-auto max-w-2xl">
        {{-- Action Bar (Hidden on Print) --}}
        <div class="no-print mb-5 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
            <a
                href="{{ route('payments.index') }}"
                class="inline-flex min-h-[42px] items-center justify-center sm:justify-start gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9]"
            >
                <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                <span>Kembali ke Pembayaran</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                @if ($waReceiptUrl)
                    <a
                        href="{{ $waReceiptUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex-1 sm:flex-none inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-3.5 py-2 text-xs sm:text-sm font-bold text-[#047857] hover:bg-[#D1FAE5]"
                    >
                        <i data-lucide="send" class="h-4 w-4" aria-hidden="true"></i>
                        <span>Kirim WA</span>
                    </a>
                @endif
                <button
                    type="button"
                    data-copy-wa="{{ $waReceiptText }}"
                    data-copy-toast="Teks kwitansi WA berhasil disalin!"
                    class="flex-1 sm:flex-none inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    <i data-lucide="copy" class="h-4 w-4" aria-hidden="true"></i>
                    <span>Salin WA</span>
                </button>
                <button
                    type="button"
                    data-print-page
                    class="w-full sm:w-auto inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="printer" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Cetak / PDF</span>
                </button>
            </div>
        </div>

        {{-- Digital Receipt Paper --}}
        <article class="ledger-card overflow-hidden border-[#CBE7DA] bg-white print:border print:border-[#CBD5E1] print:rounded-none">
            <div class="h-2 bg-gradient-to-r from-[#047857] via-[#10B981] to-[#34D399]" aria-hidden="true"></div>

            <div class="p-6 sm:p-8">
                {{-- Header --}}
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-dashed border-[#CBD8D2] pb-6">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#059669] text-white">
                            <i data-lucide="landmark" class="h-5 w-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#059669]">Bukti Pembayaran Resmi</p>
                            <h1 class="font-['Fraunces',serif] text-xl sm:text-2xl font-bold text-[#0F172A]">{{ $setting->cluster_name }}</h1>
                            <p class="text-xs text-[#52606D]">Iuran Pengelolaan Lingkungan (IPL)</p>
                        </div>
                    </div>

                    <div class="flex flex-row sm:flex-col items-center sm:items-end justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-[#059669] bg-[#ECFDF5] px-3.5 py-1 text-xs font-extrabold uppercase tracking-[0.14em] text-[#047857]">
                            <i data-lucide="check-circle-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                            LUNAS
                        </span>
                        <div class="text-right">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-[#64748B]">No. Kwitansi</p>
                            <p class="font-numeric text-sm font-bold text-[#0F172A]">{{ $payment->receipt_number }}</p>
                        </div>
                    </div>
                </div>

                {{-- Details Grid --}}
                <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div class="rounded-xl bg-[#F7FAF9] p-3.5 border border-[#E7F0EC]">
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Sudah Diterima Dari</dt>
                        <dd class="mt-1 font-bold text-[#0F172A]">{{ $payment->resident->name }}</dd>
                        <dd class="mt-0.5 text-xs text-[#52606D]">Unit <strong class="font-numeric text-[#047857]">{{ $payment->resident->unit_code }}</strong> · {{ $payment->resident->block }}</dd>
                    </div>

                    <div class="rounded-xl bg-[#F7FAF9] p-3.5 border border-[#E7F0EC]">
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Untuk Pembayaran</dt>
                        <dd class="mt-1 font-bold text-[#0F172A]">IPL Periode {{ $periodLong }}</dd>
                        <dd class="mt-0.5 text-xs text-[#52606D]">Iuran Kebersihan, Keamanan &amp; Operasional</dd>
                    </div>

                    <div class="flex items-center justify-between border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                        <dt class="text-xs font-semibold text-[#64748B]">Tanggal Pembayaran</dt>
                        <dd class="font-numeric font-bold text-[#0F172A]">{{ $paidDateFormatted }}</dd>
                    </div>

                    <div class="flex items-center justify-between border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                        <dt class="text-xs font-semibold text-[#64748B]">Metode Pembayaran</dt>
                        <dd class="font-semibold text-[#0F172A]">{{ $payment->payment_method }}</dd>
                    </div>

                    @if ($payment->reference_code)
                        <div class="flex items-center justify-between border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#64748B]">No. Referensi / Transfer</dt>
                            <dd class="font-numeric font-semibold text-[#0F172A]">{{ $payment->reference_code }}</dd>
                        </div>
                    @endif

                    @if ($discountAmt > 0 || $extraFundAmt > 0)
                        <div class="flex items-center justify-between border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#64748B]">Tarif IPL Normal</dt>
                            <dd class="font-numeric font-semibold text-[#334155]">{{ $billing->formatRupiah($grossIplAmt) }}</dd>
                        </div>
                    @endif

                    @if ($discountAmt > 0)
                        <div class="flex items-center justify-between border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#047857]">Diskon Paket Bayar di Muka</dt>
                            <dd class="font-numeric font-bold text-[#059669]">-{{ $billing->formatRupiah($discountAmt) }}</dd>
                        </div>
                    @endif

                    @if ($extraFundAmt > 0)
                        <div class="flex items-center justify-between border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#0369A1]">Dana Pengembangan / Setoran Lebih</dt>
                            <dd class="font-numeric font-bold text-[#0284C7]">+{{ $billing->formatRupiah($extraFundAmt) }}</dd>
                        </div>
                    @endif

                    @if ($payment->notes)
                        <div class="flex items-start justify-between gap-4 border-b border-[#EEF4F1] pb-2.5 sm:col-span-2">
                            <dt class="text-xs font-semibold text-[#64748B] shrink-0">Catatan</dt>
                            <dd class="text-right text-xs text-[#334155]">{{ $payment->notes }}</dd>
                        </div>
                    @endif
                </dl>

                {{-- Total Amount Highlight --}}
                <div class="mt-6 rounded-2xl border border-[#A7F3D0] bg-gradient-to-r from-[#ECFDF5] to-[#F4FDF9] px-5 py-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#047857]">Total Nominal Dibayar</p>
                        <p class="text-xs text-[#52606D]">Tercatat resmi pada buku kas {{ $setting->cluster_name }}</p>
                    </div>
                    <p class="font-numeric text-2xl sm:text-3xl font-extrabold text-[#047857]">{{ $amountFormatted }}</p>
                </div>

                {{-- Footer Signature --}}
                <div class="mt-8 flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between border-t border-dashed border-[#CBD8D2] pt-6">
                    <div class="text-xs text-[#64748B] space-y-1">
                        <p class="font-semibold text-[#334155]">Kwitansi Digital Sah</p>
                        <p>Diterbitkan melalui sistem pencatatan kas <strong>LokaIPL</strong>.</p>
                        <p class="font-numeric">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
                    </div>

                    <div class="text-left sm:text-center min-w-[180px]">
                        <p class="text-xs text-[#52606D]">Diterima oleh,</p>
                        <div class="my-5 border-b border-[#94A3B8]"></div>
                        <p class="text-sm font-bold text-[#0F172A]">{{ $setting->admin_name ?: $adminTitle }}</p>
                        <p class="text-[11px] text-[#64748B]">{{ $adminTitle }} · {{ $setting->cluster_name }}</p>
                    </div>
                </div>
            </div>
        </article>
    </div>
@endsection
