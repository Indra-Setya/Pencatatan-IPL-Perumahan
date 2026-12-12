import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';

function isElementVisible(selector) {
    if (!selector) {
        return true;
    }
    const el = document.querySelector(selector);
    if (!el) {
        return false;
    }
    const rect = el.getBoundingClientRect();
    const style = window.getComputedStyle(el);
    return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
}

function getStepsForPage(pathname) {
    const cleanPath = (pathname || '/').replace(/\/+$/, '') || '/';
    const isMobile = window.matchMedia('(max-width: 1023px)').matches;
    const navSelector = isMobile ? '[data-tour="mobile-dock"]' : '[data-tour="nav-bar"]';

    if (cleanPath === '/pembayaran') {
        return [
            {
                popover: {
                    title: 'Panduan Menu Pembayaran IPL',
                    description: 'Di sini Anda mencatat seluruh iuran masuk warga, mencetak kwitansi digital, dan memantau riwayat transfer.',
                },
            },
            {
                element: '[data-tour="btn-quick-pay"]',
                popover: {
                    title: 'Catat Bayar Cepat (1–60 Bulan)',
                    description: 'Ketik nomor rumah, nama, atau 3 digit Kode Bayar. Gunakan "Simpan & Lanjut" (Ctrl+Enter) untuk input puluhan warga sekaligus tanpa menutup modal.',
                    side: 'bottom',
                    align: 'end',
                },
            },
            {
                element: '[data-tour="payments-actions"]',
                popover: {
                    title: 'Impor PDF & Export CSV',
                    description: 'Punya laporan pemasukan format Excel-to-PDF? Gunakan Impor PDF untuk baca otomatis + pratinjau sebelum disimpan, atau Export CSV untuk arsip.',
                    side: 'bottom',
                    align: 'end',
                },
            },
            {
                element: '[data-tour="payments-filter"]',
                popover: {
                    title: 'Filter Instan Otomatis',
                    description: 'Ketik nama warga, blok, kode bayar, atau nomor kwitansi—daftar langsung tersaring otomatis tanpa perlu klik tombol cari.',
                    side: 'bottom',
                },
            },
            {
                element: '[data-tour="payments-table"]',
                popover: {
                    title: '1 Transfer = 1 Baris Rapi',
                    description: 'Pembayaran beberapa bulan sekaligus langsung dikelompokkan sesuai nominal transfer beserta pill bulan yang dibayar. Klik "Kwitansi" untuk kirim bukti via WhatsApp.',
                    side: 'top',
                },
            },
        ];
    }

    if (cleanPath === '/pengeluaran') {
        return [
            {
                popover: {
                    title: 'Panduan Menu Pengeluaran Kas',
                    description: 'Catat seluruh biaya operasional (satpam, sampah, PJU, perbaikan) agar laporan keuangan & saldo kas selalu sinkron.',
                },
            },
            {
                element: isMobile ? '[data-tour="expenses-add-mobile"]' : '[data-tour="btn-quick-expense"]',
                popover: {
                    title: 'Catat Pengeluaran Baru',
                    description: 'Pilih kategori, sumber dana (Kas Tunai atau Transfer Bank), nominal, dan tanggal. Saldo Kas Tunai & Bank otomatis terpotong akurat.',
                    side: 'bottom',
                },
            },
            {
                element: '[data-tour="expenses-categories"]',
                popover: {
                    title: 'Kelola Kategori Fleksibel',
                    description: 'Tambah kategori baru atau ubah nama, warna grafik, dan klasifikasi (C.1 Rutin vs C.2 Non-Rutin) kapan saja tanpa perlu ubah kode.',
                    side: 'bottom',
                },
            },
            {
                element: '[data-tour="expenses-filter"]',
                popover: {
                    title: 'Cari & Saring Pengeluaran',
                    description: 'Filter berdasarkan uraian/toko, bulan, atau kategori tertentu untuk audit cepat.',
                    side: 'bottom',
                },
            },
        ];
    }

    if (cleanPath === '/tunggakan') {
        return [
            {
                popover: {
                    title: 'Panduan Monitoring Tunggakan',
                    description: 'Sistem otomatis menghitung bulan yang belum lunas untuk setiap unit aktif sehingga Anda tidak perlu cek manual di Excel.',
                },
            },
            {
                element: '[data-tour="arrears-filter"]',
                popover: {
                    title: 'Filter Prioritas & Kode Bayar',
                    description: 'Saring unit menunggak ≥2 bulan, filter per blok, atau ketik 3 digit Kode Bayar / nomor WA warga.',
                    side: 'bottom',
                },
            },
            {
                element: '[data-tour="arrears-table"]',
                popover: {
                    title: 'Tagih WhatsApp 1 Klik & Catat Bayar',
                    description: 'Klik "Kirim WA" untuk mengirim pengingat otomatis lengkap dengan periode, nominal, dan instruksi transfer. Klik "Catat Bayar" untuk melunasi langsung.',
                    side: 'top',
                },
            },
        ];
    }

    if (cleanPath === '/warga') {
        return [
            {
                popover: {
                    title: 'Panduan Data Warga & Setup Tarif',
                    description: 'Kelola seluruh unit rumah, nomor WhatsApp, Kode Bayar unik (001–370), dan tarif IPL masing-masing unit.',
                },
            },
            {
                element: '[data-tour="residents-actions"]',
                popover: {
                    title: 'Ubah Tarif Massal & Impor Excel/CSV',
                    description: 'Gunakan "Impor" untuk memasukkan ratusan warga sekaligus dari CSV/Excel, dan "Ubah Tarif Massal" bila ada penyesuaian tarif IPL per blok atau seluruh cluster.',
                    side: 'bottom',
                },
            },
            {
                element: '[data-tour="residents-baseline"]',
                popover: {
                    title: 'Sinkronisasi Awal Tanpa Input Ulang',
                    description: 'Baru pindah dari Excel? Atur "Lunas s/d Bulan Lalu" dalam 1 klik agar sistem hanya menagih mulai bulan berjalan.',
                    side: 'bottom',
                },
            },
            {
                element: '[data-tour="residents-table"]',
                popover: {
                    title: 'Kontrol Per Unit',
                    description: 'Ubah status terakhir bayar per unit langsung di tabel, atau klik "Edit" untuk memperbarui nama, no. WA, kode bayar, dan tarif unit.',
                    side: 'top',
                },
            },
        ];
    }

    // Default: Laporan / Dashboard Utama
    return [
        {
            popover: {
                title: 'Selamat Datang di LokaIPL!',
                description: 'Tur singkat 1 menit ini akan mengenalkan tombol-tombol utama agar Anda langsung lancar mengelola kas & iuran IPL lingkungan.',
            },
        },
        {
            element: navSelector,
            popover: {
                title: '5 Menu Utama Aplikasi',
                description: 'Pindah cepat antara Laporan (Dashboard), Pembayaran, Pengeluaran, Tunggakan (dengan lencana jumlah unit belum lunas), dan Data Warga.',
                side: isMobile ? 'top' : 'bottom',
            },
        },
        {
            element: '[data-tour="btn-quick-pay"]',
            popover: {
                title: 'Catat Pembayaran IPL Kapan Saja',
                description: 'Tersedia di semua halaman! Mendukung input bebas 1–60 bulan, promo bayar di muka, dana pengembangan, serta tombol "Simpan & Lanjut" untuk input banyak warga sekaligus.',
                side: 'bottom',
                align: 'end',
            },
        },
        {
            element: '[data-tour="report-toolbar"]',
            popover: {
                title: 'Pilih Periode & Alat Laporan',
                description: 'Ganti bulan laporan, cetak Laporan Resmi bertanda tangan RT/RW, pantau Matriks 12 Bulan, catat Mutasi Internal (Bank ↔ Kas Tunai), atau unduh CSV.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="report-hero"]',
            popover: {
                title: 'Saldo Kas Akhir & Kepatuhan IPL',
                description: 'Menampilkan total saldo kas (otomatis terpecah antara Kas Tunai dan Bank) beserta persentase unit yang sudah lunas bulan ini.',
                side: 'bottom',
            },
        },
        {
            element: '[data-tour="report-surplus"]',
            popover: {
                title: 'Kelebihan Dana & Proyeksi 12 Bulan',
                description: 'Pisahkan dana perbaikan siap pakai dari dana titipan bayar di muka dan cadangan wajib operasional—siap dipresentasikan saat rapat warga.',
                side: 'top',
            },
        },
        {
            element: '[data-tour="btn-settings"]',
            popover: {
                title: 'Pengaturan Mandiri & Backup JSON',
                description: 'Atur nama cluster, saldo awal kas, tarif default, jabatan penandatangan, instruksi transfer WA, link transparansi warga (read-only), hingga Backup JSON penuh.',
                side: 'bottom',
                align: 'end',
            },
        },
        {
            element: '[data-tour="btn-help"]',
            popover: {
                title: 'Panduan Selalu Siap di Sini',
                description: 'Kapan saja ingin mengulang tur halaman ini atau membaca ringkasan alur bulanan bendahara, cukup klik tombol tanda tanya (?) ini.',
                side: 'bottom',
                align: 'end',
            },
        },
    ];
}

export function startAppTour(pathname = window.location.pathname) {
    const rawSteps = getStepsForPage(pathname);
    const validSteps = rawSteps.filter((step) => !step.element || isElementVisible(step.element));

    if (validSteps.length === 0) {
        return;
    }

    const driverObj = driver({
        showProgress: true,
        allowClose: true,
        animate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        smoothScroll: true,
        stagePadding: 8,
        stageRadius: 14,
        popoverClass: 'lokaipl-driver-popover',
        progressText: 'Langkah @{{current}} dari @{{total}}'.replaceAll('@', ''),
        nextBtnText: 'Lanjut →',
        prevBtnText: '← Kembali',
        doneBtnText: 'Selesai ✓',
        steps: validSteps,
        onDestroyed: () => {
            try {
                localStorage.setItem('lokaipl_tour_completed', '1');
            } catch {
                // Ignore storage errors
            }
        },
    });

    driverObj.drive();
}
