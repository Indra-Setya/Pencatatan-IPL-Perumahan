<?php

namespace Tests\Feature;

use App\Models\ClusterSetting;
use App\Models\IplPayment;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingGuideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['ipl_authenticated' => true]);
    }

    public function test_help_center_and_tour_hooks_render_across_all_main_pages(): void
    {
        $routes = [
            route('reports.index') => 'data-tour="report-hero"',
            route('payments.index') => 'data-tour="payments-table"',
            route('expenses.index') => 'data-tour="expenses-categories"',
            route('arrears.index') => 'data-tour="arrears-table"',
            route('residents.index') => 'data-tour="residents-actions"',
        ];

        foreach ($routes as $url => $expectedHook) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-open-dialog="modal-help-guide"', false)
                ->assertSee('Panduan Cepat LokaIPL')
                ->assertSee('data-start-tour', false)
                ->assertSee($expectedHook, false);
        }
    }

    public function test_onboarding_checklist_progress_updates_from_zero_to_complete(): void
    {
        // Fresh database: 0/4 steps completed
        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('id="onboarding-checklist-card"', false)
            ->assertSee('data-all-done="0"', false)
            ->assertSee('0/4 Langkah Selesai');

        // Configure cluster, add active resident, record payment
        ClusterSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'cluster_name' => 'Cluster Harmony 2',
                'opening_cash_balance' => 1000000,
                'opening_bank_balance' => 2000000,
                'admin_name' => 'Ibu Bendahara',
                'public_transparency_enabled' => true,
            ],
        );

        $resident = Resident::factory()->create([
            'unit_code' => 'A-01',
            'is_active' => true,
        ]);

        IplPayment::query()->create([
            'resident_id' => $resident->id,
            'receipt_number' => 'IPL-ONBOARD-001',
            'billing_month' => now()->format('Y-m'),
            'amount' => 200000,
            'paid_at' => now()->toDateString(),
            'payment_method' => 'Transfer Bank',
        ]);

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('data-all-done="1"', false)
            ->assertSee('4/4 Langkah Selesai');
    }
}
