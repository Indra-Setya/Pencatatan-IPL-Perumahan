<?php

namespace App\Providers;

use App\Models\ExpenseCategory;
use App\Services\IplBillingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production') || request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        }

        Paginator::defaultView('vendor.pagination.lokaipl');

        View::composer('layouts.app', function (BladeView $view): void {
            /** @var IplBillingService $billing */
            $billing = app(IplBillingService::class);
            $residentSummaries = $billing->getAllResidentsSummaries(onlyActive: true);
            $arrearsCount = $residentSummaries->filter(fn (array $s): bool => $s['unpaid_count'] > 0)->count();

            $view->with([
                'quickResidentOptions' => $residentSummaries,
                'quickExpenseCategories' => ExpenseCategory::query()->orderBy('name')->get(),
                'quickArrearsBadgeCount' => $arrearsCount,
                'quickBilling' => $billing,
                'quickClusterSetting' => $billing->getClusterSetting(),
            ]);
        });
    }
}
