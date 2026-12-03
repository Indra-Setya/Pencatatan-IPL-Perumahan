<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\IplProfile;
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

    public function test_all_personal_pages_render_successfully(): void
    {
        ExpenseCategory::factory()->create(['name' => 'Listrik & Token PLN', 'color' => '#C7811E']);
        IplProfile::factory()->create([
            'property_name' => 'Rumah Pribadi',
            'monthly_fee' => 250000,
            'last_paid_month' => now()->subMonth()->format('Y-m'),
        ]);

        $this->get(route('dashboard'))->assertOk()->assertSee('Ringkasan IPL');
        $this->get(route('payments.index'))->assertOk()->assertSee('Riwayat Pembayaran IPL Saya');
        $this->get(route('expenses.index'))->assertOk()->assertSee('Catatan Pengeluaran Rumah');
        $this->get(route('arrears.index'))->assertOk()->assertSee('Tunggakan & Jadwal IPL Saya');
        $this->get(route('reports.index'))->assertOk()->assertSee('Laporan Keuangan');
    }

    public function test_paid_until_last_month_shows_current_month_unpaid_and_clears_when_paid(): void
    {
        $lastMonth = now()->subMonth()->format('Y-m');
        $currentMonth = now()->format('Y-m');

        IplProfile::factory()->create([
            'monthly_fee' => 250000,
            'start_billing_month' => now()->subMonths(5)->format('Y-m'),
            'last_paid_month' => $lastMonth,
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $before = $service->getPersonalBillingStatus();

        $this->assertSame([$currentMonth], $before['unpaid_months']);
        $this->assertSame(250000, $before['total_arrears']);

        $this->post(route('payments.store'), [
            'billing_month' => $currentMonth,
            'months_count' => 1,
            'amount' => '250.000',
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'BCA-9988',
            'notes' => 'Transfer IPL bulan ini',
        ])->assertRedirect();

        $this->assertDatabaseHas('ipl_payments', [
            'billing_month' => $currentMonth,
            'amount' => 250000,
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'BCA-9988',
        ]);

        $after = $service->getPersonalBillingStatus();
        $this->assertSame([], $after['unpaid_months']);
        $this->assertSame(0, $after['total_arrears']);
        $this->assertSame('lunas', $after['status']);
    }

    public function test_multi_month_payment_clears_multiple_arrears_and_blocks_duplicates(): void
    {
        $threeMonthsAgo = now()->subMonths(3)->format('Y-m');
        $twoMonthsAgo = now()->subMonths(2)->format('Y-m');

        IplProfile::factory()->create([
            'monthly_fee' => 200000,
            'start_billing_month' => now()->subMonths(5)->format('Y-m'),
            'last_paid_month' => $threeMonthsAgo,
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $before = $service->getPersonalBillingStatus();
        $this->assertSame(3, $before['unpaid_count']);
        $this->assertSame(600000, $before['total_arrears']);

        $this->post(route('payments.store'), [
            'billing_month' => $twoMonthsAgo,
            'months_count' => 3,
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'QRIS',
        ])->assertRedirect();

        $this->assertSame(3, IplPayment::query()->count());
        $this->assertSame(0, $service->getPersonalBillingStatus()['unpaid_count']);

        // Duplicate payment for an already-paid month fails validation
        $this->post(route('payments.store'), [
            'billing_month' => now()->format('Y-m'),
            'months_count' => 1,
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Tunai',
        ])->assertSessionHasErrors('billing_month');
    }

    public function test_profile_settings_expenses_crud_and_csv_export(): void
    {
        IplProfile::factory()->create([
            'property_name' => 'Rumah Lama',
            'monthly_fee' => 200000,
            'last_paid_month' => now()->subMonths(3)->format('Y-m'),
        ]);

        $targetLastMonth = now()->subMonth()->format('Y-m');

        $this->patch(route('profile.last-paid'), [
            'last_paid_month' => $targetLastMonth,
        ])->assertRedirect();

        $this->assertSame($targetLastMonth, IplProfile::query()->firstOrFail()->last_paid_month);

        $this->put(route('profile.update'), [
            'property_name' => 'Rumah Cluster Melati',
            'unit_label' => 'Blok C No. 8',
            'monthly_fee' => '300.000',
            'due_day' => 15,
            'start_billing_month' => now()->subMonths(5)->format('Y-m'),
            'last_paid_month' => $targetLastMonth,
            'management_name' => 'Estate Melati',
        ])->assertRedirect();

        $profile = IplProfile::query()->firstOrFail();
        $this->assertSame('Rumah Cluster Melati', $profile->property_name);
        $this->assertSame(300000, $profile->monthly_fee);
        $this->assertSame(15, $profile->due_day);

        $category = ExpenseCategory::factory()->create(['name' => 'Listrik & Token PLN', 'color' => '#C7811E']);

        $this->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'title' => 'Token Listrik PLN',
            'amount' => '450.000',
            'spent_at' => now()->toDateString(),
            'payment_method' => 'QRIS',
            'vendor' => 'PLN Mobile',
        ])->assertRedirect();

        $expense = Expense::query()->firstOrFail();
        $this->assertSame(450000, $expense->amount);

        $this->put(route('expenses.update', $expense), [
            'expense_category_id' => $category->id,
            'title' => 'Token Listrik PLN Revisi',
            'amount' => 500000,
            'spent_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'vendor' => 'PLN Mobile',
        ])->assertRedirect();

        $this->assertSame(500000, $expense->fresh()->amount);

        $csvResponse = $this->get(route('reports.export-csv', ['year' => now()->year, 'range' => '6m']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
    }

    public function test_multi_year_arrears_collapse_past_years_into_year_only_and_keep_current_year_monthly(): void
    {
        IplProfile::factory()->create([
            'monthly_fee' => 250000,
            'start_billing_month' => '2023-01',
            'last_paid_month' => '2022-12',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $status = $service->getPersonalBillingStatus('2026-03');

        $this->assertSame(['2023', '2024', '2025', 'Jan 26', 'Feb 26', 'Mar 26'], $status['compact_arrears_badges']);
        $this->assertCount(6, $status['grouped_unpaid_items']);
        $this->assertSame('year', $status['grouped_unpaid_items'][0]['type']);
        $this->assertSame(12, $status['grouped_unpaid_items'][0]['months_count']);
        $this->assertSame(3000000, $status['grouped_unpaid_items'][0]['amount']);
        $this->assertSame('month', $status['grouped_unpaid_items'][3]['type']);
        $this->assertSame('Jan 26', $status['grouped_unpaid_items'][3]['short_label']);

        // Pay the full year 2023 (12 months) in 1 submission
        $this->post(route('payments.store'), [
            'billing_month' => '2023-01',
            'months_count' => 12,
            'amount' => 250000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
        ])->assertRedirect();

        $after = $service->getPersonalBillingStatus('2026-03');
        $this->assertSame(['2024', '2025', 'Jan 26', 'Feb 26', 'Mar 26'], $after['compact_arrears_badges']);
    }

    public function test_can_edit_payment_manage_expense_categories_and_run_clean_production_seeder(): void
    {
        $this->seed(ProductionSeeder::class);

        $this->assertSame(6, ExpenseCategory::query()->count());
        $this->assertSame(0, IplPayment::query()->count());
        $this->assertSame(0, Expense::query()->count());
        $this->assertSame(now()->subMonth()->format('Y-m'), IplProfile::query()->firstOrFail()->last_paid_month);

        $payment = IplPayment::factory()->create([
            'billing_month' => now()->format('Y-m'),
            'amount' => 250000,
            'payment_method' => 'Tunai',
        ]);

        $this->put(route('payments.update', $payment), [
            'amount' => '275.000',
            'paid_at' => now()->toDateString(),
            'payment_method' => 'QRIS',
            'reference_code' => 'QR-8899',
            'notes' => 'Revisi nominal',
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame(275000, $payment->amount);
        $this->assertSame('QRIS', $payment->payment_method);
        $this->assertSame('QR-8899', $payment->reference_code);

        // Add custom category and delete when unused
        $this->post(route('expense-categories.store'), [
            'name' => 'Gas LPG & Galon',
            'color' => '#10B981',
        ])->assertRedirect();

        $customCat = ExpenseCategory::query()->where('name', 'Gas LPG & Galon')->firstOrFail();

        // Deleting a category that has expenses should be blocked
        Expense::factory()->create(['expense_category_id' => $customCat->id]);
        $this->delete(route('expense-categories.destroy', $customCat))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('expense_categories', ['id' => $customCat->id]);

        // Once unused, category can be deleted cleanly
        Expense::query()->where('expense_category_id', $customCat->id)->delete();
        $this->delete(route('expense-categories.destroy', $customCat))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('expense_categories', ['id' => $customCat->id]);
    }
}
