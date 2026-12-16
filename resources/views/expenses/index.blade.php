@extends('layouts.app')

@section('title', 'Pengeluaran Kas · LokaIPL')

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#EA580C]">Biaya Operasional Kas</p>
            <h1 class="page-title mt-1 font-bold text-[#0F172A]">
                Catatan Pengeluaran Kas
            </h1>
            <p class="mt-1 text-sm text-[#52606D]">
                Dokumentasikan seluruh pengeluaran keamanan, kebersihan, PJU, perawatan fasilitas, dan operasional lingkungan.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
            <button
                type="button"
                data-open-dialog="modal-categories"
                data-tour="expenses-categories"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-[#334155] shadow-2xs hover:bg-[#F1F5F9] cursor-pointer"
            >
                <i data-lucide="tag" class="h-4 w-4 shrink-0 text-[#059669]" aria-hidden="true"></i>
                <span>Kelola Kategori</span>
            </button>
            <a
                href="{{ route('expenses.print', request()->query()) }}"
                class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-[#EA580C] px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-[#EA580C]/20 hover:bg-[#C2410C]"
            >
                <i data-lucide="printer" class="h-4 w-4 shrink-0 text-[#FFEDD5]" aria-hidden="true"></i>
                <span>Cetak Daftar</span>
            </a>
            <a
                href="{{ route('expenses.export-csv', request()->query()) }}"
                class="col-span-2 sm:col-span-1 inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl border border-[#CBD8D2] bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-[#047857] shadow-2xs hover:bg-[#ECFDF5]"
            >
                <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Export CSV</span>
            </a>
            <button
                type="button"
                data-open-dialog="modal-expense"
                data-tour="expenses-add-mobile"
                class="col-span-2 sm:hidden inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-xl bg-[#0F172A] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#1E293B] cursor-pointer"
            >
                <i data-lucide="plus-circle" class="h-4 w-4 shrink-0 text-[#FFEDD5]" aria-hidden="true"></i>
                <span>Catat Pengeluaran</span>
            </button>
        </div>
    </div>

    {{-- Category Quick Breakdown Cards --}}
    <div class="mb-5 grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div data-reveal class="ledger-card ledger-card--interactive p-4 border-[#FED7AA] bg-gradient-to-br from-white to-[#FFF7ED]">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">Total Pengeluaran (Filter)</p>
            <p data-countup="{{ $filteredTotal }}" data-live-total-amount="{{ $filteredTotal }}" class="kpi-amount mt-1.5 font-bold text-[#EA580C]">{{ $billing->formatRupiah($filteredTotal) }}</p>
            <p class="mt-1 text-xs text-[#52606D]"><span data-live-total-count="{{ $filteredCount }}">{{ $filteredCount }}</span> transaksi tercatat</p>
        </div>

        @foreach ($categories->take(3) as $cat)
            @php $catSum = (int) ($categoryTotals[$cat->id] ?? 0); @endphp
            <div data-reveal class="ledger-card ledger-card--interactive p-4 flex flex-col justify-between">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: {{ $cat->color }}"></span>
                    <p class="truncate text-xs font-bold text-[#334155]">{{ $cat->name }}</p>
                </div>
                <p data-countup="{{ $catSum }}" class="mt-2 font-numeric text-base sm:text-lg font-bold text-[#0F172A]">{{ $billing->formatRupiah($catSum) }}</p>
                <p class="mt-0.5 text-[11px] text-[#64748B]">
                    {{ $filteredTotal > 0 ? round(($catSum / $filteredTotal) * 100, 1) : 0 }}% dari filter
                </p>
            </div>
        @endforeach
    </div>

    {{-- Filter Bar (Auto-Filter) --}}
    <div data-tour="expenses-filter" class="ledger-card p-4 mb-5">
        <search>
            <form action="{{ route('expenses.index') }}" method="GET" data-auto-filter class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
                <div class="{{ ($filters['q'] || $filters['month'] || $filters['category']) ? 'lg:col-span-5' : 'lg:col-span-6' }}">
                    <label for="exp-filter-q" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Cari Uraian / Toko</label>
                    <div class="input-group">
                        <i data-lucide="search" class="input-icon" aria-hidden="true"></i>
                        <input type="search" id="exp-filter-q" name="q" value="{{ $filters['q'] }}" placeholder="Ketik Satpam, Sampah, Listrik PJU, Taman..." class="field-input field-input--with-icon">
                    </div>
                </div>
                <div class="lg:col-span-3">
                    <label for="exp-filter-month" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Bulan</label>
                    <select id="exp-filter-month" name="month" class="field-select">
                        <option value="">Semua Bulan</option>
                        @foreach ($monthOptions as $m)
                            <option value="{{ $m }}" @selected($filters['month'] === $m)>{{ $billing->formatMonthShort($m) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label for="exp-filter-cat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#52606D]">Kategori</label>
                    <select id="exp-filter-cat" name="category" class="field-select">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) $filters['category'] === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($filters['q'] || $filters['month'] || $filters['category'])
                    <div class="lg:col-span-1">
                        <a href="{{ route('expenses.index') }}" class="w-full inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#CBD8D2] bg-white px-3 py-2.5 text-xs font-semibold text-[#475569] hover:bg-[#F1F5F9]">
                            Reset
                        </a>
                    </div>
                @endif
            </form>
        </search>
    </div>

    {{-- Expenses Table --}}
    <section data-reveal data-bulk-container data-bulk-delete-action="{{ route('expenses.bulk-destroy') }}" data-bulk-entity-label="catatan pengeluaran" class="ledger-card overflow-hidden">
        <div class="border-b border-[#E2ECE7] px-4 sm:px-5 py-3.5 sm:py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="expenses-table-title" class="text-sm font-bold text-[#0F172A]">Daftar Pengeluaran Kas</h2>
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5">
                <span
                    data-live-range-shown="{{ $expenses->count() }}"
                    data-live-range-total="{{ $expenses->total() }}"
                    data-live-range-label="data"
                    class="text-xs text-[#52606D]"
                >Menampilkan {{ $expenses->count() }} dari {{ $expenses->total() }} data</span>
                <form action="{{ route('expenses.index') }}" method="GET" data-auto-filter class="inline-flex items-center gap-1.5">
                    @foreach (request()->except(['per_page', 'page']) as $qKey => $qVal)
                        @if (is_string($qVal) && $qVal !== '')
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <label for="exp-per-page" class="text-[11px] font-semibold text-[#64748B]">Baris:</label>
                    <select id="exp-per-page" name="per_page" class="field-select field-select--compact !min-h-[32px] !py-1 !text-xs font-numeric font-semibold">
                        @foreach ([15, 25, 50, 100] as $optPerPage)
                            <option value="{{ $optPerPage }}" @selected(($perPage ?? 15) === $optPerPage)>{{ $optPerPage }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div tabindex="0" role="region" aria-labelledby="expenses-table-title" class="table-wrapper">
            <table class="ledger-table ledger-table--stack">
                <thead>
                    <tr>
                        <th scope="col" class="w-10 !pr-0">
                            <input type="checkbox" data-bulk-select-all aria-label="Pilih semua pengeluaran di halaman ini" class="h-4 w-4 rounded accent-[#EA580C] cursor-pointer">
                        </th>
                        <th scope="col">No. Ref</th>
                        <th scope="col">Uraian Pengeluaran</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Metode</th>
                        <th scope="col" class="text-right">Nominal</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr data-row-id="exp-{{ $expense->id }}" data-deletable-item>
                            <td data-label="Pilih" class="w-10 sm:!pr-0">
                                <input
                                    type="checkbox"
                                    value="{{ $expense->id }}"
                                    data-bulk-item="{{ $expense->id }}"
                                    aria-label="Pilih pengeluaran {{ $expense->title }}"
                                    class="h-4 w-4 rounded accent-[#EA580C] cursor-pointer"
                                >
                            </td>
                            <th scope="row" class="font-numeric text-xs font-semibold text-[#5D655E]">
                                {{ $expense->reference_number }}
                            </th>
                            <td data-label="Uraian">
                                <p class="font-semibold text-[#171B17]">{{ $expense->title }}</p>
                                @if ($expense->vendor || $expense->notes)
                                    <p class="text-xs text-[#6B736C]">
                                        {{ $expense->vendor }}{{ $expense->vendor && $expense->notes ? ' · ' : '' }}{{ $expense->notes }}
                                    </p>
                                @endif
                            </td>
                            <td data-label="Kategori">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#DCE9E2] bg-[#F8FBF9] px-2.5 py-1 text-xs font-semibold text-[#334155]">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $expense->category->color }}"></span>
                                    <span>{{ $expense->category->name }}</span>
                                </span>
                            </td>
                            <td data-label="Tanggal" class="font-numeric text-xs text-[#334155]">
                                {{ $expense->spent_at->format('d/m/Y') }}
                            </td>
                            <td data-label="Metode">
                                <span class="inline-flex rounded-lg bg-[#EFF6F3] px-2.5 py-1 text-xs font-semibold text-[#334155]">
                                    {{ $expense->payment_method }}
                                </span>
                            </td>
                            <td data-label="Nominal" class="text-right font-numeric font-bold text-[#EA580C]">
                                {{ $billing->formatRupiah($expense->amount) }}
                            </td>
                            <td data-label="Aksi" class="mobile-cell-stack text-right">
                                <div class="flex flex-wrap lg:flex-nowrap items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        data-open-dialog="modal-edit-expense"
                                        data-action="{{ route('expenses.update', $expense) }}"
                                        data-category="{{ $expense->expense_category_id }}"
                                        data-title="{{ $expense->title }}"
                                        data-amount="{{ $expense->amount }}"
                                        data-date="{{ $expense->spent_at->toDateString() }}"
                                        data-method="{{ $expense->payment_method }}"
                                        data-vendor="{{ $expense->vendor }}"
                                        data-notes="{{ $expense->notes }}"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-[#CBD8D2] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#334155] hover:bg-[#F1F5F9] cursor-pointer"
                                    >
                                        <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                        <span>Ubah</span>
                                    </button>
                                    <button
                                        type="button"
                                        data-open-dialog="modal-confirm-delete"
                                        data-delete-action="{{ route('expenses.destroy', $expense) }}"
                                        data-delete-label="pengeluaran &quot;{{ $expense->title }}&quot; ({{ $billing->formatRupiah($expense->amount) }})"
                                        class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-[#FECACA] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                        aria-label="Hapus pengeluaran {{ $expense->title }}"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-sm text-[#5D655E]">
                                Belum ada data pengeluaran yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="border-t border-[#E2ECE7] bg-[#FAFDFB] px-5 py-4">
                {{ $expenses->links() }}
            </div>
        @endif
    </section>

    {{-- Floating Bulk Action Bar (Only visible when >= 1 row selected) --}}
    <div data-bulk-bar hidden role="region" aria-label="Aksi massal pengeluaran" class="bulk-action-bar no-print">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-[#EA580C] px-2 font-numeric text-xs font-bold text-white" data-bulk-count>0</span>
            <span class="text-xs sm:text-sm font-semibold text-[#0F172A]">pengeluaran dipilih</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" data-bulk-clear class="rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 min-h-[38px] text-xs font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                Batal Pilih
            </button>
            <button type="button" data-bulk-delete-trigger class="inline-flex items-center gap-1.5 rounded-xl bg-[#DC2626] px-3.5 py-2 min-h-[38px] text-xs font-bold text-white shadow-xs hover:bg-[#B91C1C] cursor-pointer">
                <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Hapus Terpilih</span>
            </button>
        </div>
    </div>

    {{-- Edit Expense Native Dialog (Bottom-sheet on mobile) --}}
    <dialog id="modal-edit-expense" closedby="any" aria-labelledby="modal-edit-expense-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <h1 id="modal-edit-expense-title" class="text-lg font-bold text-[#C2410C]">Ubah Data Pengeluaran</h1>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <form id="form-edit-expense" action="" method="POST" class="overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit-exp-category" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Kategori</label>
                <select id="edit-exp-category" name="expense_category_id" required class="field-select">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="edit-exp-title" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Uraian</label>
                <input type="text" id="edit-exp-title" name="title" required class="field-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-exp-amount" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Nominal</label>
                    <div class="input-group">
                        <span class="input-prefix" aria-hidden="true">Rp</span>
                        <input type="text" id="edit-exp-amount" name="amount" inputmode="numeric" data-rupiah-input required class="field-input field-input--with-prefix font-numeric">
                    </div>
                </div>
                <div>
                    <label for="edit-exp-date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Tanggal</label>
                    <input type="date" id="edit-exp-date" name="spent_at" required class="field-input font-numeric">
                </div>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Metode</legend>
                <div class="grid grid-cols-1 min-[380px]:grid-cols-3 gap-2">
                    @foreach (['Kas Tunai', 'Transfer Bank', 'QRIS'] as $idx => $method)
                        <div class="radio-pill">
                            <input type="radio" id="edit-exp-method-{{ $idx }}" name="payment_method" value="{{ $method }}">
                            <label for="edit-exp-method-{{ $idx }}">{{ $method }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-exp-vendor" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Toko / Penyedia</label>
                    <input type="text" id="edit-exp-vendor" name="vendor" class="field-input">
                </div>
                <div>
                    <label for="edit-exp-notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#475569]">Catatan</label>
                    <input type="text" id="edit-exp-notes" name="notes" class="field-input">
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 border-t border-[#E2ECE7] pt-4">
                <button type="button" data-close-dialog class="w-full sm:w-auto rounded-xl border border-[#CBD8D2] bg-white px-4 py-2.5 min-h-[44px] text-sm font-semibold text-[#475569] hover:bg-[#F1F5F9] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="w-full sm:w-auto rounded-xl bg-[#059669] px-5 py-2.5 min-h-[44px] text-sm font-semibold text-white hover:bg-[#047857] cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </dialog>

    {{-- Manage Expense Categories Native Dialog (Bottom-sheet on mobile) --}}
    <dialog id="modal-categories" class="modal-lg" closedby="any" aria-labelledby="modal-categories-title">
        <div class="sm:hidden mx-auto mt-2.5 h-1.5 w-11 rounded-full bg-[#CBD8D2]" aria-hidden="true"></div>
        <div class="flex items-center justify-between gap-3 border-b border-[#E2ECE7] px-5 sm:px-6 py-4">
            <div class="min-w-0">
                <h1 id="modal-categories-title" class="text-lg font-bold text-[#0F172A]">Kelola Kategori Pengeluaran</h1>
                <p class="text-xs text-[#52606D]">Tambah, ubah nama/warna/klasifikasi, atau hapus kategori yang belum dipakai transaksi.</p>
            </div>
            <button type="button" data-close-dialog aria-label="Tutup dialog" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-[#52606D] hover:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <div class="modal-scroll-body overflow-y-auto px-5 sm:px-6 py-5 space-y-5">
            <form action="{{ route('expense-categories.store') }}" method="POST" class="rounded-xl border border-[#CBE7DA] bg-[#F4FDF9] p-4 space-y-3">
                @csrf
                <div>
                    <label for="new-cat-name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-[#047857]">Nama Kategori Baru</label>
                    <input type="text" id="new-cat-name" name="name" required maxlength="80" placeholder="Misal: Gas LPG & Galon, Keamanan Tambahan" class="field-input bg-white">
                </div>

                <fieldset>
                    <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#047857]">Klasifikasi Laporan Resmi</legend>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="radio-pill">
                            <input type="radio" id="new-cat-type-rutin" name="group_type" value="rutin" checked>
                            <label for="new-cat-type-rutin">C.1 Pengeluaran Rutin</label>
                        </div>
                        <div class="radio-pill">
                            <input type="radio" id="new-cat-type-nonrutin" name="group_type" value="non_rutin">
                            <label for="new-cat-type-nonrutin">C.2 Non-Rutin / Insidental</label>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#047857]">Pilih Warna Grafik</legend>
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                        @foreach (['#10B981', '#0EA5E9', '#F59E0B', '#F97316', '#8B5CF6', '#EC4899'] as $idx => $hex)
                            <div class="radio-pill">
                                <input type="radio" id="new-cat-color-{{ $idx }}" name="color" value="{{ $hex }}" @checked($idx === 0)>
                                <label for="new-cat-color-{{ $idx }}" class="!min-h-[38px]">
                                    <span class="h-5 w-5 rounded-full border-2 border-white shadow-xs" style="background-color: {{ $hex }}"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <button type="submit" class="w-full rounded-xl bg-[#059669] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#047857] cursor-pointer">
                    + Tambah Kategori
                </button>
            </form>

            <div>
                <h2 class="mb-2.5 text-xs font-bold uppercase tracking-wider text-[#52606D]">Daftar Kategori Saat Ini ({{ $categories->count() }})</h2>
                <ul class="divide-y divide-[#EEF4F1] rounded-xl border border-[#E2ECE7] bg-white">
                    @foreach ($categories as $cat)
                        <li data-deletable-item class="px-3.5 py-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $cat->color }}"></span>
                                    <span class="truncate text-sm font-semibold text-[#0F172A]">{{ $cat->name }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold {{ ($cat->group_type ?? 'rutin') === 'non_rutin' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#ECFDF5] text-[#047857]' }}">
                                        {{ ($cat->group_type ?? 'rutin') === 'non_rutin' ? 'Non-Rutin' : 'Rutin' }}
                                    </span>
                                    <span class="shrink-0 rounded-full bg-[#F1F5F9] px-2 py-0.5 font-numeric text-[10px] font-semibold text-[#52606D]">
                                        {{ $cat->expenses_count }} trx
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($cat->expenses_count === 0)
                                        <button
                                            type="button"
                                            data-open-dialog="modal-confirm-delete"
                                            data-delete-action="{{ route('expense-categories.destroy', $cat) }}"
                                            data-delete-label="kategori &quot;{{ $cat->name }}&quot;"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#FECACA] bg-white px-2 py-1 text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] cursor-pointer"
                                        >
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                            <span>Hapus</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <details class="mt-2 group">
                                <summary class="inline-flex items-center gap-1 text-[11px] font-bold text-[#047857] hover:underline cursor-pointer select-none">
                                    <i data-lucide="pencil" class="h-3 w-3" aria-hidden="true"></i>
                                    <span>Ubah nama, warna, atau klasifikasi</span>
                                </summary>
                                <form action="{{ route('expense-categories.update', $cat) }}" method="POST" class="mt-2.5 grid grid-cols-2 sm:grid-cols-12 gap-2 rounded-xl border border-[#DCE9E2] bg-[#F8FBF9] p-2.5">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-span-2 sm:col-span-5">
                                        <label for="cat-name-{{ $cat->id }}" class="sr-only">Nama kategori</label>
                                        <input type="text" id="cat-name-{{ $cat->id }}" name="name" value="{{ $cat->name }}" required maxlength="80" class="field-input sm:!min-h-[36px] sm:!py-1 sm:!text-xs bg-white">
                                    </div>
                                    <div class="col-span-2 sm:col-span-3">
                                        <label for="cat-type-{{ $cat->id }}" class="sr-only">Klasifikasi</label>
                                        <select id="cat-type-{{ $cat->id }}" name="group_type" class="field-select sm:!min-h-[36px] sm:!py-1 sm:!text-xs bg-white">
                                            <option value="rutin" @selected(($cat->group_type ?? 'rutin') === 'rutin')>Rutin (C.1)</option>
                                            <option value="non_rutin" @selected(($cat->group_type ?? 'rutin') === 'non_rutin')>Non-Rutin (C.2)</option>
                                        </select>
                                    </div>
                                    <div class="col-span-1 sm:col-span-2 flex items-center">
                                        <label for="cat-color-{{ $cat->id }}" class="sr-only">Warna</label>
                                        <input type="color" id="cat-color-{{ $cat->id }}" name="color" value="{{ $cat->color }}" class="h-11 sm:h-9 w-full rounded-lg border border-[#CBD8D2] bg-white p-1 cursor-pointer">
                                    </div>
                                    <div class="col-span-1 sm:col-span-2">
                                        <button type="submit" class="w-full min-h-[44px] sm:min-h-[36px] rounded-lg bg-[#059669] px-2.5 py-1.5 text-xs font-bold text-white hover:bg-[#047857] cursor-pointer">
                                            Simpan
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </dialog>
@endsection
