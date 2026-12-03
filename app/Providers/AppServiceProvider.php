<?php

namespace App\Providers;

use App\Models\ExpenseCategory;
use App\Services\IplBillingService;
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

        View::composer('layouts.app', function (BladeView $view): void {
            /** @var IplBillingService $billing */
            $billing = app(IplBillingService::class);
            $personalStatus = $billing->getPersonalBillingStatus();

            $view->with([
                'quickStatus' => $personalStatus,
                'quickExpenseCategories' => ExpenseCategory::query()->orderBy('name')->get(),
                'quickArrearsBadgeCount' => $personalStatus['unpaid_count'],
                'quickBilling' => $billing,
            ]);
        });
    }
}
