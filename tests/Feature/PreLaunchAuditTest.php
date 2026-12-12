<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreLaunchAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['ipl_authenticated' => true]);
    }

    public function test_edit_payment_can_shift_start_month_and_resize_months_count_cleanly(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B6-18',
            'block' => 'Blok 6',
            'name' => 'Tjong Hendradi',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-01',
            'last_paid_month' => '2026-11',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $created = $service->recordPayment(
            resident: $resident,
            startMonth: '2026-12',
            monthsCount: 10,
            amountPerMonth: 200000,
            paidAt: '2026-12-07',
            paymentMethod: 'Transfer Bank',
            referenceCode: 'TRF-TJONG',
            notes: 'Bayar 10 bulan',
        );

        $primary = $created->first();

        // Shift start month to 2027-01 and expand from 10 to 12 months (total 2.400.000)
        $this->put(route('payments.update', $primary), [
            'apply_group' => '1',
            'billing_month' => '2027-01',
            'months_count' => 12,
            'amount' => '2.400.000',
            'paid_at' => '2026-12-07',
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'TRF-TJONG',
            'notes' => 'Revisi mulai Jan 2027 (12 bln)',
        ])->assertRedirect();

        $rows = IplPayment::query()
            ->where('resident_id', $resident->id)
            ->orderBy('billing_month')
            ->get();

        $this->assertCount(12, $rows);
        $this->assertSame('2027-01', $rows->first()->billing_month);
        $this->assertSame('2027-12', $rows->last()->billing_month);
        $this->assertSame(2400000, (int) $rows->sum('amount'));

        // Baseline last_paid_month 2026-11 must NOT be wiped out when 2026-12 was removed!
        $this->assertSame('2026-11', $resident->fresh()->last_paid_month);

        // Should still stay grouped into 1 transfer row on /pembayaran
        $groups = $service->groupPaymentsIntoTransfers($rows);
        $this->assertCount(1, $groups);
        $this->assertSame(12, $groups->first()['months_count']);
    }

    public function test_edit_payment_rejects_period_conflict_with_another_existing_payment(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B1-05',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-01',
            'last_paid_month' => '2026-10',
        ]);

        // Existing separate payment for 2026-11
        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-202611-0001',
            'billing_month' => '2026-11',
            'amount' => 200000,
            'paid_at' => '2026-11-05',
            'payment_method' => 'Tunai',
        ]);

        // Separate payment for 2026-12 that we try to shift onto 2026-11
        $decPayment = IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-202612-0001',
            'billing_month' => '2026-12',
            'amount' => 200000,
            'paid_at' => '2026-12-05',
            'payment_method' => 'Transfer Bank',
        ]);

        $this->put(route('payments.update', $decPayment), [
            'apply_group' => '0',
            'billing_month' => '2026-11',
            'months_count' => 2,
            'amount' => '400.000',
            'paid_at' => '2026-12-05',
            'payment_method' => 'Transfer Bank',
        ])->assertSessionHasErrors('billing_month');

        // Original payment must remain untouched
        $this->assertSame('2026-12', $decPayment->fresh()->billing_month);
    }

    public function test_deleting_multi_month_payment_preserves_baseline_last_paid_month(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B2-10',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-01',
            'last_paid_month' => '2026-11',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $created = $service->recordPayment(
            resident: $resident,
            startMonth: '2026-12',
            monthsCount: 3,
            amountPerMonth: 200000,
            paidAt: '2026-12-02',
            paymentMethod: 'Transfer Bank',
        );

        $this->assertSame('2027-02', $resident->fresh()->last_paid_month);

        $this->delete(route('payments.destroy', ['payment' => $created->first(), 'apply_group' => 1]))
            ->assertRedirect();

        $this->assertSame(0, IplPayment::query()->where('resident_id', $resident->id)->count());
        // Must revert back to 2026-11 baseline, NOT null!
        $this->assertSame('2026-11', $resident->fresh()->last_paid_month);
    }

    public function test_payment_search_works_with_block_filter_for_receipt_and_notes(): void
    {
        $resB1 = Resident::factory()->create(['unit_code' => 'B1-01', 'block' => 'Blok 1', 'name' => 'Andi']);
        $resB2 = Resident::factory()->create(['unit_code' => 'B2-01', 'block' => 'Blok 2', 'name' => 'Budi']);

        IplPayment::query()->create([
            'resident_id' => $resB1->id,
            'receipt_number' => 'IPL-202612-0099',
            'billing_month' => '2026-12',
            'amount' => 200000,
            'paid_at' => '2026-12-05',
            'payment_method' => 'Transfer Bank',
            'notes' => 'Transfer titipan Pak RT',
        ]);

        IplPayment::query()->create([
            'resident_id' => $resB2->id,
            'receipt_number' => 'IPL-202612-0100',
            'billing_month' => '2026-12',
            'amount' => 200000,
            'paid_at' => '2026-12-05',
            'payment_method' => 'Transfer Bank',
            'notes' => 'Transfer titipan Pak RT',
        ]);

        // Block 1 + receipt number
        $resp1 = $this->get(route('payments.index', ['block' => 'Blok 1', 'q' => '0099']));
        $resp1->assertOk()->assertSee('B1-01')->assertSee('IPL-202612-0099');
        $this->assertSame(1, $resp1->viewData('payments')->total());

        // Block 1 + notes (should NOT leak Blok 2!)
        $resp2 = $this->get(route('payments.index', ['block' => 'Blok 1', 'q' => 'titipan']));
        $resp2->assertOk()->assertSee('B1-01');
        $this->assertSame(1, $resp2->viewData('payments')->total());
    }

    public function test_expense_month_filter_includes_old_and_future_months_and_searches_notes(): void
    {
        $cat = ExpenseCategory::factory()->create(['name' => 'Operasional']);

        Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202405-0001',
            'title' => 'Perbaikan Pos Lama',
            'amount' => 450000,
            'spent_at' => '2024-05-15',
            'payment_method' => 'Kas Tunai',
            'notes' => 'Kwitansi toko bangunan jaya',
        ]);

        Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202801-0001',
            'title' => 'DP Pemeliharaan Portal',
            'amount' => 600000,
            'spent_at' => '2028-01-10',
            'payment_method' => 'Transfer Bank',
            'notes' => 'Booking jadwal teknisi',
        ]);

        $resp = $this->get(route('expenses.index'));
        $resp->assertOk();
        $monthOptions = $resp->viewData('monthOptions');
        $this->assertContains('2024-05', $monthOptions);
        $this->assertContains('2028-01', $monthOptions);

        // Search by notes
        $searchResp = $this->get(route('expenses.index', ['q' => 'bangunan jaya']));
        $searchResp->assertOk()->assertSee('Perbaikan Pos Lama');
        $this->assertSame(1, $searchResp->viewData('expenses')->total());
    }

    public function test_monthly_allocated_balance_distributes_annual_payment_into_each_month_to_show_true_surplus_or_minus(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B6-18',
            'block' => 'Blok 6',
            'name' => 'Tjong Hendradi',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-12',
        ]);

        $cat = ExpenseCategory::factory()->create(['name' => 'Keamanan']);

        // Resident pays 1 full year (12 months: 2026-12 .. 2027-11 = Rp 2.400.000) in Dec 2026
        app(IplBillingService::class)->recordPayment(
            resident: $resident,
            startMonth: '2026-12',
            monthsCount: 12,
            amountPerMonth: 200000,
            paidAt: '2026-12-07',
            paymentMethod: 'Transfer Bank',
        );

        // Dec 2026 expense is Rp 500.000 -> cash received in Dec is Rp 2.400.000 (+Rp 1.900.000 cash surplus),
        // BUT allocated Dec 2026 IPL income is only Rp 200.000 -> true monthly balance is MINUS Rp 300.000!
        Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202612-0001',
            'title' => 'Honor Satpam Desember',
            'amount' => 500000,
            'spent_at' => '2026-12-10',
            'payment_method' => 'Kas Tunai',
        ]);

        $decReport = app(IplBillingService::class)->getMonthlyReportPageData('2026-12');
        $decAlloc = $decReport['monthly_allocated_balance'];

        $this->assertSame(200000, $decAlloc['current_income']);
        $this->assertSame(500000, $decAlloc['current_expense']);
        $this->assertSame(-300000, $decAlloc['current_net']);

        // In Jan 2027, the prepaid Rp 200.000 is already allocated to Jan 2027 (with Rp 0 expense -> +Rp 200.000 Surplus!)
        $janReport = app(IplBillingService::class)->getMonthlyReportPageData('2027-01');
        $janAlloc = $janReport['monthly_allocated_balance'];

        $this->assertSame(200000, $janAlloc['current_income']);
        $this->assertSame(0, $janAlloc['current_expense']);
        $this->assertSame(200000, $janAlloc['current_net']);

        // Verify /laporan renders the new Surplus / Minus chart instead of Mutasi Kas
        $this->get(route('reports.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Surplus / Minus per Bulan (Hak Periode IPL)')
            ->assertSee('Minus Desember 2026:')
            ->assertSee('data-chart="monthly-allocated-balance"', false)
            ->assertDontSee('Mutasi Kas Desember 2026');
    }
}
