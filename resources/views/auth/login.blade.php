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
    <meta name="apple-mobile-web-app-title" content="LokaIPL">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · LokaIPL</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex items-center justify-center px-4 py-10 text-[#171B17]">
    <main class="w-full max-w-md">
        <div class="ledger-card overflow-hidden">
            {{-- Botanical Pine Header Band --}}
            <div class="treasury-hero rounded-none border-0 px-6 py-7 text-white">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/14 text-[#D7F2DF] backdrop-blur-xs">
                        <i data-lucide="landmark" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <span class="block font-['Fraunces',serif] text-xl font-bold tracking-tight">LokaIPL</span>
                        <span class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-[#D1FAE5]">Admin Kas &amp; Iuran IPL</span>
                    </div>
                </div>
                <h1 class="mt-5 font-['Fraunces',serif] text-2xl font-bold leading-snug text-white">
                    Buka Buku Kas IPL
                </h1>
                <p class="mt-1 text-xs text-white/75">
                    Masukkan PIN / kata sandi pribadi Anda untuk melihat laporan, tunggakan, dan mencatat transaksi.
                </p>
            </div>

            <div class="p-6 sm:p-7">
                @if (session('success'))
                    <div role="status" aria-live="polite" class="mb-4 flex items-center gap-2.5 rounded-xl border border-[#B8E2CE] bg-[#EDF8F2] px-3.5 py-2.5 text-xs font-semibold text-[#124532]">
                        <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0 text-[#1B7255]" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('info'))
                    <div role="status" aria-live="polite" class="mb-4 flex items-center gap-2.5 rounded-xl border border-[#E4DFD4] bg-[#F8F6F0] px-3.5 py-2.5 text-xs font-medium text-[#39403A]">
                        <i data-lucide="lock" class="h-4 w-4 shrink-0 text-[#133A2C]" aria-hidden="true"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="access-pin" class="block text-xs font-bold uppercase tracking-wider text-[#4B544C]">
                                PIN / Kata Sandi Akses <span class="text-[#C4462D]" aria-hidden="true">*</span>
                            </label>
                            <button
                                type="button"
                                id="toggle-pin-visibility"
                                aria-pressed="false"
                                aria-controls="access-pin"
                                class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold text-[#1B7255] hover:bg-[#E3F3EC] cursor-pointer"
                            >
                                <i data-lucide="eye" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                <span>Tampilkan</span>
                            </button>
                        </div>

                        <input
                            type="password"
                            id="access-pin"
                            name="pin"
                            required
                            autofocus
                            autocomplete="current-password"
                            enterkeyhint="done"
                            placeholder="Masukkan PIN pribadi Anda"
                            aria-describedby="pin-help @error('pin') pin-error @enderror"
                            @error('pin') aria-invalid="true" @enderror
                            class="field-input font-numeric tracking-widest"
                        >

                        @error('pin')
                            <p id="pin-error" role="alert" class="mt-1.5 text-xs font-semibold text-[#C4462D]">{{ $message }}</p>
                        @enderror

                        <p id="pin-help" class="mt-1.5 text-[11px] text-[#6B736C]">
                            Diatur melalui environment variable <code class="font-numeric text-[#133A2C]">IPL_ACCESS_PIN</code>.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#059669] px-5 py-3 text-sm font-bold text-white shadow-sm shadow-[#059669]/25 transition hover:bg-[#047857] cursor-pointer"
                    >
                        <i data-lucide="log-in" class="h-4 w-4 text-[#D1FAE5]" aria-hidden="true"></i>
                        <span>Masuk ke LokaIPL</span>
                    </button>
                </form>
            </div>
        </div>

        <p class="mt-5 text-center text-xs text-[#6B736C]">
            LokaIPL · Sistem Administrasi &amp; Kas Iuran Pengelolaan Lingkungan
        </p>
    </main>
</body>
</html>
