<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintLedgerAndChartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['ipl_authenticated' => true]);
    }

    public function test_payments_print_sheet_renders_all_filtered_records_unpaginated_with_manual_check_boxes(): void
    {
        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);

        // Create 18 payments (> default 15 pagination) across Blok 1 & Blok 2 and Tunai vs Transfer Bank
        for ($i = 1; $i <= 18; $i++) {
            $resident = Resident::factory()->create([
                'unit_code' => 'B1-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'block' => $i <= 16 ? 'Blok 1' : 'Blok 2',
                'name' => "Warga Uji {$i}",
                'monthly_fee' => 200000,
                'start_billing_month' => '2026-01',
                'last_paid_month' => '2026-10',
            ]);

            $service->recordPayment(
                resident: $resident,
                startMonth: '2026-11',
                monthsCount: 1,
                amountPerMonth: 200000,
                paidAt: '2026-11-'.str_pad((string) min(28, $i), 2, '0', STR_PAD_LEFT),
                paymentMethod: $i % 2 === 0 ? 'Tunai' : 'Transfer Bank',
            );
        }

        // Index page includes Cetak Daftar link carrying active filters
        $this->get(route('payments.index', ['block' => 'Blok 1', 'month' => '2026-11']))
            ->assertOk()
            ->assertSee('Cetak Daftar')
            ->assertSee(route('payments.print', ['block' => 'Blok 1', 'month' => '2026-11']));

        // Unfiltered print sheet renders ALL 18 rows (not truncated at 15) + manual check boxes
        $this->get(route('payments.print'))
            ->assertOk()
            ->assertSee('Daftar Pembayaran IPL')
            ->assertSee('manual-check-box', false)
            ->assertSee('Warga Uji 1')
            ->assertSee('Warga Uji 18')
            ->assertSee('Rp 3.600.000');

        // Filtered print sheet respects block + method filters (8 Tunai payments in Blok 1 = Rp 1.600.000)
        $this->get(route('payments.print', ['block' => 'Blok 1', 'method' => 'Tunai']))
            ->assertOk()
            ->assertSee('Blok: Blok 1')
            ->assertSee('Metode: Tunai')
            ->assertSee('<span class="font-semibold text-[#0F172A]"> · Warga Uji 2</span>', false)
            ->assertDontSee('<span class="font-semibold text-[#0F172A]"> · Warga Uji 18</span>', false)
            ->assertSee('8 transaksi (8 bln IPL) siap cetak')
            ->assertSee('Rp 1.600.000');
    }

    public function test_expenses_print_sheet_renders_all_filtered_records_with_category_breakdown_and_manual_check(): void
    {
        $catRutin = ExpenseCategory::query()->create([
            'name' => 'Keamanan & Satpam',
            'color' => '#059669',
            'group_type' => 'rutin',
        ]);
        $catNonRutin = ExpenseCategory::query()->create([
            'name' => 'Perbaikan Jalan',
            'color' => '#7C3AED',
            'group_type' => 'non_rutin',
        ]);

        Expense::query()->create([
            'expense_category_id' => $catRutin->id,
            'reference_number' => 'OUT-202611-0001',
            'title' => 'Honor Satpam November',
            'amount' => 4500000,
            'spent_at' => '2026-11-05',
            'payment_method' => 'Transfer Bank',
            'vendor' => 'Koordinator Security',
        ]);

        Expense::query()->create([
            'expense_category_id' => $catNonRutin->id,
            'reference_number' => 'OUT-202611-0002',
            'title' => 'Tambal Paving Blok 2',
            'amount' => 1250000,
            'spent_at' => '2026-11-12',
            'payment_method' => 'Tunai',
            'vendor' => 'TB Bangunan Jaya',
        ]);

        Expense::query()->create([
            'expense_category_id' => $catRutin->id,
            'reference_number' => 'OUT-202610-0001',
            'title' => 'Honor Satpam Oktober',
            'amount' => 4500000,
            'spent_at' => '2026-10-05',
            'payment_method' => 'Transfer Bank',
        ]);

        // Index page includes Cetak Daftar link carrying active filters
        $this->get(route('expenses.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Cetak Daftar')
            ->assertSee(route('expenses.print', ['month' => '2026-11']), false);

        // Filtered print sheet shows November expenses, category recap, and excludes October
        $this->get(route('expenses.print', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Daftar Pengeluaran Kas')
            ->assertSee('manual-check-box', false)
            ->assertSee('Rekap per Kategori')
            ->assertSee('Honor Satpam November')
            ->assertSee('Tambal Paving Blok 2')
            ->assertDontSee('Honor Satpam Oktober')
            ->assertSee('Rp 5.750.000');
    }

    public function test_reports_page_uses_distinct_chart_colors_and_clear_surplus_minus_strip(): void
    {
        $cat = ExpenseCategory::query()->create([
            'name' => 'Operasional Rutin',
            'color' => '#059669',
            'group_type' => 'rutin',
        ]);

        Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202611-0001',
            'title' => 'Listrik PJU November',
            'amount' => 500000,
            'spent_at' => '2026-11-10',
            'payment_method' => 'Tunai',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $report = $service->getMonthlyReportPageData('2026-11');
        $segmentColors = collect($report['treasury_surplus']['fund_allocation']['segments'])->pluck('color')->all();

        $this->assertSame(['#65A30D', '#4F46E5', '#A16207'], $segmentColors);

        $this->get(route('reports.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Surplus (+)')
            ->assertSee('Minus (-)')
            ->assertSee('data-chart="monthly-allocated-balance"', false)
            ->assertSee('-Rp 500 rb');
    }
}
