<?php

namespace App\Http\Controllers;

use App\Services\IplBillingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(): View
    {
        return view('dashboard', [
            'data' => $this->billingService->getDashboardData(),
            'billing' => $this->billingService,
        ]);
    }
}
