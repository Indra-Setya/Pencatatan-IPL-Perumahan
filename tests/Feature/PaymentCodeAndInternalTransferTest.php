<?php

namespace Tests\Feature;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InternalTransfer;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentCodeAndInternalTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ipl.access_pin' => '']);
    }

    public function test_resident_payment_code_is_saved_rendered_and_searchable(): void
    {
        $currentMonth = now()->format('Y-m');

        $this->post(route('residents.store'), [
            'unit_code' => 'B1-11',
            'payment_code' => '010',
            'block' => 'Blok 1',
            'name' => 'Pak Kam Gwan Soen',
            'phone' => '081350792972',
            'monthly_fee' => '200.000',
            'start_billing_month' => $currentMonth,
        ])->assertRedirect();

        $resident = Resident::query()->where('unit_code', 'B1-11')->firstOrFail();
        $this->assertSame('010', $resident->payment_code);

        // Search on /warga by payment_code
        $this->get(route('residents.index', ['q' => '010']))
            ->assertOk()
            ->assertSee('Pak Kam Gwan Soen')
            ->assertSee('#010')
            ->assertSee('data-payment-code="010"', false);

        // Record a payment and verify search on /pembayaran by payment_code
        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-TEST-010',
            'billing_month' => $currentMonth,
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
        ]);

        $this->get(route('payments.index', ['q' => '010']))
            ->assertOk()
            ->assertSee('IPL-TEST-010')
            ->assertSee('Pak Kam Gwan Soen');
    }

    public function test_internal_transfer_shifts_cash_and_bank_without_changing_total_kas(): void
    {
        $currentMonth = now()->format('Y-m');
        $nextMonth = now()->addMonth()->format('Y-m');
        $today = now()->toDateString();

        ClusterSetting::query()->create([
            'cluster_name' => 'Cluster Harmony',
            'opening_cash_balance' => 0,
            'opening_bank_balance' => 5000000,
        ]);

        $category = ExpenseCategory::factory()->create([
            'name' => 'Kebersihan & Sampah',
            'group_type' => 'rutin',
        ]);

        Expense::query()->create([
            'reference_number' => 'OUT-CASH-001',
            'expense_category_id' => $category->id,
            'title' => 'Iuran Sampah Tunai',
            'amount' => 1500000,
            'spent_at' => $today,
            'payment_method' => 'Kas Tunai',
        ]);

        // Withdraw Rp 2.000.000 from Bank to Kas Tunai
        $this->post(route('internal-transfers.store'), [
            'direction' => 'bank_to_cash',
            'amount' => '2.000.000',
            'transferred_at' => $today,
            'notes' => 'Tarik ATM BCA untuk operasional tunai',
        ])->assertRedirect();

        $transfer = InternalTransfer::query()->firstOrFail();
        $this->assertSame(2000000, $transfer->amount);
        $this->assertSame('bank_to_cash', $transfer->direction);

        $service = app(IplBillingService::class);
        $official = $service->getOfficialMonthlyReport($currentMonth);

        // Total Kas = 5.000.000 - 1.500.000 = 3.500.000 (UNCHANGED by internal transfer!)
        $this->assertSame(3500000, $official['closing_total']);
        // Cash = 0 - 1.500.000 + 2.000.000 = 500.000 (positive!)
        $this->assertSame(500000, $official['closing_cash']);
        // Bank = 5.000.000 - 2.000.000 = 3.000.000
        $this->assertSame(3000000, $official['closing_bank']);
        $this->assertSame(2000000, $official['net_cash_transfer']);

        // Next month opening cash & bank MUST carry over the shifted pockets!
        $nextOfficial = $service->getOfficialMonthlyReport($nextMonth);
        $this->assertSame(500000, $nextOfficial['opening_cash']);
        $this->assertSame(3000000, $nextOfficial['opening_bank']);
        $this->assertSame(3500000, $nextOfficial['opening_total']);

        // Reports & Official print page show internal transfer cleanly
        $this->get(route('reports.index', ['month' => $currentMonth]))
            ->assertOk()
            ->assertSee('Tarik Tunai (Bank → Kas Tunai)')
            ->assertSee('Tarik ATM BCA untuk operasional tunai');

        $this->get(route('reports.official', ['month' => $currentMonth]))
            ->assertOk()
            ->assertSee('Mutasi Internal Antar Kas Tunai');

        // Delete internal transfer restores original cash/bank split
        $this->delete(route('internal-transfers.destroy', $transfer))->assertRedirect();
        $this->assertSame(0, InternalTransfer::query()->count());
        $afterDelete = $service->getOfficialMonthlyReport($currentMonth);
        $this->assertSame(-1500000, $afterDelete['closing_cash']);
        $this->assertSame(5000000, $afterDelete['closing_bank']);
        $this->assertSame(3500000, $afterDelete['closing_total']);
    }
}
