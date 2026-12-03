<?php

namespace App\Http\Controllers;

use App\Services\IplBillingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArrearsController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $status = $this->billingService->getPersonalBillingStatus();
        $profile = $status['profile'];
        $currentYear = now()->year;
        $startYear = min($currentYear - 1, (int) substr($profile->start_billing_month, 0, 4));
        $years = range($currentYear + 1, $startYear);

        return view('arrears.index', [
            'status' => $status,
            'calendar' => $this->billingService->getAnnualIplCalendar($year),
            'selectedYear' => $year,
            'years' => $years,
            'previousMonth' => $this->billingService->previousMonth(),
            'previousMonthLabel' => $this->billingService->formatMonthLong($this->billingService->previousMonth()),
            'currentMonth' => $this->billingService->currentMonth(),
            'currentMonthLabel' => $this->billingService->formatMonthLong($this->billingService->currentMonth()),
            'billing' => $this->billingService,
        ]);
    }
}
