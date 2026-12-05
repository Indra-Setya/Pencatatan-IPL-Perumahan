<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IplSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['ipl_authenticated' => true]);
    }

    public function test_all_admin_pages_render_successfully(): void
    {
        ExpenseCategory::factory()->create(['name' => 'Keamanan & Satpam', 'color' => '#10B981']);
        Resident::factory()->create([
            'unit_code' => 'A-01',
            'block' => 'Blok A',
            'name' => 'Hendra Wijaya',
            'monthly_fee' => 200000,
            'last_paid_month' => now()->subMonth()->format('Y-m'),
        ]);

        $this->get(route('dashboard'))->assertOk()->assertSee('Ringkasan Keuangan Lingkungan');
        $this->get(route('payments.index'))->assertOk()->assertSee('Riwayat Pembayaran IPL');
        $this->get(route('expenses.index'))->assertOk()->assertSee('Catatan Pengeluaran Kas');
        $this->get(route('arrears.index'))->assertOk()->assertSee('Monitoring Tunggakan IPL Warga');
        $this->get(route('residents.index'))->assertOk()->assertSee('Data Warga');
        $this->get(route('reports.index'))->assertOk()->assertSee('Laporan Keuangan');
    }

    public function test_resident_paid_until_last_month_shows_current_month_unpaid_and_clears_when_paid(): void
    {
        $lastMonth = now()->subMonth()->format('Y-m');
        $currentMonth = now()->format('Y-m');

        $resident = Resident::factory()->create([
            'unit_code' => 'B-02',
            'block' => 'Blok B',
            'name' => 'Siti Rahmawati',
            'monthly_fee' => 200000,
            'start_billing_month' => now()->subMonths(5)->format('Y-m'),
            'last_paid_month' => $lastMonth,
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $before = $service->getResidentBillingSummary($resident);

        $this->assertSame([$currentMonth], $before['unpaid_months']);
        $this->assertSame(200000, $before['total_arrears']);
        $this->assertSame('belum_bayar', $before['status']);

        $this->post(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => $currentMonth,
            'months_count' => 1,
            'amount' => '200.000',
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'BCA-9988',
            'notes' => 'Transfer BCA',
        ])->assertRedirect();

        $payment = IplPayment::query()->where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame(200000, $payment->amount);
        $this->assertSame('BCA-9988', $payment->reference_code);

        // Edit existing payment
        $this->put(route('payments.update', $payment), [
            'amount' => '225.000',
            'paid_at' => now()->toDateString(),
            'payment_method' => 'QRIS',
            'reference_code' => 'QR-1122',
            'notes' => 'Revisi nominal',
        ])->assertRedirect();

        $this->assertSame(225000, $payment->fresh()->amount);
        $this->assertSame('QRIS', $payment->fresh()->payment_method);

        $resident->refresh()->load('payments');
        $after = $service->getResidentBillingSummary($resident);

        $this->assertSame([], $after['unpaid_months']);
        $this->assertSame(0, $after['total_arrears']);
        $this->assertSame('lunas', $after['status']);
    }

    public function test_multi_year_resident_arrears_collapse_past_years_and_support_12_month_payment(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B-03',
            'monthly_fee' => 200000,
            'start_billing_month' => '2023-01',
            'last_paid_month' => '2022-12',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $before = $service->getResidentBillingSummary($resident, '2026-03');

        $this->assertSame(['2023', '2024', '2025', 'Jan 26', 'Feb 26', 'Mar 26'], $before['compact_arrears_badges']);
        $this->assertSame(39, $before['unpaid_count']);
        $this->assertSame(7800000, $before['total_arrears']);

        // Pay full year 2023 (12 months) in 1 click
        $this->post(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => '2023-01',
            'months_count' => 12,
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
        ])->assertRedirect();

        $resident->refresh()->load('payments');
        $after = $service->getResidentBillingSummary($resident, '2026-03');
        $this->assertSame(['2024', '2025', 'Jan 26', 'Feb 26', 'Mar 26'], $after['compact_arrears_badges']);

        // Duplicate payment blocked
        $this->post(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => '2023-06',
            'months_count' => 1,
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Tunai',
        ])->assertSessionHasErrors('billing_month');
    }

    public function test_expenses_categories_bulk_last_paid_production_seeder_and_csv_export(): void
    {
        $this->seed(ProductionSeeder::class);

        $this->assertSame(6, ExpenseCategory::query()->count());
        $this->assertSame(0, Resident::query()->count());
        $this->assertSame(0, IplPayment::query()->count());
        $this->assertSame(0, Expense::query()->count());

        // Custom category add + delete protection
        $this->post(route('expense-categories.store'), [
            'name' => 'Dana Renovasi Pos',
            'color' => '#10B981',
        ])->assertRedirect();

        $category = ExpenseCategory::query()->where('name', 'Dana Renovasi Pos')->firstOrFail();

        $this->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'title' => 'Cat Pos Keamanan',
            'amount' => '650.000',
            'spent_at' => now()->toDateString(),
            'payment_method' => 'Kas Tunai',
            'vendor' => 'Toko Cat Jaya',
        ])->assertRedirect();

        $expense = Expense::query()->firstOrFail();
        $this->assertSame(650000, $expense->amount);

        // Cannot delete category while used
        $this->delete(route('expense-categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Delete expense then delete category cleanly
        $this->delete(route('expenses.destroy', $expense))->assertRedirect();
        $this->delete(route('expense-categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('success');

        // Bulk set last paid month for residents
        $residents = Resident::factory()->count(3)->create([
            'last_paid_month' => now()->subMonths(3)->format('Y-m'),
        ]);

        $targetMonth = now()->subMonth()->format('Y-m');
        $this->post(route('residents.bulk-last-paid'), [
            'scope' => 'all_active',
            'target_month' => $targetMonth,
        ])->assertRedirect(route('residents.index'));

        foreach ($residents as $res) {
            $this->assertSame($targetMonth, $res->fresh()->last_paid_month);
        }

        $csvResponse = $this->get(route('reports.export-csv', ['year' => now()->year, 'range' => '6m']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
    }
}
