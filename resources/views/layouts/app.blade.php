<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#059669">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="LokaIPL">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LokaIPL · Catatan IPL & Pengeluaran Rumah')</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-[#0F172A] antialiased selection:bg-[#10B981]/20 selection:text-[#047857]">
    <div id="tab-progress-bar" aria-hidden="true"></div>
    {{-- Top Navigation Shell (Bright Editorial Personal Home Ledger Header) --}}
    <header class="app-header no-print sticky top-0 z-30 border-b border-[#DCE9E2]/90 bg-[#F7FAF9]/92 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#10B981] rounded-xl">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#059669] to-[#10B981] text-white shadow-sm shadow-[#10B981]/30 transition-transform duration-150 group-hover:scale-[1.03]">
                    <i data-lucide="home" class="h-5 w-5" aria-hidden="true"></i>
                </div>
                <div class="leading-tight">
                    <span class="block font-['Fraunces',serif] text-lg font-bold tracking-tight text-[#047857]">LokaIPL</span>
                    <span class="block text-[11px] font-semibold uppercase tracking-[0.11em] text-[#52606D]">
                        {{ $quickStatus['profile']->property_name }}{{ $quickStatus['profile']->unit_label ? ' · '.$quickStatus['profile']->unit_label : '' }}
                    </span>
                </div>
            </a>

            @php
                $navItems = [
                    ['route' => 'dashboard', 'label' => 'Ringkasan', 'mobile_label' => 'Beranda', 'icon' => 'layout-grid', 'badge' => null],
                    ['route' => 'payments.index', 'label' => 'Bayar IPL', 'mobile_label' => 'IPL', 'icon' => 'wallet', 'badge' => null],
                    ['route' => 'expenses.index', 'label' => 'Pengeluaran', 'mobile_label' => 'Keluar', 'icon' => 'receipt-text', 'badge' => null],
                    ['route' => 'arrears.index', 'label' => 'Tunggakan', 'mobile_label' => 'Tunggakan', 'icon' => 'calendar-check-2', 'badge' => $quickArrearsBadgeCount ?? 0],
                    ['route' => 'reports.index', 'label' => 'Laporan', 'mobile_label' => 'Grafik', 'icon' => 'bar-chart-3', 'badge' => null],
                ];
            @endphp

            <nav aria-label="Navigasi utama" class="hidden lg:flex items-center gap-1 rounded-full border border-[#DCE9E2] bg-white p-1 shadow-xs">
                @foreach ($navItems as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($active) aria-current="page" @endif
                        class="desktop-nav-link inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-[13px] font-semibold transition-all {{ $active ? 'bg-[#059669] text-white shadow-xs shadow-[#059669]/30' : 'text-[#475569] hover:bg-[#ECFDF5] hover:text-[#047857]' }}"
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                        @if (($item['badge'] ?? 0) > 0)
                            <span class="ml-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 font-numeric text-[11px] font-bold {{ $active ? 'bg-[#F97316] text-white' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <button
                    type="button"
                    data-open-dialog="modal-expense"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-2.5 sm:px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#C2410C] shadow-2xs transition hover:border-[#FB923C] hover:bg-[#FFEDD5] cursor-pointer"
                    aria-label="Catat Pengeluaran"
                >
                    <i data-lucide="minus-circle" class="h-4 w-4" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Pengeluaran</span>
                </button>
                <button
                    type="button"
                    data-open-dialog="modal-payment"
                    data-start-month="{{ $quickStatus['next_payable_month'] }}"
                    data-fee="{{ $quickStatus['profile']->monthly_fee }}"
                    data-months-count="{{ max(1, min(12, $quickStatus['unpaid_count'])) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#059669] px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-[#059669]/25 transition hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="plus-circle" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Bayar IPL</span>
                </button>
                @if (config('ipl.access_pin'))
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button
                            type="submit"
                            title="Kunci & Keluar"
                            aria-label="Kunci dan keluar dari aplikasi"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#DCE9E2] bg-white text-[#52606D] shadow-2xs transition hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                        >
                            <i data-lucide="log-out" class="h-4 w-4" aria-hidden="true"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </header>

    <main class="page-content mx-auto max-w-7xl px-3.5 pt-5 pb-24 sm:px-6 sm:pt-7 lg:px-8 lg:pt-8 lg:pb-10">
        @if (session('success'))
            <div role="status" aria-live="polite" class="no-print mb-6 flex items-start gap-3 rounded-2xl border border-[#B8E2CE] bg-[#EDF8F2] px-4 py-3.5 text-sm text-[#124532]">
                <i data-lucide="check-circle-2" class="mt-0.5 h-5 w-5 shrink-0 text-[#1B7255]" aria-hidden="true"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="no-print mb-6 flex items-start gap-3 rounded-2xl border border-[#F3C5BA] bg-[#FDF1EE] px-4 py-3.5 text-sm text-[#9C2F1A]">
                <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-[#C4462D]" aria-hidden="true"></i>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="no-print mb-6 rounded-2xl border border-[#F3C5BA] bg-[#FDF1EE] px-4 py-3.5 text-sm text-[#9C2F1A]">
                <div class="flex items-center gap-2 font-bold">
                    <i data-lucide="alert-octagon" class="h-4 w-4 text-[#C4462D]" aria-hidden="true"></i>
                    <span>Mohon periksa kembali isian formulir:</span>
                </div>
                <ul class="mt-1.5 list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="no-print hidden lg:block mt-10 border-t border-[#DCE9E2]/80 py-6 text-center text-xs text-[#64748B]">
        <div class="mx-auto max-w-7xl px-6 flex items-center justify-between gap-2">
            <span><strong>LokaIPL</strong> · Buku Catatan Pribadi IPL &amp; Pengeluaran Hunian</span>
            <span class="font-numeric">Periode aktif: {{ $quickBilling->formatMonthLong($quickBilling->currentMonth()) }}</span>
        </div>
    </footer>

    {{-- Mobile App-Style Fixed Bottom Navigation Dock (< lg) --}}
    <nav aria-label="Navigasi bawah seluler" class="no-print mobile-dock lg:hidden">
        <div class="mx-auto grid max-w-lg grid-cols-5 gap-1">
            @foreach ($navItems as $item)
                @php $active = request()->routeIs($item['route']); @endphp
                <a
                    href="{{ route($item['route']) }}"
                    @if ($active) aria-current="page" @endif
                    class="mobile-dock-link"
                >
                    <span class="relative inline-flex">
                        <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5" aria-hidden="true"></i>
                        @if (($item['badge'] ?? 0) > 0)
                            <span class="absolute -right-2.5 -top-1.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#EA580C] px-1 font-numeric text-[9px] font-bold text-white ring-2 ring-white">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </span>
                    <span class="truncate">{{ $item['mobile_label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    {{-- Global Modal 1: Quick Input Pembayaran IPL Pribadi (Bottom-sheet on mobile) --}}
    <dialog id="modal-payment" closedby="any" aria-labelledby="modal-payment-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div>
                <h1 id="modal-payment-title" class="text-lg font-bold text-[#133A2C]">Catat Pembayaran IPL Saya</h1>
                <p class="text-xs text-[#5D655E]">
                    {{ $quickStatus['profile']->property_name }}{{ $quickStatus['profile']->unit_label ? ' · '.$quickStatus['profile']->unit_label : '' }} · Terakhir bayar: <strong>{{ $quickStatus['effective_last_paid_label'] }}</strong>
                </p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 items-center justify-center rounded-xl text-[#5D655E] hover:bg-[#F2EFE8] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form action="{{ route('payments.store') }}" method="POST" class="overflow-y-auto px-6 py-5 space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pay-billing-month" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">
                        Mulai Periode Bulan <span class="text-[#C4462D]" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="month"
                        id="pay-billing-month"
                        name="billing_month"
                        value="{{ $quickStatus['next_payable_month'] }}"
                        required
                        autofocus
                        class="field-input font-numeric"
                    >
                </div>

                <div>
                    <label for="pay-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Tarif IPL / Bulan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input
                            type="text"
                            id="pay-amount"
                            name="amount"
                            inputmode="numeric"
                            data-rupiah-input
                            value="{{ number_format($quickStatus['profile']->monthly_fee, 0, ',', '.') }}"
                            required
                            class="field-input field-input--with-prefix font-numeric"
                        >
                    </div>
                </div>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Jumlah Bulan Dibayar Sekaligus</legend>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                    @foreach ([1 => '1 Bln', 2 => '2 Bln', 3 => '3 Bln', 6 => '6 Bln', 12 => '12 Bln (1 Thn)'] as $count => $label)
                        <div class="radio-pill">
                            <input type="radio" id="pay-months-{{ $count }}" name="months_count" value="{{ $count }}" @checked($count === 1)>
                            <label for="pay-months-{{ $count }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div id="pay-live-summary" class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3"></div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">Metode Pembayaran</legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach (['Transfer Bank', 'Virtual Account', 'QRIS', 'E-Wallet', 'Tunai'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="pay-method-{{ $idx }}" name="payment_method" value="{{ $method }}" @checked($idx === 0)>
                            <label for="pay-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pay-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">
                        Tanggal Bayar <span class="text-[#C4462D]" aria-hidden="true">*</span>
                    </label>
                    <input type="date" id="pay-date" name="paid_at" value="{{ now()->toDateString() }}" required class="field-input font-numeric">
                </div>
                <div>
                    <label for="pay-ref" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">No. Bukti / Referensi</label>
                    <input type="text" id="pay-ref" name="reference_code" placeholder="Opsional (misal no. transfer)" class="field-input font-numeric">
                </div>
            </div>

            <div>
                <label for="pay-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">Catatan (Opsional)</label>
                <input type="text" id="pay-notes" name="notes" placeholder="Misal: Transfer BCA ke rekening pengelola" class="field-input">
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-[#EAE5DA] pt-4">
                <button type="button" data-close-dialog class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-semibold text-[#4B544C] hover:bg-[#F5F2EB] cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="pay-submit-btn" class="rounded-xl bg-[#059669] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    Simpan Pembayaran
                </button>
            </div>
        </form>
    </dialog>

    {{-- Global Modal 2: Quick Input Pengeluaran Rumah Lainnya (Bottom-sheet on mobile) --}}
    <dialog id="modal-expense" closedby="any" aria-labelledby="modal-expense-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div>
                <h1 id="modal-expense-title" class="text-lg font-bold text-[#9E321D]">Catat Pengeluaran Rumah</h1>
                <p class="text-xs text-[#5D655E]">Catat token listrik, air PDAM, WiFi, perbaikan rumah, atau kebutuhan lain.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 items-center justify-center rounded-xl text-[#5D655E] hover:bg-[#F2EFE8] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form action="{{ route('expenses.store') }}" method="POST" class="overflow-y-auto px-6 py-5 space-y-4">
            @csrf

            <div>
                <label for="exp-category" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">
                    Kategori Pengeluaran <span class="text-[#C4462D]" aria-hidden="true">*</span>
                </label>
                <select id="exp-category" name="expense_category_id" required class="field-select">
                    <option value="">— Pilih Kategori —</option>
                    @foreach ($quickExpenseCategories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="exp-title" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">
                    Uraian / Keperluan <span class="text-[#C4462D]" aria-hidden="true">*</span>
                </label>
                <input type="text" id="exp-title" name="title" required placeholder="Misal: Isi Token Listrik PLN / Bayar WiFi" class="field-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="exp-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Nominal <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input type="text" id="exp-amount" name="amount" inputmode="numeric" data-rupiah-input required placeholder="350.000" class="field-input field-input--with-prefix font-numeric">
                    </div>
                </div>
                <div>
                    <label for="exp-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">
                        Tanggal Pengeluaran <span class="text-[#C4462D]" aria-hidden="true">*</span>
                    </label>
                    <input type="date" id="exp-date" name="spent_at" value="{{ now()->toDateString() }}" required class="field-input font-numeric">
                </div>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">Metode Pembayaran</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['Transfer Bank', 'QRIS', 'Kas Tunai'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="exp-method-{{ $idx }}" name="payment_method" value="{{ $method }}" @checked($idx === 0)>
                            <label for="exp-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="exp-vendor" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">Toko / Penyedia</label>
                    <input type="text" id="exp-vendor" name="vendor" placeholder="Misal: PLN Mobile, PDAM, Biznet" class="field-input">
                </div>
                <div>
                    <label for="exp-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#4B544C]">Catatan</label>
                    <input type="text" id="exp-notes" name="notes" placeholder="Opsional" class="field-input">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-[#EAE5DA] pt-4">
                <button type="button" data-close-dialog class="rounded-xl border border-[#DCD6C8] bg-white px-4 py-2.5 text-sm font-semibold text-[#4B544C] hover:bg-[#F5F2EB] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-[#EA580C] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#C2410C] cursor-pointer">
                    Simpan Pengeluaran
                </button>
            </div>
        </form>
    </dialog>

    {{-- Global Modal 3: Safe Delete Confirmation Dialog --}}
    <dialog id="modal-confirm-delete" closedby="any" aria-labelledby="confirm-delete-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="p-6">
            <div class="flex items-start gap-3.5">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#FEE2E2] text-[#DC2626]">
                    <i data-lucide="alert-triangle" class="h-5 w-5" aria-hidden="true"></i>
                </div>
                <div>
                    <h1 id="confirm-delete-title" class="text-lg font-bold text-[#0F172A]">Konfirmasi Hapus Data</h1>
                    <p id="confirm-delete-desc" class="mt-1 text-sm text-[#52606D]">
                        Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <form id="form-confirm-delete" action="" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    data-close-dialog
                    autofocus
                    class="rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 text-sm font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#DC2626] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#B91C1C] cursor-pointer"
                >
                    <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                    <span>Ya, Hapus</span>
                </button>
            </form>
        </div>
    </dialog>
</body>
</html>
