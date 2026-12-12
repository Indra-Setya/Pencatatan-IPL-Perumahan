<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InternalTransfer;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkProductivityUxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['ipl_authenticated' => true]);
    }

    public function test_simpan_dan_lanjut_json_works_for_expenses_residents_and_internal_transfers(): void
    {
        $cat = ExpenseCategory::factory()->create(['name' => 'Operasional']);

        // 1. Expense Simpan & Lanjut JSON
        $this->postJson(route('expenses.store'), [
            'expense_category_id' => $cat->id,
            'title' => 'Beli 6 Galon Air Pos',
            'amount' => '36.000',
            'spent_at' => '2026-12-10',
            'payment_method' => 'Kas Tunai',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('expense.amount', 36000);

        // 2. Resident Simpan & Lanjut JSON
        $this->postJson(route('residents.store'), [
            'unit_code' => 'B9-01',
            'block' => 'Blok 9',
            'name' => 'Budi Santoso',
            'monthly_fee' => '200.000',
            'start_billing_month' => '2026-12',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('resident.unit_code', 'B9-01');

        // 3. Internal Transfer Simpan & Lanjut JSON
        $this->postJson(route('internal-transfers.store'), [
            'direction' => 'bank_to_cash',
            'amount' => '1.000.000',
            'transferred_at' => '2026-12-10',
            'notes' => 'Tarik tunai operasional',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('transfer.amount', 1000000);
    }

    public function test_ajax_single_delete_returns_json_for_payments_expenses_residents_categories_and_transfers(): void
    {
        $catUsed = ExpenseCategory::factory()->create(['name' => 'Keamanan']);
        $catUnused = ExpenseCategory::factory()->create(['name' => 'Lainnya']);

        $resident = Resident::factory()->create([
            'unit_code' => 'C1-01',
            'block' => 'Blok C',
            'name' => 'Hendra',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-01',
            'last_paid_month' => '2026-11',
        ]);

        $payment = IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-202612-0001',
            'billing_month' => '2026-12',
            'amount' => 200000,
            'paid_at' => '2026-12-05',
            'payment_method' => 'Transfer Bank',
        ]);

        $expense = Expense::query()->create([
            'expense_category_id' => $catUsed->id,
            'reference_number' => 'OUT-202612-0001',
            'title' => 'Honor Satpam',
            'amount' => 1500000,
            'spent_at' => '2026-12-06',
            'payment_method' => 'Kas Tunai',
        ]);

        $transfer = InternalTransfer::query()->create([
            'reference_number' => 'TRF-202612-0001',
            'direction' => 'bank_to_cash',
            'amount' => 500000,
            'transferred_at' => '2026-12-06',
        ]);

        // Category still used returns 422 JSON
        $this->deleteJson(route('expense-categories.destroy', $catUsed))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // Unused category returns 200 JSON
        $this->deleteJson(route('expense-categories.destroy', $catUnused))
            ->assertOk()
            ->assertJsonPath('ok', true);

        // Payment delete JSON
        $this->deleteJson(route('payments.destroy', $payment))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_amount', 200000);

        // Expense delete JSON
        $this->deleteJson(route('expenses.destroy', $expense))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_amount', 1500000);

        // Internal transfer delete JSON
        $this->deleteJson(route('internal-transfers.destroy', $transfer))
            ->assertOk()
            ->assertJsonPath('ok', true);

        // Resident delete JSON
        $this->deleteJson(route('residents.destroy', $resident))
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_bulk_delete_payments_and_expenses_removes_selected_items_and_preserves_resident_baseline(): void
    {
        $residentA = Resident::factory()->create([
            'unit_code' => 'A1-01',
            'block' => 'Blok A',
            'name' => 'Warga A',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-01',
            'last_paid_month' => '2026-11',
        ]);
        $residentB = Resident::factory()->create([
            'unit_code' => 'A1-02',
            'block' => 'Blok A',
            'name' => 'Warga B',
            'monthly_fee' => 200000,
            'start_billing_month' => '2026-01',
            'last_paid_month' => '2026-11',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $groupA = $service->recordPayment($residentA, '2026-12', 3, 200000, '2026-12-05', 'Transfer Bank');
        $groupB = $service->recordPayment($residentB, '2026-12', 1, 200000, '2026-12-06', 'Tunai');

        $this->deleteJson(route('payments.bulk-destroy'), [
            'ids' => [$groupA->first()->id, $groupB->first()->id],
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_count', 2)
            ->assertJsonPath('deleted_months_count', 4)
            ->assertJsonPath('deleted_amount', 800000);

        $this->assertDatabaseCount('ipl_payments', 0);
        // Baseline 2026-11 must be preserved, NOT wiped to null!
        $this->assertSame('2026-11', $residentA->fresh()->last_paid_month);
        $this->assertSame('2026-11', $residentB->fresh()->last_paid_month);

        $cat = ExpenseCategory::factory()->create(['name' => 'Kebersihan']);
        $exp1 = Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202612-0010',
            'title' => 'Sapu Lidi',
            'amount' => 50000,
            'spent_at' => '2026-12-05',
            'payment_method' => 'Kas Tunai',
        ]);
        $exp2 = Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202612-0011',
            'title' => 'Bensin Mesin',
            'amount' => 150000,
            'spent_at' => '2026-12-06',
            'payment_method' => 'Kas Tunai',
        ]);

        $this->deleteJson(route('expenses.bulk-destroy'), [
            'ids' => [$exp1->id, $exp2->id],
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_count', 2)
            ->assertJsonPath('deleted_amount', 200000);

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_per_page_selector_page_clamping_and_resident_redirect_back_preserve_position(): void
    {
        $cat = ExpenseCategory::factory()->create(['name' => 'Operasional']);
        for ($i = 1; $i <= 30; $i++) {
            Expense::query()->create([
                'expense_category_id' => $cat->id,
                'reference_number' => sprintf('OUT-202612-%04d', $i),
                'title' => "Biaya #{$i}",
                'amount' => 10000,
                'spent_at' => '2026-12-05',
                'payment_method' => 'Kas Tunai',
            ]);
        }

        // per_page=50 shows all 30 items on page 1
        $resp50 = $this->get(route('expenses.index', ['per_page' => 50]));
        $resp50->assertOk();
        $this->assertSame(30, $resp50->viewData('expenses')->count());

        // Out-of-range page=99 clamps cleanly to the last valid page instead of showing empty page
        $respClamp = $this->get(route('expenses.index', ['per_page' => 15, 'page' => 99]));
        $respClamp->assertOk();
        $this->assertSame(2, $respClamp->viewData('expenses')->currentPage());
        $this->assertSame(15, $respClamp->viewData('expenses')->count());

        // Resident non-AJAX update/destroy redirects back preserving ?page=2&block=Blok+A
        $resident = Resident::factory()->create([
            'unit_code' => 'A-50',
            'block' => 'Blok A',
            'name' => 'Warga 50',
            'monthly_fee' => 200000,
        ]);

        $referer = route('residents.index', ['block' => 'Blok A', 'page' => 2]);
        $this->from($referer)
            ->put(route('residents.update', $resident), [
                'unit_code' => 'A-50',
                'block' => 'Blok A',
                'name' => 'Warga 50 Updated',
                'monthly_fee' => '200.000',
                'start_billing_month' => '2026-01',
                'is_active' => '1',
            ])
            ->assertRedirect($referer);
    }
}
