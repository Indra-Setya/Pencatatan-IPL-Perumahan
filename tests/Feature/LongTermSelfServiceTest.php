<?php

namespace Tests\Feature;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InternalTransfer;
use App\Models\IplPayment;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LongTermSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['ipl_authenticated' => true]);
    }

    public function test_cluster_settings_persist_custom_fee_titles_and_payment_instruction_across_views(): void
    {
        $resident = Resident::factory()->create([
            'unit_code' => 'B1-01',
            'payment_code' => '010',
            'block' => 'Blok 1',
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'monthly_fee' => 250000,
            'start_billing_month' => now()->subMonth()->format('Y-m'),
            'last_paid_month' => now()->subMonths(2)->format('Y-m'),
        ]);

        $payment = IplPayment::query()->create([
            'resident_id' => $resident->id,
            'billing_month' => now()->subMonth()->format('Y-m'),
            'amount' => 250000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'receipt_number' => 'IPL-TEST-0001',
        ]);

        $this->put(route('cluster-settings.update'), [
            'cluster_name' => 'Cluster Harmony 2',
            'bank_account_label' => 'BCA 123456 a.n. Paguyuban',
            'payment_instruction' => 'Mohon cantumkan kode bayar di berita transfer dan kirim bukti ke WA Bendahara.',
            'opening_cash_balance' => '1.000.000',
            'opening_bank_balance' => '5.000.000',
            'default_monthly_fee' => '250.000',
            'admin_title' => 'Bendahara Paguyuban',
            'admin_name' => 'Ibu Rina',
            'chairman_rt1_title' => 'Ketua RW 05',
            'chairman_rt1_name' => 'Pak Joko',
            'chairman_rt2_title' => 'Koordinator Keamanan',
            'chairman_rt2_name' => 'Pak Ahmad',
            'public_transparency_enabled' => '1',
        ])->assertRedirect();

        $setting = ClusterSetting::query()->firstOrFail();
        $this->assertSame(250000, $setting->default_monthly_fee);
        $this->assertSame('Bendahara Paguyuban', $setting->admin_title);
        $this->assertSame('Ketua RW 05', $setting->chairman_rt1_title);
        $this->assertSame('Koordinator Keamanan', $setting->chairman_rt2_title);
        $this->assertStringContainsString('berita transfer', (string) $setting->payment_instruction);

        $this->get(route('reports.official'))
            ->assertOk()
            ->assertSee('Bendahara Paguyuban')
            ->assertSee('Ketua RW 05')
            ->assertSee('Koordinator Keamanan')
            ->assertSee('Ibu Rina');

        $this->get(route('payments.receipt', $payment))
            ->assertOk()
            ->assertSee('Bendahara Paguyuban')
            ->assertSee('berita%20transfer', false);

        $this->get(route('arrears.index'))
            ->assertOk()
            ->assertSee('berita%20transfer', false);

        $this->get(route('residents.index'))
            ->assertOk()
            ->assertSee('value="250.000"', false);
    }

    public function test_public_token_regeneration_invalidates_old_link_and_activates_new_link(): void
    {
        $setting = ClusterSetting::query()->create([
            'cluster_name' => 'Cluster Test',
            'public_token' => 'oldtoken12345678',
            'public_transparency_enabled' => true,
        ]);

        $this->get(route('public.transparency', ['token' => 'oldtoken12345678']))->assertOk();

        $this->post(route('cluster-settings.regenerate-token'))->assertRedirect();

        $newToken = $setting->fresh()->public_token;
        $this->assertNotSame('oldtoken12345678', $newToken);
        $this->assertSame(16, strlen((string) $newToken));

        $this->get(route('public.transparency', ['token' => 'oldtoken12345678']))->assertNotFound();
        $this->get(route('public.transparency', ['token' => $newToken]))->assertOk();
    }

    public function test_json_backup_download_exports_all_tables(): void
    {
        $category = ExpenseCategory::factory()->create(['name' => 'Keamanan', 'color' => '#10B981']);
        $resident = Resident::factory()->create(['unit_code' => 'A-01', 'payment_code' => '001']);
        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'billing_month' => now()->format('Y-m'),
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'receipt_number' => 'IPL-BACKUP-001',
        ]);
        Expense::query()->create([
            'expense_category_id' => $category->id,
            'title' => 'Bayar Satpam',
            'amount' => 1500000,
            'spent_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'reference_number' => 'OUT-BACKUP-001',
        ]);
        InternalTransfer::query()->create([
            'reference_number' => 'MUT-BACKUP-001',
            'direction' => 'bank_to_cash',
            'amount' => 500000,
            'transferred_at' => now()->toDateString(),
            'notes' => 'Tarik tunai kas kecil',
        ]);

        $response = $this->get(route('cluster-settings.backup'));
        $response->assertOk();

        $decoded = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('LokaIPL', $decoded['app']);
        $this->assertArrayHasKey('cluster_setting', $decoded);
        $this->assertCount(1, $decoded['expense_categories']);
        $this->assertCount(1, $decoded['residents']);
        $this->assertCount(1, $decoded['ipl_payments']);
        $this->assertCount(1, $decoded['expenses']);
        $this->assertCount(1, $decoded['internal_transfers']);
    }

    public function test_bulk_fee_update_supports_block_filter_and_all_active_residents(): void
    {
        $b1Active = Resident::factory()->create(['unit_code' => 'B1-01', 'block' => 'Blok 1', 'monthly_fee' => 200000, 'is_active' => true]);
        $b1Inactive = Resident::factory()->create(['unit_code' => 'B1-02', 'block' => 'Blok 1', 'monthly_fee' => 200000, 'is_active' => false]);
        $b2Active = Resident::factory()->create(['unit_code' => 'B2-01', 'block' => 'Blok 2', 'monthly_fee' => 200000, 'is_active' => true]);

        // Update only Blok 1
        $this->post(route('residents.bulk-fee'), [
            'block' => 'Blok 1',
            'monthly_fee' => '225.000',
        ])->assertRedirect(route('residents.index'));

        $this->assertSame(225000, $b1Active->fresh()->monthly_fee);
        $this->assertSame(200000, $b1Inactive->fresh()->monthly_fee);
        $this->assertSame(200000, $b2Active->fresh()->monthly_fee);

        // Update all active units
        $this->post(route('residents.bulk-fee'), [
            'block' => '',
            'monthly_fee' => '250.000',
        ])->assertRedirect(route('residents.index'));

        $this->assertSame(250000, $b1Active->fresh()->monthly_fee);
        $this->assertSame(200000, $b1Inactive->fresh()->monthly_fee);
        $this->assertSame(250000, $b2Active->fresh()->monthly_fee);
    }

    public function test_expense_category_can_be_edited_even_when_expenses_exist(): void
    {
        $category = ExpenseCategory::factory()->create([
            'name' => 'Kebersihan Lama',
            'color' => '#10B981',
            'group_type' => 'rutin',
        ]);

        Expense::query()->create([
            'expense_category_id' => $category->id,
            'title' => 'Angkut Sampah',
            'amount' => 500000,
            'spent_at' => now()->toDateString(),
            'payment_method' => 'Kas Tunai',
            'reference_number' => 'OUT-CAT-001',
        ]);

        $this->put(route('expense-categories.update', $category), [
            'name' => 'Kebersihan & Taman',
            'color' => '#0ea5e9',
            'group_type' => 'non_rutin',
        ])->assertRedirect();

        $fresh = $category->fresh();
        $this->assertSame('Kebersihan & Taman', $fresh->name);
        $this->assertSame('#0EA5E9', $fresh->color);
        $this->assertSame('non_rutin', $fresh->group_type);
    }

    public function test_matrix_lists_future_years_and_database_payment_years(): void
    {
        $resident = Resident::factory()->create(['unit_code' => 'C-01']);
        $futureYear = now()->year + 3;

        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'billing_month' => "{$futureYear}-01",
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
            'receipt_number' => 'IPL-FUTURE-001',
        ]);

        $response = $this->get(route('reports.matrix'));
        $response->assertOk();

        $years = $response->viewData('years');
        $this->assertContains(now()->year + 1, $years);
        $this->assertContains(now()->year + 2, $years);
        $this->assertContains($futureYear, $years);
    }

    public function test_arrears_search_matches_payment_code_and_paginates_residents_and_arrears(): void
    {
        $lastMonth = now()->subMonth()->format('Y-m');
        $twoMonthsAgo = now()->subMonths(2)->format('Y-m');

        for ($i = 1; $i <= 30; $i++) {
            Resident::factory()->create([
                'unit_code' => sprintf('D-%02d', $i),
                'payment_code' => sprintf('%03d', $i),
                'block' => 'Blok D',
                'name' => "Warga Uji {$i}",
                'phone' => sprintf('08120000%04d', $i),
                'monthly_fee' => 200000,
                'start_billing_month' => $lastMonth,
                'last_paid_month' => $twoMonthsAgo,
            ]);
        }

        // Residents pagination (25 per page)
        $resPage1 = $this->get(route('residents.index'));
        $resPage1->assertOk();
        $this->assertCount(25, $resPage1->viewData('summaries'));
        $this->assertSame(30, $resPage1->viewData('summaries')->total());

        // Arrears pagination (25 per page)
        $arrPage1 = $this->get(route('arrears.index'));
        $arrPage1->assertOk();
        $this->assertCount(25, $arrPage1->viewData('items'));
        $this->assertSame(30, $arrPage1->viewData('items')->total());

        // Arrears search by payment_code
        $arrSearch = $this->get(route('arrears.index', ['q' => '027']));
        $arrSearch->assertOk()
            ->assertSee('D-27')
            ->assertSee('#027');
        $this->assertCount(1, $arrSearch->viewData('items'));
        $this->assertSame('D-27', $arrSearch->viewData('items')[0]['resident']->unit_code);

        // Arrears search by phone
        $arrPhone = $this->get(route('arrears.index', ['q' => '081200000029']));
        $arrPhone->assertOk()
            ->assertSee('D-29');
        $this->assertCount(1, $arrPhone->viewData('items'));
        $this->assertSame('D-29', $arrPhone->viewData('items')[0]['resident']->unit_code);
    }

    public function test_new_resident_uses_current_month_default_start_billing_month(): void
    {
        $this->post(route('residents.store'), [
            'unit_code' => 'Z-99',
            'block' => 'Blok Z',
            'name' => 'Warga Baru',
            'monthly_fee' => '200.000',
            'is_active' => '1',
        ])->assertRedirect(route('residents.index'));

        $resident = Resident::query()->where('unit_code', 'Z-99')->firstOrFail();
        $this->assertSame(now()->startOfMonth()->format('Y-m'), $resident->start_billing_month);
    }
}
