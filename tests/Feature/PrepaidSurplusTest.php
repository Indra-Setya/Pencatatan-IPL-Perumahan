<?php

namespace Tests\Feature;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrepaidSurplusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ipl.access_pin' => '']);
    }

    public function test_prepaid_payment_with_promo_discount_and_extra_fund_reconciles_accurately(): void
    {
        $currentMonth = now()->format('Y-m');
        $currentDate = now()->format('Y-m-d');

        $resident = Resident::factory()->create([
            'unit_code' => 'A-10',
            'block' => 'Blok A',
            'name' => 'Pak Surya',
            'monthly_fee' => 200000,
            'start_billing_month' => $currentMonth,
            'last_paid_month' => null,
            'is_active' => true,
        ]);

        // 12 months @ 200k = 2.400.000, Gratis 1 Bln = -200.000 (net IPL 2.200.000) + Dana Pengembangan 17.800.000 = Total 20.000.000!
        $response = $this->post(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => $currentMonth,
            'months_count' => 12,
            'amount' => '200.000',
            'discount_amount' => '200.000',
            'extra_fund_amount' => '17.800.000',
            'paid_at' => $currentDate,
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'TRF-PREPAID-20M',
            'notes' => 'Bayar 1 tahun + dana perbaikan',
        ]);

        $response->assertRedirect();
        $this->assertSame(12, IplPayment::query()->count());
        $this->assertSame(20000000, (int) IplPayment::query()->sum('amount'));
        $this->assertSame(200000, (int) IplPayment::query()->sum('discount_amount'));
        $this->assertSame(17800000, (int) IplPayment::query()->sum('extra_fund_amount'));

        $firstPayment = IplPayment::query()->orderBy('billing_month')->firstOrFail();
        $this->get(route('payments.receipt', $firstPayment))
            ->assertOk()
            ->assertSee('Diskon Paket Bayar di Muka')
            ->assertSee('Dana Pengembangan / Setoran Lebih');

        // Add 1 routine expense of Rp 1.500.000 in current month
        $cat = ExpenseCategory::factory()->create([
            'name' => 'Keamanan & Satpam',
            'group_type' => 'rutin',
        ]);
        Expense::query()->create([
            'reference_number' => 'OUT-TEST-001',
            'expense_category_id' => $cat->id,
            'title' => 'Honor Satpam',
            'amount' => 1500000,
            'spent_at' => $currentDate,
            'payment_method' => 'Kas Tunai',
        ]);

        $service = app(IplBillingService::class);
        $report = $service->getMonthlyReportPageData($currentMonth);
        $alloc = $report['treasury_surplus']['fund_allocation'];
        $proj = $report['treasury_surplus']['forward_projection'];
        $monthBreak = $report['treasury_surplus']['month_breakdown'];

        // Closing total = 20.000.000 - 1.500.000 = 18.500.000
        $this->assertSame(18500000, $alloc['closing_total']);
        // Extra fund = 17.800.000; Net IPL across 12 months = 2.200.000
        // Month 0 gets 183.337, Months 1..11 (11 future months) get 11 * 183.333 = 2.016.663
        $this->assertSame(2016663, $alloc['prepaid_liability']);
        $this->assertSame(1, $alloc['prepaid_units_count']);
        $this->assertSame(1500000, $alloc['operational_buffer']);
        $this->assertSame('auto', $alloc['buffer_mode']);
        // True surplus = 18.500.000 - 2.016.663 - 1.500.000 = 14.983.337
        $this->assertSame(14983337, $alloc['surplus_available']);
        $this->assertTrue($alloc['has_surplus']);

        // Forward projection locks 11 of the next 12 months
        $this->assertSame(2016663, $proj['total_locked_12m']);
        $this->assertSame(1, $proj['locked_units'][0]);
        $this->assertSame(1, $proj['locked_units'][10]);
        $this->assertSame(0, $proj['locked_units'][11]);

        $this->assertSame(17800000, $monthBreak['extra_fund']);
        $this->assertSame(200000, $monthBreak['discount_given']);

        $this->get(route('reports.index', ['month' => $currentMonth]))
            ->assertOk()
            ->assertSee('Alokasi Saldo &amp; Kelebihan Dana', false)
            ->assertSee('Proyeksi Pemasukan Terkunci (12 Bulan ke Depan)')
            ->assertSee('Dana Perbaikan Tersedia');
    }

    public function test_cluster_settings_updates_promo_and_manual_buffer(): void
    {
        $this->put(route('cluster-settings.update'), [
            'cluster_name' => 'Cluster Harmony',
            'bank_account_label' => 'BCA Kas',
            'opening_cash_balance' => '0',
            'opening_bank_balance' => '0',
            'promo_6m_discount_percent' => 8,
            'promo_12m_free_months' => 2,
            'operational_buffer_amount' => '5.000.000',
        ])->assertRedirect();

        $setting = ClusterSetting::query()->firstOrFail();
        $this->assertSame(8, $setting->promo_6m_discount_percent);
        $this->assertSame(2, $setting->promo_12m_free_months);
        $this->assertSame(5000000, $setting->operational_buffer_amount);
    }

    public function test_payment_store_supports_json_mode_for_save_and_continue_batch_entry(): void
    {
        $currentMonth = now()->format('Y-m');
        $nextMonth = now()->addMonth()->format('Y-m');
        $currentDate = now()->format('Y-m-d');

        $resident = Resident::factory()->create([
            'unit_code' => 'B1-11',
            'block' => 'Blok B1',
            'name' => 'Pak Kam',
            'monthly_fee' => 200000,
            'start_billing_month' => $currentMonth,
            'last_paid_month' => null,
            'is_active' => true,
        ]);

        $this->postJson(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => $currentMonth,
            'months_count' => 1,
            'amount' => '200.000',
            'paid_at' => $currentDate,
            'payment_method' => 'Transfer Bank',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('total_amount', 200000)
            ->assertJsonPath('resident.id', $resident->id)
            ->assertJsonPath('resident.unpaid_count', 0)
            ->assertJsonPath('resident.next_payable_month', $nextMonth);

        // Second identical submission must return 422 JSON error inside the open modal
        $this->postJson(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => $currentMonth,
            'months_count' => 1,
            'amount' => '200.000',
            'paid_at' => $currentDate,
            'payment_method' => 'Transfer Bank',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['billing_month']);
    }

    public function test_multi_month_payment_displays_as_single_grouped_transfer_row_with_months_and_total(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B6-5',
            'block' => 'Blok 6',
            'name' => 'Bpk. Susilo Budi & Ibu Sri',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-06',
            'last_paid_month' => null,
            'is_active' => true,
        ]);

        // Pay 3 months (Jun, Jul, Agu 2026) in 1 transfer of Rp 600.000
        $this->post(route('payments.store'), [
            'resident_id' => $resident->id,
            'billing_month' => '2026-06',
            'months_count' => 3,
            'amount' => '200.000',
            'paid_at' => '2026-11-04',
            'payment_method' => 'Tunai',
        ])->assertRedirect();

        $this->assertSame(3, IplPayment::query()->count());

        // /pembayaran shows 1 grouped transfer row with all 3 month pills & exact Rp 600.000 transfer total
        $this->get(route('payments.index'))
            ->assertOk()
            ->assertSee('Menampilkan 1 dari 1 transaksi')
            ->assertSee('Jun 2026')
            ->assertSee('Jul 2026')
            ->assertSee('Agu 2026')
            ->assertSee('+Rp 600.000')
            ->assertSee('3 bulan (1 transfer)');

        $firstPayment = IplPayment::query()->orderBy('billing_month')->firstOrFail();

        // Digital receipt also shows the combined 3-month transfer total
        $this->get(route('payments.receipt', $firstPayment))
            ->assertOk()
            ->assertSee('Juni 2026, Juli 2026, Agustus 2026')
            ->assertSee('Rp 600.000');

        // Updating with apply_group=1 redistributes new total across all 3 rows
        $this->put(route('payments.update', $firstPayment), [
            'apply_group' => '1',
            'amount' => '660.000',
            'paid_at' => '2026-11-04',
            'payment_method' => 'Transfer Bank',
            'reference_code' => 'TRF-660',
            'notes' => 'Koreksi transfer',
        ])->assertRedirect();

        $this->assertSame(660000, (int) IplPayment::query()->sum('amount'));
        $this->assertSame(3, IplPayment::query()->where('payment_method', 'Transfer Bank')->count());

        // Deleting with apply_group=1 removes all 3 rows and recalculates last_paid_month
        $this->delete(route('payments.destroy', ['payment' => $firstPayment, 'apply_group' => 1]))
            ->assertRedirect();

        $this->assertSame(0, IplPayment::query()->count());
        $this->assertNull($resident->fresh()->last_paid_month);
    }
}
