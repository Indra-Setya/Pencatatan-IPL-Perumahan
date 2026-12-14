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
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="LokaIPL">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LokaIPL · Pencatatan & Kas Iuran Lingkungan')</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>

    {{-- Modern Web Guidance: Ensure main landmark is parsed before cross-document View Transition snapshots --}}
    <link rel="expect" href="#page-main" blocking="render">

    {{-- Inline zero-latency View Transition & Fallback Direction Boot (runs before pagereveal even on slow mobile networks) --}}
    <script>
        (function () {
            const TAB_ORDER = { '/': 0, '/laporan': 0, '/pembayaran': 1, '/pengeluaran': 2, '/tunggakan': 3, '/warga': 4 };
            const getIdx = (u) => {
                try {
                    const p = new URL(u, location.origin).pathname.replace(/\/+$/, '') || '/';
                    return Object.prototype.hasOwnProperty.call(TAB_ORDER, p) ? TAB_ORDER[p] : -1;
                } catch {
                    return -1;
                }
            };
            const getDir = (a, b) => {
                const i = getIdx(a), j = getIdx(b);
                return (i === -1 || j === -1 || i === j) ? null : (j > i ? 'forward' : 'backward');
            };
            window.__lokaiplUsedVT = false;
            if ('onpageswap' in window) {
                window.addEventListener('pageswap', (e) => {
                    if (!e.viewTransition) return;
                    const dir = getDir(e.activation?.from?.url || location.href, e.activation?.entry?.url || '');
                    if (dir) e.viewTransition.types.add(dir);
                });
            }
            if ('onpagereveal' in window) {
                window.addEventListener('pagereveal', (e) => {
                    let dir = getDir(window.navigation?.activation?.from?.url || '', window.navigation?.activation?.entry?.url || location.href);
                    try {
                        if (!dir) dir = sessionStorage.getItem('lokaipl_nav_dir');
                        sessionStorage.removeItem('lokaipl_nav_dir');
                    } catch {}
                    if (e.viewTransition) {
                        window.__lokaiplUsedVT = true;
                        if (dir === 'forward' || dir === 'backward') {
                            e.viewTransition.types.add(dir);
                        }
                    } else if (dir === 'forward' || dir === 'backward') {
                        const main = document.getElementById('page-main');
                        if (main) main.setAttribute('data-enter-dir', dir);
                    }
                });
            }
        })();
    </script>

    {{-- Speculation Rules: Prefetch main nav tabs on hover/touchstart so Vercel responses arrive fast enough for smooth transitions --}}
    <script type="speculationrules">
        {
            "prefetch": [
                {
                    "source": "list",
                    "urls": ["/laporan", "/pembayaran", "/pengeluaran", "/tunggakan", "/warga"],
                    "eagerness": "moderate"
                }
            ]
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="text-[#0F172A] antialiased selection:bg-[#10B981]/20 selection:text-[#047857]">
    <div id="tab-progress-bar" aria-hidden="true"></div>

    {{-- Top Navigation Shell (Bright Editorial Cluster Treasury Header) --}}
    <header class="app-header no-print sticky top-0 z-30 border-b border-[#DCE9E2]/90 bg-[#F7FAF9]/92 backdrop-blur-md">
        <div class="mx-auto flex w-full max-w-[1760px] items-center justify-between gap-1.5 sm:gap-4 px-3 py-2.5 sm:px-6 sm:py-3 lg:px-8 2xl:px-10">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 sm:flex-none sm:shrink-0 items-center gap-2 sm:gap-3 group focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#10B981] rounded-xl">
                <div class="flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#059669] to-[#10B981] text-white shadow-sm shadow-[#10B981]/30 transition-transform duration-150 group-hover:scale-[1.03]">
                    <i data-lucide="landmark" class="h-4.5 w-4.5 sm:h-5 sm:w-5" aria-hidden="true"></i>
                </div>
                <div class="min-w-0 leading-tight">
                    <span class="block whitespace-nowrap font-['Fraunces',serif] text-base sm:text-lg font-bold tracking-tight text-[#047857]">LokaIPL</span>
                    <span class="block text-[10px] sm:text-[11px] font-semibold uppercase tracking-[0.09em] text-[#52606D] sm:max-w-[200px] lg:max-w-[150px] xl:max-w-none truncate">{{ $quickClusterSetting->cluster_name ?? 'Admin Kas & Iuran IPL' }}</span>
                </div>
            </a>

            @php
                $navItems = [
                    ['route' => 'reports.index', 'match' => ['dashboard', 'reports.*'], 'label' => 'Laporan', 'mobile_label' => 'Laporan', 'icon' => 'bar-chart-3', 'badge' => null],
                    ['route' => 'payments.index', 'match' => 'payments.*', 'label' => 'Pembayaran', 'mobile_label' => 'Bayar', 'icon' => 'wallet', 'badge' => null],
                    ['route' => 'expenses.index', 'match' => 'expenses.*', 'label' => 'Pengeluaran', 'mobile_label' => 'Keluar', 'icon' => 'receipt-text', 'badge' => null],
                    ['route' => 'arrears.index', 'match' => 'arrears.*', 'label' => 'Tunggakan', 'mobile_label' => 'Tagihan', 'icon' => 'alert-circle', 'badge' => $quickArrearsBadgeCount ?? 0],
                    ['route' => 'residents.index', 'match' => 'residents.*', 'label' => 'Warga', 'mobile_label' => 'Warga', 'icon' => 'users', 'badge' => null],
                ];
            @endphp

            <nav aria-label="Navigasi utama" data-tour="nav-bar" class="hidden lg:flex items-center gap-0.5 xl:gap-1 rounded-full border border-[#DCE9E2] bg-white p-1 shadow-xs">
                @foreach ($navItems as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($active) aria-current="page" @endif
                        class="desktop-nav-link whitespace-nowrap inline-flex items-center gap-1.5 rounded-full px-2.5 xl:px-3 py-1.5 text-xs xl:text-[13px] font-semibold {{ $active ? 'bg-[#059669] text-white shadow-xs shadow-[#059669]/30' : 'text-[#475569] hover:bg-[#ECFDF5] hover:text-[#047857]' }}"
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                        @if (($item['badge'] ?? 0) > 0)
                            <span class="ml-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 font-numeric text-[11px] font-bold {{ $active ? 'bg-[#F97316] text-white' : 'bg-[#FFEDD5] text-[#C2410C]' }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                <button
                    type="button"
                    data-open-dialog="modal-expense"
                    data-tour="btn-quick-expense"
                    title="Catat Pengeluaran Kas"
                    class="hidden sm:inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-2.5 xl:px-3.5 py-2 text-xs xl:text-sm font-semibold text-[#C2410C] shadow-2xs hover:border-[#FB923C] hover:bg-[#FFEDD5] cursor-pointer"
                    aria-label="Catat Pengeluaran"
                >
                    <i data-lucide="minus-circle" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span class="sm:inline lg:hidden xl:inline">Pengeluaran</span>
                </button>
                <button
                    type="button"
                    data-open-dialog="modal-payment"
                    data-tour="btn-quick-pay"
                    class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl bg-[#059669] px-2.5 sm:px-3.5 lg:px-3 xl:px-3.5 py-2 text-xs xl:text-sm font-semibold text-white shadow-sm shadow-[#059669]/25 hover:bg-[#047857] cursor-pointer whitespace-nowrap"
                >
                    <i data-lucide="plus-circle" class="h-4 w-4 shrink-0 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span class="sm:hidden lg:inline xl:hidden">Bayar</span>
                    <span class="hidden sm:inline lg:hidden xl:inline">Catat Bayar</span>
                </button>
                <button
                    type="button"
                    data-open-dialog="modal-help-guide"
                    data-tour="btn-help"
                    title="Panduan Pengguna & Tur Interaktif"
                    aria-label="Buka panduan pengguna dan tur interaktif"
                    class="inline-flex h-9.5 w-9.5 items-center justify-center rounded-xl border border-[#DCE9E2] bg-white text-[#047857] shadow-2xs hover:border-[#10B981] hover:bg-[#ECFDF5] cursor-pointer"
                >
                    <i data-lucide="help-circle" class="h-4 w-4" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    data-theme-toggle
                    title="Ganti Mode Terang / Gelap"
                    class="theme-toggle-btn inline-flex h-9.5 w-9.5 items-center justify-center rounded-xl border border-[#DCE9E2] bg-white text-[#475569] shadow-2xs hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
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
                <button
                    type="button"
                    data-open-dialog="modal-cluster-settings"
                    data-tour="btn-settings"
                    title="Pengaturan Cluster, Saldo Awal Kas & Link Transparansi"
                    aria-label="Pengaturan Cluster, Saldo Awal Kas dan Link Transparansi"
                    class="inline-flex h-9.5 w-9.5 xl:w-auto xl:px-3 items-center justify-center gap-1.5 rounded-xl border border-[#DCE9E2] bg-white text-xs font-semibold text-[#475569] shadow-2xs hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                >
                    <i data-lucide="settings-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span class="hidden xl:inline">Pengaturan</span>
                </button>
                @if (config('ipl.access_pin'))
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button
                            type="submit"
                            title="Kunci & Keluar"
                            aria-label="Kunci dan keluar dari aplikasi"
                            class="inline-flex h-9.5 w-9.5 items-center justify-center rounded-xl border border-[#DCE9E2] bg-white text-[#52606D] shadow-2xs hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                        >
                            <i data-lucide="log-out" class="h-4 w-4" aria-hidden="true"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </header>

    <main id="page-main" class="page-content mx-auto w-full max-w-[1760px] px-3.5 pt-4 pb-28 sm:px-6 sm:pt-7 lg:px-8 lg:pt-8 lg:pb-10 2xl:px-10">
        @if (session('success'))
            <div role="status" aria-live="polite" class="no-print mb-5 flex items-start gap-3 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3.5 text-sm text-[#047857]">
                <i data-lucide="check-circle-2" class="mt-0.5 h-5 w-5 shrink-0 text-[#059669]" aria-hidden="true"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="no-print mb-5 flex items-start gap-3 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3.5 text-sm text-[#B91C1C]">
                <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-[#DC2626]" aria-hidden="true"></i>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="no-print mb-5 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3.5 text-sm text-[#B91C1C]">
                <div class="flex items-center gap-2 font-bold">
                    <i data-lucide="alert-octagon" class="h-4 w-4 text-[#DC2626]" aria-hidden="true"></i>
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

    <footer class="hidden lg:block print:block mt-10 print:mt-1.5 border-t border-[#DCE9E2]/80 py-6 print:py-1 text-center text-xs print:text-[8.5px] text-[#64748B]">
        <div class="mx-auto flex w-full max-w-[1760px] items-center justify-between gap-2 px-6 lg:px-8 2xl:px-10 print:px-0">
            <span><strong>LokaIPL</strong> · Sistem Administrasi &amp; Kas Iuran Pengelolaan Lingkungan</span>
            <span class="font-numeric">Periode aktif: {{ $quickBilling->formatMonthLong($quickBilling->currentMonth()) }}</span>
        </div>
    </footer>

    {{-- Mobile App-Style Fixed Bottom Navigation Dock (< lg) --}}
    <nav aria-label="Navigasi bawah seluler" data-tour="mobile-dock" class="no-print mobile-dock lg:hidden">
        <div class="mx-auto grid max-w-xl grid-cols-5 gap-1">
            @foreach ($navItems as $item)
                @php $active = request()->routeIs($item['match']); @endphp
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

    {{-- Global Modal 1: Quick Input Pembayaran IPL Warga --}}
    <dialog id="modal-payment" class="modal-lg" closedby="any" aria-labelledby="modal-payment-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-payment-title" class="text-lg font-bold text-[#047857]">Catat Pembayaran IPL Warga</h1>
                <p class="text-xs text-[#52606D]">Input cepat 1 bulan, paket bayar di muka (6–24 bln berdiskon), atau tambahan dana pengembangan.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form
            action="{{ route('payments.store') }}"
            method="POST"
            id="form-payment-create"
            data-promo-6m-pct="{{ $quickClusterSetting->promo_6m_discount_percent ?? 5 }}"
            data-promo-12m-free="{{ $quickClusterSetting->promo_12m_free_months ?? 1 }}"
            class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4"
        >
            @csrf

            <div id="pay-batch-feedback" hidden role="status" aria-live="polite" class="rounded-xl border px-3.5 py-2.5 text-xs"></div>

            <div>
                <label for="pay-resident-search" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Warga / Unit Rumah <span class="text-[#DC2626]" aria-hidden="true">*</span>
                </label>
                <div class="combobox" data-searchable-select>
                    <select id="pay-resident-id" name="resident_id" required class="field-select">
                        <option value="">— Pilih Unit / Nama Warga —</option>
                        @foreach ($quickResidentOptions as $opt)
                            <option
                                value="{{ $opt['resident']->id }}"
                                data-unit="{{ $opt['resident']->unit_code }}"
                                data-payment-code="{{ $opt['resident']->payment_code ?? '' }}"
                                data-block="{{ $opt['resident']->block }}"
                                data-name="{{ $opt['resident']->name }}"
                                data-fee="{{ $opt['resident']->monthly_fee }}"
                                data-next-month="{{ $opt['next_payable_month'] }}"
                                data-last-paid="{{ $opt['effective_last_paid_label'] }}"
                                data-unpaid-count="{{ $opt['unpaid_count'] }}"
                                data-unpaid-labels="{{ implode(', ', $opt['compact_arrears_badges']) }}"
                            >
                                {{ $opt['resident']->unit_code }}{{ $opt['resident']->payment_code ? ' (#'.$opt['resident']->payment_code.')' : '' }} · {{ $opt['resident']->name }} ({{ $quickBilling->formatRupiah($opt['resident']->monthly_fee) }}/bln){{ $opt['unpaid_count'] > 0 ? " — Tunggakan {$opt['unpaid_count']} bln" : ' — Lunas' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <p id="pay-resident-hint" class="mt-1.5 text-xs text-[#52606D]">Ketik nomor rumah atau nama warga untuk mencari cepat, atau klik kolom untuk memilih dari daftar.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pay-billing-month" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Mulai Periode Bulan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="month"
                        id="pay-billing-month"
                        name="billing_month"
                        value="{{ $quickBilling->currentMonth() }}"
                        data-default-month="{{ $quickBilling->currentMonth() }}"
                        required
                        class="field-input font-numeric"
                    >
                </div>

                <div>
                    <label for="pay-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Tarif per Bulan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input
                            type="text"
                            id="pay-amount"
                            name="amount"
                            inputmode="numeric"
                            data-rupiah-input
                            value="{{ number_format((int) ($quickClusterSetting->default_monthly_fee ?? 200000), 0, ',', '.') }}"
                            data-default-fee="{{ (int) ($quickClusterSetting->default_monthly_fee ?? 200000) }}"
                            required
                            class="field-input field-input--with-prefix font-numeric"
                        >
                    </div>
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
                    <label for="pay-months-count" class="block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Jumlah Bulan Dibayar <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <span class="text-[11px] text-[#64748B]">Bebas 1–60 bln (ketik atau pilih cepat)</span>
                </div>

                @php
                    $promo6Pct = (int) ($quickClusterSetting->promo_6m_discount_percent ?? 5);
                    $promo12Free = (int) ($quickClusterSetting->promo_12m_free_months ?? 1);
                    $monthPresets = [
                        1 => '1 Bln',
                        2 => '2 Bln',
                        3 => '3 Bln',
                        4 => '4 Bln',
                        6 => $promo6Pct > 0 ? "6 Bln (-{$promo6Pct}%)" : '6 Bln',
                        12 => $promo12Free > 0 ? "12 Bln (Gratis {$promo12Free})" : '12 Bln',
                        24 => $promo12Free > 0 ? '24 Bln (Gratis '.($promo12Free * 2).')' : '24 Bln',
                    ];
                @endphp

                <div class="flex items-stretch gap-2">
                    <button
                        type="button"
                        data-months-step="-1"
                        aria-label="Kurangi 1 bulan"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-[#CBD8D2] bg-white text-lg font-bold text-[#334155] hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                    >
                        −
                    </button>
                    <div class="relative flex-1">
                        <input
                            type="number"
                            id="pay-months-count"
                            name="months_count"
                            min="1"
                            max="60"
                            step="1"
                            value="1"
                            inputmode="numeric"
                            required
                            class="field-input font-numeric text-center font-bold !pr-14"
                        >
                        <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-semibold text-[#64748B]" aria-hidden="true">Bulan</span>
                    </div>
                    <button
                        type="button"
                        data-months-step="1"
                        aria-label="Tambah 1 bulan"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-xl border border-[#CBD8D2] bg-white text-lg font-bold text-[#334155] hover:border-[#10B981] hover:text-[#047857] cursor-pointer"
                    >
                        +
                    </button>
                </div>

                <div class="mt-2 flex flex-wrap gap-1.5" role="group" aria-label="Pilihan cepat jumlah bulan">
                    @foreach ($monthPresets as $count => $label)
                        <button
                            type="button"
                            data-months-preset="{{ $count }}"
                            aria-pressed="{{ $count === 1 ? 'true' : 'false' }}"
                            class="month-preset-btn"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pay-discount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Diskon Bayar di Muka (Opsional)
                    </label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input
                            type="text"
                            id="pay-discount"
                            name="discount_amount"
                            inputmode="numeric"
                            data-rupiah-input
                            value="0"
                            class="field-input field-input--with-prefix font-numeric"
                        >
                    </div>
                    <p class="mt-1 text-[11px] text-[#64748B]">Otomatis terisi saat pilih paket 6/12/24 bln (tetap bisa diubah manual).</p>
                </div>

                <div>
                    <label for="pay-extra-fund" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Dana Pengembangan / Setoran Lebih
                    </label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input
                            type="text"
                            id="pay-extra-fund"
                            name="extra_fund_amount"
                            inputmode="numeric"
                            data-rupiah-input
                            value="0"
                            class="field-input field-input--with-prefix font-numeric"
                        >
                    </div>
                    <p class="mt-1 text-[11px] text-[#64748B]">Opsional jika warga setor lebih di atas tarif IPL untuk dana perbaikan.</p>
                </div>
            </div>

            <div id="pay-live-summary" class="rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3"></div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Metode Pembayaran</legend>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach (['Transfer Bank', 'Virtual Account', 'QRIS', 'Tunai', 'E-Wallet'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="pay-method-{{ $idx }}" name="payment_method" value="{{ $method }}" @checked($idx === 0)>
                            <label for="pay-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pay-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Tanggal Bayar <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input type="date" id="pay-date" name="paid_at" value="{{ now()->toDateString() }}" required class="field-input font-numeric">
                </div>
                <div>
                    <label for="pay-ref" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">No. Bukti / Referensi</label>
                    <input type="text" id="pay-ref" name="reference_code" placeholder="Opsional (misal no. transfer)" class="field-input font-numeric">
                </div>
            </div>

            <div>
                <label for="pay-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan (Opsional)</label>
                <input type="text" id="pay-notes" name="notes" placeholder="Misal: Transfer BCA a.n..." class="field-input">
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button
                    type="button"
                    id="pay-close-btn"
                    data-close-dialog
                    class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    Batal
                </button>
                <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-2">
                    <button
                        type="submit"
                        id="pay-submit-btn"
                        class="w-full sm:w-auto rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-2.5 min-h-[44px] text-sm font-bold text-[#047857] hover:bg-[#D1FAE5] cursor-pointer"
                    >
                        Simpan &amp; Tutup
                    </button>
                    <button
                        type="button"
                        id="pay-save-continue-btn"
                        title="Simpan tanpa menutup dialog (Ctrl+Enter) — cocok untuk input banyak warga beruntun"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
                    >
                        <i data-lucide="zap" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                        <span id="pay-save-continue-label">Simpan &amp; Lanjut</span>
                    </button>
                </div>
            </div>
        </form>
    </dialog>

    {{-- Global Modal 2: Quick Input Pengeluaran Kas --}}
    <dialog id="modal-expense" closedby="any" aria-labelledby="modal-expense-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-expense-title" class="text-lg font-bold text-[#C2410C]">Catat Pengeluaran Kas</h1>
                <p class="text-xs text-[#52606D]">Rekam biaya keamanan, kebersihan, PJU, perawatan fasilitas, atau operasional.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-expense-create" action="{{ route('expenses.store') }}" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf

            <div id="exp-batch-feedback" hidden role="status" aria-live="polite" class="rounded-xl border px-3.5 py-2.5 text-xs"></div>

            <div>
                <label for="exp-category" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Kategori Pengeluaran <span class="text-[#DC2626]" aria-hidden="true">*</span>
                </label>
                <select id="exp-category" name="expense_category_id" required class="field-select">
                    <option value="">— Pilih Kategori —</option>
                    @foreach ($quickExpenseCategories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="exp-title" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Uraian / Keperluan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                </label>
                <input type="text" id="exp-title" name="title" required placeholder="Misal: Honor Satpam / Tagihan Listrik PJU" class="field-input">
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
                    <label for="exp-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Tanggal Pengeluaran <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input type="date" id="exp-date" name="spent_at" value="{{ now()->toDateString() }}" required class="field-input font-numeric">
                </div>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Sumber Dana / Metode</legend>
                <div class="grid grid-cols-1 min-[380px]:grid-cols-3 gap-2">
                    @foreach (['Kas Tunai', 'Transfer Bank', 'QRIS'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="exp-method-{{ $idx }}" name="payment_method" value="{{ $method }}" @checked($idx === 0)>
                            <label for="exp-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="exp-vendor" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Penerima / Toko</label>
                    <input type="text" id="exp-vendor" name="vendor" placeholder="Misal: Koordinator Keamanan / PLN" class="field-input">
                </div>
                <div>
                    <label for="exp-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan</label>
                    <input type="text" id="exp-notes" name="notes" placeholder="No. nota / keterangan" class="field-input">
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" id="exp-close-btn" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2">
                    <button
                        type="submit"
                        id="exp-submit-btn"
                        class="w-full sm:w-auto rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#C2410C] hover:bg-[#FFEDD5] cursor-pointer"
                    >
                        Simpan &amp; Tutup
                    </button>
                    <button
                        type="button"
                        id="exp-save-continue-btn"
                        title="Simpan pengeluaran ini tanpa menutup menu agar cepat input nota berikutnya (Ctrl+Enter)"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#EA580C] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#C2410C] cursor-pointer"
                    >
                        <i data-lucide="zap" class="h-4 w-4 text-[#FFEDD5]" aria-hidden="true"></i>
                        <span id="exp-save-continue-label">Simpan &amp; Lanjut</span>
                    </button>
                </div>
            </div>
        </form>
    </dialog>

    {{-- Global Modal 3: Safe Delete Confirmation Dialog --}}
    <dialog id="modal-confirm-delete" closedby="any" aria-labelledby="confirm-delete-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="modal-scroll-body p-5 sm:p-6">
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

            <div id="confirm-delete-error" hidden role="alert" class="mt-4 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs font-medium text-[#B91C1C]"></div>

            <form id="form-confirm-delete" action="" method="POST" class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <div id="confirm-delete-extra-inputs" class="hidden" aria-hidden="true"></div>
                <button
                    type="button"
                    data-close-dialog
                    autofocus
                    class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="confirm-delete-submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#DC2626] px-4 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#B91C1C] cursor-pointer"
                >
                    <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                    <span id="confirm-delete-submit-label">Ya, Hapus</span>
                </button>
            </form>
        </div>
    </dialog>

    {{-- Global Modal 4: Pengaturan Cluster, Saldo Awal Kas & Penandatangan --}}
    <dialog id="modal-cluster-settings" class="modal-lg" closedby="any" aria-labelledby="modal-cluster-settings-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-cluster-settings-title" class="text-lg font-bold text-[#047857]">Pengaturan Cluster &amp; Saldo Awal Kas</h1>
                <p class="text-xs text-[#52606D]">Saldo awal kas &amp; identitas penandatangan otomatis dipakai di Laporan, Kwitansi, dan Laporan Resmi (TTD).</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form action="{{ route('cluster-settings.update') }}" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="cs-cluster-name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Nama Cluster / Perumahan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input type="text" id="cs-cluster-name" name="cluster_name" value="{{ $quickClusterSetting->cluster_name }}" required maxlength="120" class="field-input">
                </div>
                <div>
                    <label for="cs-bank-label" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Keterangan Rekening Bank
                    </label>
                    <input type="text" id="cs-bank-label" name="bank_account_label" value="{{ $quickClusterSetting->bank_account_label }}" maxlength="160" placeholder="Misal: Bank Mandiri Kas Cluster" class="field-input">
                </div>
            </div>

            <div class="rounded-xl border border-[#A7F3D0] bg-[#F4FDF9] p-4 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-[#047857]">Saldo Awal Kas (Pindahan Sebelum Pakai Aplikasi)</p>
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div>
                        <label for="cs-opening-cash" class="mb-1.5 block text-xs font-semibold text-[#334155]">Saldo Awal Tunai (Cash)</label>
                        <div class="input-group">
                            <span class="input-prefix" aria-hidden="true">Rp</span>
                            <input
                                type="text"
                                id="cs-opening-cash"
                                name="opening_cash_balance"
                                inputmode="numeric"
                                data-rupiah-input
                                value="{{ number_format((int) $quickClusterSetting->opening_cash_balance, 0, ',', '.') }}"
                                required
                                class="field-input field-input--with-prefix font-numeric bg-white"
                            >
                        </div>
                    </div>
                    <div>
                        <label for="cs-opening-bank" class="mb-1.5 block text-xs font-semibold text-[#334155]">Saldo Awal Rekening Bank</label>
                        <div class="input-group">
                            <span class="input-prefix" aria-hidden="true">Rp</span>
                            <input
                                type="text"
                                id="cs-opening-bank"
                                name="opening_bank_balance"
                                inputmode="numeric"
                                data-rupiah-input
                                value="{{ number_format((int) $quickClusterSetting->opening_bank_balance, 0, ',', '.') }}"
                                required
                                class="field-input field-input--with-prefix font-numeric bg-white"
                            >
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]/70 p-4 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-[#0369A1]">Tarif Default, Promo Bayar di Muka &amp; Cadangan</p>
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div>
                        <label for="cs-default-fee" class="mb-1.5 block text-xs font-semibold text-[#334155]">Tarif IPL Default / Bln</label>
                        <div class="input-group">
                            <span class="input-prefix" aria-hidden="true">Rp</span>
                            <input
                                type="text"
                                id="cs-default-fee"
                                name="default_monthly_fee"
                                inputmode="numeric"
                                data-rupiah-input
                                value="{{ number_format((int) ($quickClusterSetting->default_monthly_fee ?? 200000), 0, ',', '.') }}"
                                class="field-input field-input--with-prefix font-numeric bg-white"
                            >
                        </div>
                    </div>
                    <div>
                        <label for="cs-op-buffer" class="mb-1.5 block text-xs font-semibold text-[#334155]">Cadangan Wajib Operasional</label>
                        <div class="input-group">
                            <span class="input-prefix" aria-hidden="true">Rp</span>
                            <input
                                type="text"
                                id="cs-op-buffer"
                                name="operational_buffer_amount"
                                inputmode="numeric"
                                data-rupiah-input
                                value="{{ number_format((int) ($quickClusterSetting->operational_buffer_amount ?? 0), 0, ',', '.') }}"
                                class="field-input field-input--with-prefix font-numeric bg-white"
                            >
                        </div>
                    </div>
                    <div>
                        <label for="cs-promo-6m" class="mb-1.5 block text-xs font-semibold text-[#334155]">Diskon Paket 6 Bln (%)</label>
                        <input
                            type="number"
                            id="cs-promo-6m"
                            name="promo_6m_discount_percent"
                            min="0"
                            max="50"
                            value="{{ (int) ($quickClusterSetting->promo_6m_discount_percent ?? 5) }}"
                            class="field-input font-numeric bg-white"
                        >
                    </div>
                    <div>
                        <label for="cs-promo-12m" class="mb-1.5 block text-xs font-semibold text-[#334155]">Gratis Paket 12 Bln (Bln)</label>
                        <input
                            type="number"
                            id="cs-promo-12m"
                            name="promo_12m_free_months"
                            min="0"
                            max="6"
                            value="{{ (int) ($quickClusterSetting->promo_12m_free_months ?? 1) }}"
                            class="field-input font-numeric bg-white"
                        >
                    </div>
                </div>
                <p class="text-[11px] text-[#0369A1]/85">Isi <strong>Cadangan Wajib = 0</strong> untuk otomatis <strong>1× rata-rata biaya rutin bulanan</strong> saat menghitung Kelebihan Dana.</p>
            </div>

            <div>
                <label for="cs-payment-instruction" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                    Instruksi Transfer / Catatan Pesan WhatsApp (Opsional)
                </label>
                <textarea
                    id="cs-payment-instruction"
                    name="payment_instruction"
                    rows="2"
                    maxlength="500"
                    placeholder="Misal: Transfer ke BCA 123-456-7890 a.n. Kas Cluster Harmony 2 dengan menambahkan 3 digit Kode Bayar di akhir nominal."
                    class="field-textarea text-xs"
                >{{ $quickClusterSetting->payment_instruction }}</textarea>
                <p class="mt-1 text-[11px] text-[#64748B]">Otomatis disisipkan di akhir pesan tagihan WhatsApp (tab Tunggakan) dan Kwitansi WA.</p>
            </div>

            <div class="space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-[#475569]">Jabatan &amp; Nama Penandatangan Laporan Resmi</p>
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                    <div class="space-y-2 rounded-xl border border-[#E2ECE7] bg-[#FAFDFB] p-3">
                        <div>
                            <label for="cs-admin-title" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Jabatan 1</label>
                            <input type="text" id="cs-admin-title" name="admin_title" value="{{ $quickClusterSetting->admin_title ?: 'Admin IPL' }}" maxlength="80" placeholder="Admin IPL" class="field-input sm:!min-h-[38px] sm:!py-1.5 sm:!text-xs font-semibold">
                        </div>
                        <div>
                            <label for="cs-admin-name" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Nama Pejabat 1</label>
                            <input type="text" id="cs-admin-name" name="admin_name" value="{{ $quickClusterSetting->admin_name }}" maxlength="120" placeholder="Nama lengkap" class="field-input sm:!min-h-[38px] sm:!py-1.5 sm:!text-xs">
                        </div>
                    </div>
                    <div class="space-y-2 rounded-xl border border-[#E2ECE7] bg-[#FAFDFB] p-3">
                        <div>
                            <label for="cs-rt1-title" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Jabatan 2</label>
                            <input type="text" id="cs-rt1-title" name="chairman_rt1_title" value="{{ $quickClusterSetting->chairman_rt1_title ?: 'Ketua RT 001' }}" maxlength="80" placeholder="Ketua RT 001" class="field-input sm:!min-h-[38px] sm:!py-1.5 sm:!text-xs font-semibold">
                        </div>
                        <div>
                            <label for="cs-rt1-name" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Nama Pejabat 2</label>
                            <input type="text" id="cs-rt1-name" name="chairman_rt1_name" value="{{ $quickClusterSetting->chairman_rt1_name }}" maxlength="120" placeholder="Nama lengkap" class="field-input sm:!min-h-[38px] sm:!py-1.5 sm:!text-xs">
                        </div>
                    </div>
                    <div class="space-y-2 rounded-xl border border-[#E2ECE7] bg-[#FAFDFB] p-3">
                        <div>
                            <label for="cs-rt2-title" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Jabatan 3</label>
                            <input type="text" id="cs-rt2-title" name="chairman_rt2_title" value="{{ $quickClusterSetting->chairman_rt2_title ?: 'Ketua RT 002' }}" maxlength="80" placeholder="Ketua RT 002" class="field-input sm:!min-h-[38px] sm:!py-1.5 sm:!text-xs font-semibold">
                        </div>
                        <div>
                            <label for="cs-rt2-name" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Nama Pejabat 3</label>
                            <input type="text" id="cs-rt2-name" name="chairman_rt2_name" value="{{ $quickClusterSetting->chairman_rt2_name }}" maxlength="120" placeholder="Nama lengkap" class="field-input sm:!min-h-[38px] sm:!py-1.5 sm:!text-xs">
                        </div>
                    </div>
                </div>
            </div>

            @php
                $publicTransparencyUrl = route('public.transparency', ['token' => $quickClusterSetting->public_token]);
            @endphp
            <div class="rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                    <label for="cs-public-enabled" class="flex items-center gap-2.5 cursor-pointer">
                        <input
                            type="checkbox"
                            id="cs-public-enabled"
                            name="public_transparency_enabled"
                            value="1"
                            @checked($quickClusterSetting->public_transparency_enabled)
                            class="h-4 w-4 rounded accent-[#059669]"
                        >
                        <span class="text-xs sm:text-sm font-bold text-[#0F172A]">Aktifkan Halaman Transparansi Warga (Read-Only)</span>
                    </label>
                </div>
                <p class="text-[11px] text-[#52606D]">Bagikan link berikut ke grup WA warga agar mereka dapat memantau laporan kas &amp; status lunas unit tanpa bisa mengedit dan tanpa menampilkan nomor HP.</p>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <input type="text" readonly value="{{ $publicTransparencyUrl }}" aria-label="Link Transparansi Warga" class="field-input sm:!min-h-[38px] sm:!py-1.5 font-numeric sm:!text-xs bg-white text-[#334155]">
                    <div class="grid grid-cols-3 sm:flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            data-copy-wa="{{ $publicTransparencyUrl }}"
                            data-copy-toast="Link transparansi warga berhasil disalin!"
                            class="inline-flex min-h-[42px] sm:min-h-[38px] items-center justify-center gap-1 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] px-2.5 sm:px-3 py-1.5 text-xs font-bold text-[#047857] hover:bg-[#D1FAE5] cursor-pointer whitespace-nowrap"
                        >
                            <i data-lucide="copy" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                            <span>Salin</span>
                        </button>
                        <a
                            href="{{ $publicTransparencyUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[42px] sm:min-h-[38px] items-center justify-center gap-1 rounded-xl border border-[#CBD8D2] bg-white px-2.5 sm:px-3 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] whitespace-nowrap"
                        >
                            <i data-lucide="external-link" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                            <span>Buka</span>
                        </a>
                        <button
                            type="submit"
                            form="form-regen-public-token"
                            title="Acak ulang token link transparansi (link lama langsung nonaktif)"
                            class="inline-flex min-h-[42px] sm:min-h-[38px] items-center justify-center gap-1 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-2.5 sm:px-3 py-1.5 text-xs font-bold text-[#C2410C] hover:bg-[#FFEDD5] cursor-pointer whitespace-nowrap"
                        >
                            <i data-lucide="refresh-cw" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                            <span>Acak</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#475569]">Arsip &amp; Backup Data Mandiri</p>
                    <p class="mt-0.5 text-[11px] text-[#52606D]">Unduh salinan penuh seluruh data warga, pembayaran, pengeluaran, mutasi internal &amp; pengaturan (JSON).</p>
                </div>
                <a
                    href="{{ route('cluster-settings.backup') }}"
                    class="w-full sm:w-auto shrink-0 inline-flex min-h-[42px] sm:min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2 text-xs font-bold text-[#334155] hover:border-[#10B981] hover:text-[#047857]"
                >
                    <i data-lucide="download" class="h-3.5 w-3.5 text-[#059669]" aria-hidden="true"></i>
                    <span>Backup JSON</span>
                </a>
            </div>

            <div class="rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#475569]">Tampilan Tema Aplikasi</span>
                    <span id="theme-system-hint" class="text-[11px] text-[#64748B]">Mengikuti perangkat</span>
                </div>
                <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Pilih tema tampilan">
                    <div class="radio-pill">
                        <input type="radio" id="theme-opt-system" name="ui_theme_pref" value="system" data-theme-choice="system" checked>
                        <label for="theme-opt-system" class="!min-h-[38px] !text-xs">Sistem</label>
                    </div>
                    <div class="radio-pill">
                        <input type="radio" id="theme-opt-light" name="ui_theme_pref" value="light" data-theme-choice="light">
                        <label for="theme-opt-light" class="!min-h-[38px] !text-xs">Terang</label>
                    </div>
                    <div class="radio-pill">
                        <input type="radio" id="theme-opt-dark" name="ui_theme_pref" value="dark" data-theme-choice="dark">
                        <label for="theme-opt-dark" class="!min-h-[38px] !text-xs">Gelap</label>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#047857] cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
        <form id="form-regen-public-token" action="{{ route('cluster-settings.regenerate-token') }}" method="POST" class="hidden">
            @csrf
        </form>
    </dialog>
    {{-- Global Modal 5: Mutasi Internal (Tarik Tunai Bank -> Kas Tunai / Setor Tunai -> Bank) --}}
    <dialog id="modal-internal-transfer" closedby="any" aria-labelledby="modal-internal-transfer-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-internal-transfer-title" class="text-lg font-bold text-[#0369A1]">Mutasi Internal (Bank ↔ Kas Tunai)</h1>
                <p class="text-xs text-[#52606D]">Catat tarik tunai dari Bank ke Kas Tunai atau setor tunai ke Bank. Total kas gabungan tidak berubah.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-internal-transfer-create" action="{{ route('internal-transfers.store') }}" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf

            <div id="trf-batch-feedback" hidden role="status" aria-live="polite" class="rounded-xl border px-3.5 py-2.5 text-xs"></div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Arah Pemindahan Saldo <span class="text-[#DC2626]" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <div class="radio-pill">
                        <input type="radio" id="trf-dir-b2c" name="direction" value="bank_to_cash" checked>
                        <label for="trf-dir-b2c" class="!py-2.5">Tarik Tunai (Bank → Kas)</label>
                    </div>
                    <div class="radio-pill">
                        <input type="radio" id="trf-dir-c2b" name="direction" value="cash_to_bank">
                        <label for="trf-dir-c2b" class="!py-2.5">Setor Bank (Kas → Bank)</label>
                    </div>
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="trf-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Nominal Dipindahkan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input
                            type="text"
                            id="trf-amount"
                            name="amount"
                            inputmode="numeric"
                            data-rupiah-input
                            required
                            placeholder="1.500.000"
                            class="field-input field-input--with-prefix font-numeric"
                        >
                    </div>
                </div>
                <div>
                    <label for="trf-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">
                        Tanggal Mutasi <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input type="date" id="trf-date" name="transferred_at" value="{{ now()->toDateString() }}" required class="field-input font-numeric">
                </div>
            </div>

            <div>
                <label for="trf-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Keterangan / Keperluan</label>
                <input type="text" id="trf-notes" name="notes" placeholder="Misal: Tarik ATM BCA untuk kas tunai operasional / honor satpam" class="field-input">
            </div>

            <div class="rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] px-3.5 py-2.5 text-xs text-[#0369A1]">
                <strong>Info Akuntansi:</strong> Mutasi internal tidak dihitung sebagai pemasukan atau pengeluaran baru—hanya memindahkan posisi saldo antara <strong>Saldo Bank</strong> dan <strong>Saldo Kas (Tunai)</strong>.
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" id="trf-close-btn" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2">
                    <button type="submit" id="trf-submit-btn" class="w-full sm:w-auto rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#0369A1] hover:bg-[#E0F2FE] cursor-pointer">
                        Simpan &amp; Tutup
                    </button>
                    <button
                        type="button"
                        id="trf-save-continue-btn"
                        title="Simpan mutasi ini tanpa menutup menu (Ctrl+Enter)"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#0284C7] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white shadow-sm hover:bg-[#0369A1] cursor-pointer"
                    >
                        <i data-lucide="zap" class="h-4 w-4 text-[#E0F2FE]" aria-hidden="true"></i>
                        <span id="trf-save-continue-label">Simpan &amp; Lanjut</span>
                    </button>
                </div>
            </div>
        </form>
    </dialog>

    {{-- Global Modal 6: Pusat Panduan Pengguna & Tur Interaktif --}}
    <dialog id="modal-help-guide" class="modal-lg" closedby="any" aria-labelledby="modal-help-guide-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-help-guide-title" class="text-lg font-bold text-[#047857]">Panduan Cepat LokaIPL</h1>
                <p class="text-xs text-[#52606D]">Pelajari cara kerja aplikasi dalam 1 menit lewat tur interaktif atau ringkasan alur bendahara di bawah.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-scroll-body px-5 sm:px-6 py-5 space-y-4">
            {{-- Interactive Spotlight Tour CTA --}}
            <div class="rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#059669] text-white shadow-xs">
                        <i data-lucide="compass" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-[#047857]">Tur Interaktif Halaman Ini</p>
                        <p class="mt-0.5 text-xs text-[#334155]">Sistem akan menyorot tombol-tombol penting satu per satu langsung di layar Anda (bisa diulang kapan saja).</p>
                    </div>
                </div>
                <button
                    type="button"
                    data-start-tour
                    class="w-full sm:w-auto shrink-0 inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-[#059669] px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm hover:bg-[#047857] cursor-pointer"
                >
                    <i data-lucide="play" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                    <span>Mulai Tur (1 Menit)</span>
                </button>
            </div>

            {{-- 5 Core Bendahara Workflows --}}
            <div class="space-y-2.5">
                <p class="text-xs font-bold uppercase tracking-wider text-[#52606D]">Alur Rutin Bendahara / Admin IPL</p>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3.5">
                        <p class="text-xs font-bold text-[#047857]">1. Setup Awal &amp; Data Warga</p>
                        <p class="mt-1 text-xs text-[#52606D]">Buka <strong>Pengaturan</strong> untuk isi nama cluster, saldo awal kas, tarif default, dan nama penandatangan. Impor daftar warga dari CSV/Excel di tab <strong>Warga</strong>.</p>
                    </div>
                    <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3.5">
                        <p class="text-xs font-bold text-[#047857]">2. Catat Bayar Cepat (1–60 Bln)</p>
                        <p class="mt-1 text-xs text-[#52606D]">Klik <strong>Catat Bayar</strong>, ketik no. rumah atau 3 digit <strong>Kode Bayar</strong> (misal <code class="font-numeric font-bold">010</code>). Gunakan <strong>Simpan &amp; Lanjut</strong> (<code class="font-numeric">Ctrl+Enter</code>) untuk input banyak warga sekaligus.</p>
                    </div>
                    <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3.5">
                        <p class="text-xs font-bold text-[#C2410C]">3. Pengeluaran &amp; Mutasi Internal</p>
                        <p class="mt-1 text-xs text-[#52606D]">Catat biaya operasional lewat tombol <strong>Pengeluaran</strong>. Jika tarik tunai ATM atau setor tunai ke bank, catat di <strong>Mutasi Internal</strong> agar saldo Kas Tunai &amp; Bank tetap cocok.</p>
                    </div>
                    <div class="rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] p-3.5">
                        <p class="text-xs font-bold text-[#0369A1]">4. Tagih WA, Cetak &amp; Backup</p>
                        <p class="mt-1 text-xs text-[#52606D]">Kirim pengingat WA 1 klik di tab <strong>Tunggakan</strong>, cetak laporan TTD di <strong>Laporan Resmi (TTD)</strong>, bagikan <strong>Link Transparansi</strong> ke grup WA, dan unduh <strong>Backup JSON</strong> secara berkala.</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button
                    type="button"
                    data-show-onboarding-checklist
                    data-dashboard-url="{{ route('dashboard') }}"
                    class="w-full sm:w-auto inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl border border-[#DCE9E2] bg-white px-3.5 py-2 text-xs font-semibold text-[#047857] hover:bg-[#ECFDF5] cursor-pointer"
                >
                    <i data-lucide="sparkles" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Tampilkan Checklist Mulai Cepat</span>
                </button>
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl bg-[#0F172A] px-5 py-2.5 min-h-[42px] text-sm font-semibold text-white hover:bg-[#1E293B] cursor-pointer">
                    Mengerti, Tutup
                </button>
            </div>
        </div>
    </dialog>
    {{-- Accessible Top-Layer Toast Container & Screen-Reader Live Region --}}
    <div id="toast-region" role="region" aria-label="Notifikasi" class="toast-region no-print"></div>
    <div id="sr-announcer" class="sr-only" aria-live="polite" aria-atomic="true"></div>
</body>
</html>
