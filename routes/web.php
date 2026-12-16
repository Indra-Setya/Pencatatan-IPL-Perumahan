<?php

use App\Http\Controllers\ArrearsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClusterSettingController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InternalTransferController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PdfImportController;
use App\Http\Controllers\PublicTransparencyController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/transparansi/{token}', [PublicTransparencyController::class, 'show'])->name('public.transparency');

Route::middleware('ipl.access')->group(function (): void {
    Route::get('/', [ReportController::class, 'index'])->name('dashboard');

    Route::prefix('pembayaran')->name('payments.')->group(function (): void {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::post('/', [PaymentController::class, 'store'])->name('store');
        Route::post('/impor-pdf/pratinjau', [PdfImportController::class, 'preview'])->name('import-pdf.preview');
        Route::post('/impor-pdf/simpan', [PdfImportController::class, 'commit'])->name('import-pdf.commit');
        Route::get('/export-csv', [PaymentController::class, 'exportCsv'])->name('export-csv');
        Route::get('/cetak', [PaymentController::class, 'print'])->name('print');
        Route::delete('/hapus-massal', [PaymentController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::get('/{payment}/kwitansi', [PaymentController::class, 'receipt'])->name('receipt');
        Route::put('/{payment}', [PaymentController::class, 'update'])->name('update');
        Route::delete('/{payment}', [PaymentController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('pengeluaran')->name('expenses.')->group(function (): void {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::post('/', [ExpenseController::class, 'store'])->name('store');
        Route::get('/export-csv', [ExpenseController::class, 'exportCsv'])->name('export-csv');
        Route::get('/cetak', [ExpenseController::class, 'print'])->name('print');
        Route::delete('/hapus-massal', [ExpenseController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('kategori-pengeluaran')->name('expense-categories.')->group(function (): void {
        Route::post('/', [ExpenseCategoryController::class, 'store'])->name('store');
        Route::put('/{expenseCategory}', [ExpenseCategoryController::class, 'update'])->name('update');
        Route::delete('/{expenseCategory}', [ExpenseCategoryController::class, 'destroy'])->name('destroy');
    });

    Route::get('/tunggakan', [ArrearsController::class, 'index'])->name('arrears.index');
    Route::get('/tunggakan/export-csv', [ArrearsController::class, 'exportCsv'])->name('arrears.export-csv');

    Route::prefix('warga')->name('residents.')->group(function (): void {
        Route::get('/', [ResidentController::class, 'index'])->name('index');
        Route::post('/', [ResidentController::class, 'store'])->name('store');
        Route::get('/template-csv', [ResidentController::class, 'downloadTemplate'])->name('template-csv');
        Route::get('/export-csv', [ResidentController::class, 'exportCsv'])->name('export-csv');
        Route::post('/impor-csv', [ResidentController::class, 'importCsv'])->name('import-csv');
        Route::put('/{resident}', [ResidentController::class, 'update'])->name('update');
        Route::patch('/{resident}/last-paid', [ResidentController::class, 'updateLastPaid'])->name('last-paid');
        Route::post('/bulk-last-paid', [ResidentController::class, 'bulkSetLastPaid'])->name('bulk-last-paid');
        Route::post('/bulk-tarif', [ResidentController::class, 'bulkUpdateFee'])->name('bulk-fee');
        Route::delete('/{resident}', [ResidentController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('laporan')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/resmi', [ReportController::class, 'official'])->name('official');
        Route::get('/matriks', [ReportController::class, 'matrix'])->name('matrix');
        Route::get('/matriks/export-csv', [ReportController::class, 'exportMatrixCsv'])->name('matrix-csv');
        Route::get('/export-csv', [ReportController::class, 'exportCsv'])->name('export-csv');
    });

    Route::post('/mutasi-internal', [InternalTransferController::class, 'store'])->name('internal-transfers.store');
    Route::delete('/mutasi-internal/{internalTransfer}', [InternalTransferController::class, 'destroy'])->name('internal-transfers.destroy');

    Route::put('/pengaturan-kas', [ClusterSettingController::class, 'update'])->name('cluster-settings.update');
    Route::post('/pengaturan-kas/acak-token', [ClusterSettingController::class, 'regeneratePublicToken'])->name('cluster-settings.regenerate-token');
    Route::get('/pengaturan-kas/backup-json', [ClusterSettingController::class, 'downloadBackup'])->name('cluster-settings.backup');
});
