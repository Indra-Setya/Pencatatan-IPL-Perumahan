<?php

namespace Tests\Feature;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\Resident;
use App\Services\IplBillingService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Laporan Keuangan')
            ->assertSee('Kepatuhan IPL')
            ->assertSee('Prioritas Penagihan')
            ->assertDontSee('>Ringkasan<', false);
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

    public function test_cluster_settings_and_opening_balance_integrate_into_dashboard_and_official_report(): void
    {
        $this->put(route('cluster-settings.update'), [
            'cluster_name' => 'Cluster Harmony 2',
            'bank_account_label' => 'Bank BCA Kas Harmony 2',
            'opening_cash_balance' => '1.500.000',
            'opening_bank_balance' => '10.000.000',
            'admin_name' => 'Budi Admin',
            'chairman_rt1_name' => 'Pak Hendro RT 01',
            'chairman_rt2_name' => 'Pak Slamet RT 02',
        ])->assertRedirect();

        $setting = ClusterSetting::query()->firstOrFail();
        $this->assertSame('Cluster Harmony 2', $setting->cluster_name);
        $this->assertSame(1500000, $setting->opening_cash_balance);
        $this->assertSame(10000000, $setting->opening_bank_balance);

        $rutinCat = ExpenseCategory::factory()->create([
            'name' => 'Keamanan',
            'group_type' => 'rutin',
        ]);
        $nonRutinCat = ExpenseCategory::factory()->create([
            'name' => 'Perbaikan Gerbang',
            'group_type' => 'non_rutin',
        ]);

        $resident = Resident::factory()->create([
            'unit_code' => 'A-01',
            'monthly_fee' => 200000,
        ]);

        $ym = now()->format('Y-m');
        $today = now()->toDateString();

        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-TEST-0001',
            'billing_month' => $ym,
            'amount' => 200000,
            'paid_at' => $today,
            'payment_method' => 'Tunai',
        ]);

        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-TEST-0002',
            'billing_month' => now()->addMonth()->format('Y-m'),
            'amount' => 300000,
            'paid_at' => $today,
            'payment_method' => 'Transfer Bank',
        ]);

        Expense::query()->create([
            'expense_category_id' => $rutinCat->id,
            'reference_number' => 'OUT-TEST-0001',
            'title' => 'Honor Satpam',
            'amount' => 500000,
            'spent_at' => $today,
            'payment_method' => 'Transfer Bank',
        ]);

        Expense::query()->create([
            'expense_category_id' => $nonRutinCat->id,
            'reference_number' => 'OUT-TEST-0002',
            'title' => 'Las Engsel Portal',
            'amount' => 250000,
            'spent_at' => $today,
            'payment_method' => 'Kas Tunai',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $dashboard = $service->getDashboardData();
        // Opening (11.5M) + Income (500k) - Expense (750k) = 11.25M
        $this->assertSame(11250000, $dashboard['net_cash_balance']);
        // Cash: 1.5M + 200k - 250k = 1.45M
        $this->assertSame(1450000, $dashboard['current_cash_balance']);
        // Bank: 10M + 300k - 500k = 9.8M
        $this->assertSame(9800000, $dashboard['current_bank_balance']);

        $official = $service->getOfficialMonthlyReport($ym);
        $this->assertSame(11500000, $official['opening_total']);
        $this->assertSame(200000, $official['income_cash']);
        $this->assertSame(300000, $official['income_bank']);
        $this->assertSame(500000, $official['routine_total']);
        $this->assertSame(250000, $official['non_routine_total']);
        $this->assertSame(1450000, $official['closing_cash']);
        $this->assertSame(9800000, $official['closing_bank']);
        $this->assertSame(11250000, $official['closing_total']);

        $this->get(route('reports.official', ['month' => $ym]))
            ->assertOk()
            ->assertSee('Cluster Harmony 2')
            ->assertSee('Pak Hendro RT 01')
            ->assertSee('Pak Slamet RT 02')
            ->assertSee('Honor Satpam')
            ->assertSee('Las Engsel Portal');
    }

    public function test_resident_csv_template_and_import_support_comma_and_semicolon_with_upsert(): void
    {
        $templateResp = $this->get(route('residents.template-csv'));
        $templateResp->assertOk();
        $this->assertStringContainsString('text/csv', (string) $templateResp->headers->get('content-type'));

        // Import using semicolon delimiter (Indonesian Excel default) + UTF-8 BOM
        $csvContent = "\xEF\xBB\xBFkode_unit;blok;nama_warga;no_hp;tarif_ipl;mulai_ipl;terakhir_bayar;catatan\n"
            ."E-01;Blok E;Andi Gunawan;081234567890;200000;2026-07;2026-11;Warga baru\n"
            ."E-02;Blok E;Sari Kusuma;081298765432;250.000;2026-07;2026-11;\n";

        $file = UploadedFile::fake()->createWithContent('warga-excel.csv', $csvContent);

        $this->post(route('residents.import-csv'), [
            'csv_file' => $file,
        ])->assertRedirect(route('residents.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('residents', [
            'unit_code' => 'E-01',
            'name' => 'Andi Gunawan',
            'monthly_fee' => 200000,
        ]);
        $this->assertDatabaseHas('residents', [
            'unit_code' => 'E-02',
            'name' => 'Sari Kusuma',
            'monthly_fee' => 250000,
        ]);

        // Re-import with comma delimiter to upsert E-01
        $csvUpdate = "kode_unit,blok,nama_warga,no_hp,tarif_ipl,mulai_ipl,terakhir_bayar,catatan\n"
            ."E-01,Blok E,Andi Gunawan Updated,081200000000,225000,2026-07,2026-12,Update\n";

        $file2 = UploadedFile::fake()->createWithContent('warga-update.csv', $csvUpdate);

        $this->post(route('residents.import-csv'), [
            'csv_file' => $file2,
        ])->assertRedirect(route('residents.index'))->assertSessionHas('success');

        $this->assertSame(2, Resident::query()->count());
        $this->assertDatabaseHas('residents', [
            'unit_code' => 'E-01',
            'name' => 'Andi Gunawan Updated',
            'monthly_fee' => 225000,
            'last_paid_month' => '2026-12',
        ]);
    }

    public function test_digital_payment_receipt_and_non_rutin_category_creation(): void
    {
        $this->post(route('expense-categories.store'), [
            'name' => 'Perbaikan Jalan Paving',
            'color' => '#F59E0B',
            'group_type' => 'non_rutin',
        ])->assertRedirect();

        $this->assertDatabaseHas('expense_categories', [
            'name' => 'Perbaikan Jalan Paving',
            'group_type' => 'non_rutin',
        ]);

        $resident = Resident::factory()->create([
            'unit_code' => 'C-05',
            'block' => 'Blok C',
            'name' => 'Eko Prasetyo',
            'monthly_fee' => 250000,
        ]);

        $payment = IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-202612-0099',
            'billing_month' => '2026-12',
            'amount' => 250000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'QRIS',
            'reference_code' => 'QR-8877',
        ]);

        $this->get(route('payments.receipt', $payment))
            ->assertOk()
            ->assertSee('IPL-202612-0099')
            ->assertSee('Eko Prasetyo')
            ->assertSee('C-05')
            ->assertSee('LUNAS')
            ->assertSee('https://wa.me/62');
    }

    public function test_whatsapp_url_helper_annual_matrix_and_full_csv_exports(): void
    {
        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $this->assertStringStartsWith('https://wa.me/628123456789?text=', (string) $service->buildWhatsAppUrl('0812-3456-789', 'Halo'));
        $this->assertNull($service->buildWhatsAppUrl('', 'Halo'));

        $category = ExpenseCategory::factory()->create(['name' => 'Keamanan', 'group_type' => 'rutin']);
        $resident = Resident::factory()->create([
            'unit_code' => 'A-10',
            'block' => 'Blok A',
            'name' => 'Rahmat Hidayat',
            'phone' => '081299998888',
            'monthly_fee' => 200000,
            'start_billing_month' => now()->startOfYear()->format('Y-m'),
            'last_paid_month' => now()->subMonth()->format('Y-m'),
        ]);

        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-MAT-0001',
            'billing_month' => now()->startOfYear()->format('Y-m'),
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
        ]);

        Expense::query()->create([
            'expense_category_id' => $category->id,
            'reference_number' => 'OUT-CSV-0001',
            'title' => 'Honor Satpam',
            'amount' => 500000,
            'spent_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
        ]);

        // Arrears page renders direct wa.me button
        $this->get(route('arrears.index'))
            ->assertOk()
            ->assertSee('https://wa.me/6281299998888');

        // 12-Month Matrix view + CSV
        $this->get(route('reports.matrix', ['year' => now()->year]))
            ->assertOk()
            ->assertSee('Matriks Rekap IPL Tahun '.now()->year)
            ->assertSee('A-10')
            ->assertSee('Rahmat Hidayat');

        foreach ([
            route('payments.export-csv'),
            route('expenses.export-csv'),
            route('arrears.export-csv'),
            route('residents.export-csv'),
            route('reports.matrix-csv', ['year' => now()->year]),
        ] as $csvUrl) {
            $resp = $this->get($csvUrl);
            $resp->assertOk();
            $this->assertStringContainsString('text/csv', (string) $resp->headers->get('content-type'));
        }
    }

    public function test_public_transparency_portal_works_without_pin_hides_phone_and_respects_toggle(): void
    {
        Resident::factory()->create([
            'unit_code' => 'D-09',
            'block' => 'Blok D',
            'name' => 'Warga Rahasia',
            'phone' => '081987654321',
            'monthly_fee' => 150000,
            'last_paid_month' => now()->format('Y-m'),
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $setting = $service->getClusterSetting();
        $setting->update([
            'cluster_name' => 'Cluster Harmony Publik',
            'public_transparency_enabled' => true,
        ]);

        // Flush admin session so we test as an unauthenticated resident/guest
        $this->flushSession();

        // Wrong token returns 404
        $this->get(route('public.transparency', ['token' => 'wrong-token-123']))->assertNotFound();

        // Valid token renders read-only transparency WITHOUT resident phone number
        $this->get(route('public.transparency', ['token' => $setting->public_token]))
            ->assertOk()
            ->assertSee('Cluster Harmony Publik')
            ->assertSee('D-09')
            ->assertDontSee('081987654321');

        // Disabling transparency returns 404 even with valid token
        $setting->update(['public_transparency_enabled' => false]);
        $this->get(route('public.transparency', ['token' => $setting->public_token]))->assertNotFound();
    }

    public function test_pdf_import_commit_creates_residents_splits_months_and_skips_duplicates(): void
    {
        $rows = [
            [
                'paid_at' => '2025-11-01',
                'unit_code' => 'B7-17',
                'block' => 'Blok 7',
                'resident_name' => 'Keluarga Contoh A',
                'start_month' => '2025-08',
                'months_count' => 3,
                'payment_method' => 'Transfer Bank',
                'total_amount' => 600000,
                'row_type' => 'ipl',
                'notes' => 'Impor PDF',
            ],
            [
                'paid_at' => '2025-11-02',
                'unit_code' => 'B11-17',
                'block' => 'Blok 11',
                'resident_name' => 'Keluarga Contoh B',
                'start_month' => '2025-10',
                'months_count' => 2,
                'payment_method' => 'Tunai',
                'total_amount' => 574000,
                'row_type' => 'cicilan',
                'notes' => 'Cicilan tunggakan IPL',
            ],
            [
                'paid_at' => '2025-11-22',
                'unit_code' => 'LAIN-2511-01',
                'block' => 'Kas Lainnya',
                'resident_name' => 'Titipan Kas Kegiatan',
                'start_month' => '2025-11',
                'months_count' => 1,
                'payment_method' => 'Transfer Bank',
                'total_amount' => 1000000,
                'row_type' => 'non_ipl',
                'notes' => 'Pemasukan Non-IPL',
            ],
        ];

        $this->post(route('payments.import-pdf.commit'), [
            'rows_json' => json_encode($rows, JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('payments.index'))->assertSessionHas('success');

        // Exact total cash + transfer preserved: 600k + 574k + 1M = 2,174,000
        $this->assertSame(2174000, (int) IplPayment::query()->sum('amount'));
        $this->assertSame(6, IplPayment::query()->count());

        // Active IPL residents created and last_paid_month advanced
        $resA = Resident::query()->where('unit_code', 'B7-17')->firstOrFail();
        $this->assertTrue($resA->is_active);
        $this->assertSame('2025-10', $resA->last_paid_month);

        // Non-IPL resident created as inactive so it never creates fake arrears
        $resNonIpl = Resident::query()->where('unit_code', 'LAIN-2511-01')->firstOrFail();
        $this->assertFalse($resNonIpl->is_active);

        // Re-submitting identical rows skips all duplicates cleanly without error
        $this->post(route('payments.import-pdf.commit'), [
            'rows_json' => json_encode($rows, JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('payments.index'))->assertSessionHas('success');

        $this->assertSame(6, IplPayment::query()->count());
        $this->assertSame(2174000, (int) IplPayment::query()->sum('amount'));
    }

    public function test_reports_page_displays_selectable_monthly_statement_and_daily_payment_trend(): void
    {
        $cat = ExpenseCategory::factory()->create(['name' => 'Keamanan', 'group_type' => 'rutin']);
        $res1 = Resident::factory()->create(['unit_code' => 'B1-01', 'monthly_fee' => 200000]);
        $res2 = Resident::factory()->create(['unit_code' => 'B1-02', 'monthly_fee' => 200000]);

        // Early month payment (Nov 3, 2025) & Late month payment (Nov 25, 2025)
        IplPayment::query()->create([
            'resident_id' => $res1->id,
            'receipt_number' => 'IPL-202511-0001',
            'billing_month' => '2025-11',
            'amount' => 600000,
            'paid_at' => '2025-11-03',
            'payment_method' => 'Transfer Bank',
        ]);

        IplPayment::query()->create([
            'resident_id' => $res2->id,
            'receipt_number' => 'IPL-202511-0002',
            'billing_month' => '2025-11',
            'amount' => 400000,
            'paid_at' => '2025-11-25',
            'payment_method' => 'Tunai',
        ]);

        Expense::query()->create([
            'expense_category_id' => $cat->id,
            'reference_number' => 'OUT-202511-0001',
            'title' => 'Honor Satpam Nov',
            'amount' => 300000,
            'spent_at' => '2025-11-05',
            'payment_method' => 'Transfer Bank',
        ]);

        /** @var IplBillingService $service */
        $service = app(IplBillingService::class);
        $pageData = $service->getMonthlyReportPageData('2025-11');

        $this->assertSame(60, $pageData['daily_trend']['early_pct']);
        $this->assertSame(0, $pageData['daily_trend']['mid_pct']);
        $this->assertSame(40, $pageData['daily_trend']['late_pct']);
        $this->assertSame(600000, $pageData['daily_trend']['early_amount']);
        $this->assertSame(400000, $pageData['daily_trend']['late_amount']);
        $this->assertSame(6, count($pageData['monthly_payment_trend']['months']));

        $this->get(route('reports.index', ['month' => '2025-11']))
            ->assertOk()
            ->assertSee('Laporan Keuangan November 2025')
            ->assertSee('Sisa Saldo Awal')
            ->assertSee('Pemasukan November 2025')
            ->assertSee('Pengeluaran November 2025')
            ->assertSee('Saldo Akhir')
            ->assertSee('Saldo Kas (Tunai)')
            ->assertSee('Saldo Bank')
            ->assertSee('Pemasukan &amp; Pengeluaran (November 2025)', false)
            ->assertSee('Porsi Pengeluaran (November 2025)')
            ->assertSee('Tren Pembayaran Harian (November 2025)')
            ->assertSee('Tren Pembayaran Bulanan (6 Bulan)');
    }
}
