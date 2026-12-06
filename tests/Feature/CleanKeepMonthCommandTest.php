<?php

namespace Tests\Feature;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleanKeepMonthCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_keep_month_removes_pdf_and_old_data_while_preserving_current_month_entries(): void
    {
        $currentMonth = now()->format('Y-m');
        $currentDate = now()->format('Y-m-d');

        ClusterSetting::query()->create([
            'cluster_name' => 'Cluster Harmony',
            'bank_account_label' => 'BCA 123',
            'opening_cash_balance' => 500000,
            'opening_bank_balance' => 1000000,
        ]);

        $category = ExpenseCategory::query()->create([
            'name' => 'Operasional & ATK',
            'slug' => 'operasional-atk',
            'group_type' => 'rutin',
            'color' => '#f59e0b',
        ]);

        // PDF-imported resident who ONLY paid in Nov 2025 (should be deleted in fresh mode)
        $pdfOnlyResident = Resident::query()->create([
            'unit_code' => 'B1-11',
            'block' => 'Blok B1',
            'name' => 'Warga PDF Lama',
            'monthly_fee' => 200000,
            'start_billing_month' => '2025-11',
            'last_paid_month' => '2025-11',
            'is_active' => true,
            'notes' => 'Dibuat otomatis dari impor PDF',
        ]);

        // PDF-imported resident who ALSO has a manual payment in current month (MUST be kept!)
        $pdfWithCurrentResident = Resident::query()->create([
            'unit_code' => 'B1-18',
            'block' => 'Blok B1',
            'name' => 'Warga Bayar Bulan Ini',
            'monthly_fee' => 200000,
            'start_billing_month' => '2025-11',
            'last_paid_month' => '2025-11',
            'is_active' => true,
            'notes' => 'Dibuat otomatis dari impor PDF',
        ]);

        // Non-IPL dummy resident from PDF (should always be deleted)
        $nonIplResident = Resident::query()->create([
            'unit_code' => 'LAIN-2511-01',
            'block' => 'Kas Lainnya',
            'name' => 'Sumbangan Pos',
            'monthly_fee' => 500000,
            'start_billing_month' => '2025-11',
            'last_paid_month' => '2025-11',
            'is_active' => false,
            'notes' => 'Pemasukan Non-IPL (otomatis dari impor PDF)',
        ]);

        IplPayment::query()->create([
            'receipt_number' => 'IPL-202511-0001',
            'resident_id' => $pdfOnlyResident->id,
            'billing_month' => '2025-11',
            'amount' => 200000,
            'paid_at' => '2025-11-10',
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'PDF-IMP',
        ]);

        IplPayment::query()->create([
            'receipt_number' => 'IPL-202511-0002',
            'resident_id' => $pdfWithCurrentResident->id,
            'billing_month' => '2025-11',
            'amount' => 200000,
            'paid_at' => '2025-11-12',
            'payment_method' => 'Tunai',
            'reference_code' => 'PDF-IMP',
        ]);

        IplPayment::query()->create([
            'receipt_number' => 'IPL-202511-0003',
            'resident_id' => $nonIplResident->id,
            'billing_month' => '2025-11',
            'amount' => 500000,
            'paid_at' => '2025-11-15',
            'payment_method' => 'Tunai',
            'reference_code' => 'PDF-IMP',
        ]);

        // Current-month manual payment (MUST be kept!)
        $keptPayment = IplPayment::query()->create([
            'receipt_number' => 'IPL-CURRENT-0001',
            'resident_id' => $pdfWithCurrentResident->id,
            'billing_month' => $currentMonth,
            'amount' => 200000,
            'paid_at' => $currentDate,
            'payment_method' => 'Transfer Bank',
            'reference_code' => null,
        ]);

        // Old expense (should be deleted)
        Expense::query()->create([
            'reference_number' => 'OUT-202511-0001',
            'expense_category_id' => $category->id,
            'title' => 'Bensin November 2025',
            'amount' => 600000,
            'spent_at' => '2025-11-26',
            'payment_method' => 'Kas Tunai',
        ]);

        // Current-month expense (MUST be kept!)
        $keptExpense = Expense::query()->create([
            'reference_number' => 'OUT-CURRENT-0001',
            'expense_category_id' => $category->id,
            'title' => 'Token Listrik Pos Bulan Ini',
            'amount' => 150000,
            'spent_at' => $currentDate,
            'payment_method' => 'Kas Tunai',
        ]);

        // Dry run must NOT modify anything
        $this->artisan('ipl:clean-keep-month', ['--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(4, IplPayment::query()->count());
        $this->assertSame(2, Expense::query()->count());
        $this->assertSame(3, Resident::query()->count());

        // Real run
        $this->artisan('ipl:clean-keep-month', ['--reset-opening' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(1, IplPayment::query()->count());
        $this->assertDatabaseHas('ipl_payments', ['id' => $keptPayment->id]);
        $this->assertSame(1, Expense::query()->count());
        $this->assertDatabaseHas('expenses', ['id' => $keptExpense->id]);

        $this->assertSame(1, Resident::query()->count());
        $pdfWithCurrentResident->refresh();
        $this->assertSame($currentMonth, $pdfWithCurrentResident->start_billing_month);
        $this->assertSame($currentMonth, $pdfWithCurrentResident->last_paid_month);

        $setting = ClusterSetting::query()->firstOrFail();
        $this->assertSame(0, $setting->opening_cash_balance);
        $this->assertSame(0, $setting->opening_bank_balance);
    }

    public function test_clean_keep_month_with_keep_residents_preserves_active_roster_and_resets_billing_start(): void
    {
        $currentMonth = now()->format('Y-m');

        $activePdfResident = Resident::query()->create([
            'unit_code' => 'B1-11',
            'block' => 'Blok B1',
            'name' => 'Pak Kam Gwan Soen',
            'monthly_fee' => 200000,
            'start_billing_month' => '2025-11',
            'last_paid_month' => '2025-11',
            'is_active' => true,
            'notes' => 'Dibuat otomatis dari impor PDF',
        ]);

        $inactiveNonIpl = Resident::query()->create([
            'unit_code' => 'LAIN-2511-01',
            'block' => 'Kas Lainnya',
            'name' => 'Non IPL',
            'monthly_fee' => 300000,
            'start_billing_month' => '2025-11',
            'last_paid_month' => '2025-11',
            'is_active' => false,
            'notes' => 'Pemasukan Non-IPL (otomatis dari impor PDF)',
        ]);

        IplPayment::query()->create([
            'receipt_number' => 'IPL-202511-0001',
            'resident_id' => $activePdfResident->id,
            'billing_month' => '2025-11',
            'amount' => 200000,
            'paid_at' => '2025-11-10',
            'payment_method' => 'Tunai',
            'reference_code' => 'PDF-IMP',
        ]);

        IplPayment::query()->create([
            'receipt_number' => 'IPL-202511-0002',
            'resident_id' => $inactiveNonIpl->id,
            'billing_month' => '2025-11',
            'amount' => 300000,
            'paid_at' => '2025-11-10',
            'payment_method' => 'Tunai',
            'reference_code' => 'PDF-IMP',
        ]);

        $this->artisan('ipl:clean-keep-month', ['--keep-residents' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(0, IplPayment::query()->count());
        $this->assertSame(1, Resident::query()->count());
        $activePdfResident->refresh();
        $this->assertSame($currentMonth, $activePdfResident->start_billing_month);
        $this->assertNull($activePdfResident->last_paid_month);
    }
}
