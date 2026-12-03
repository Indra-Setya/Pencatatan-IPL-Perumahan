<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IplPayment;
use App\Models\IplProfile;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IplBillingService
{
    /**
     * @var array<int, string>
     */
    private const MONTH_SHORT_ID = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * @var array<int, string>
     */
    private const MONTH_LONG_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function currentMonth(): string
    {
        return now()->format('Y-m');
    }

    public function previousMonth(): string
    {
        return now()->subMonth()->format('Y-m');
    }

    public function formatMonthShort(string $ym): string
    {
        $date = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();

        return self::MONTH_SHORT_ID[$date->month].' '.$date->year;
    }

    public function formatMonthLong(string $ym): string
    {
        $date = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();

        return self::MONTH_LONG_ID[$date->month].' '.$date->year;
    }

    public function formatMonthCompact(string $ym): string
    {
        $date = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();

        return self::MONTH_SHORT_ID[$date->month].' '.substr((string) $date->year, 2);
    }

    public function formatRupiah(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Return the single personal IPL profile, initializing a default one paid up to last month if absent.
     */
    public function getProfile(): IplProfile
    {
        return IplProfile::query()->firstOrCreate([], [
            'property_name' => 'Rumah Pribadi',
            'unit_label' => 'Unit Utama',
            'monthly_fee' => 250000,
            'due_day' => 10,
            'start_billing_month' => now()->subMonths(5)->format('Y-m'),
            'last_paid_month' => $this->previousMonth(),
            'management_name' => 'Pengelola Lingkungan / RT',
        ]);
    }

    /**
     * @return list<string>
     */
    public function monthSequence(string $startYm, string $endYm): array
    {
        if ($startYm > $endYm) {
            return [];
        }

        $months = [];
        $cursor = Carbon::createFromFormat('Y-m', $startYm)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $endYm)->startOfMonth();

        while ($cursor->lessThanOrEqualTo($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $months;
    }

    /**
     * Compute personal IPL status, unpaid/overdue months, and next payable month.
     *
     * @return array{
     *     profile: IplProfile,
     *     unpaid_months: list<string>,
     *     unpaid_items: list<array{month: string, label: string, short_label: string, amount: int, is_overdue: bool, due_date: string}>,
     *     unpaid_count: int,
     *     overdue_count: int,
     *     total_arrears: int,
     *     status: string,
     *     status_label: string,
     *     effective_last_paid_month: ?string,
     *     effective_last_paid_label: string,
     *     next_payable_month: string,
     *     next_payable_label: string,
     *     is_current_month_paid: bool
     * }
     */
    public function getPersonalBillingStatus(?string $asOfMonth = null): array
    {
        $profile = $this->getProfile();
        $asOf = $asOfMonth ?? $this->currentMonth();
        $today = now();

        $paidMonths = IplPayment::query()->pluck('billing_month')->all();
        $paidLookup = array_fill_keys($paidMonths, true);

        $maxRecorded = count($paidMonths) > 0 ? max($paidMonths) : null;
        $effectiveLastPaid = $profile->last_paid_month;

        if ($maxRecorded !== null && ($effectiveLastPaid === null || $maxRecorded > $effectiveLastPaid)) {
            $effectiveLastPaid = $maxRecorded;
        }

        $checkFrom = $profile->start_billing_month;

        if ($profile->last_paid_month !== null) {
            $afterBaseline = Carbon::createFromFormat('Y-m', $profile->last_paid_month)
                ->startOfMonth()
                ->addMonth()
                ->format('Y-m');

            if ($afterBaseline > $checkFrom) {
                $checkFrom = $afterBaseline;
            }
        }

        $unpaidMonths = [];
        $unpaidItems = [];
        $overdueCount = 0;

        foreach ($this->monthSequence($checkFrom, $asOf) as $month) {
            if (! isset($paidLookup[$month])) {
                $unpaidMonths[] = $month;
                $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
                $dueDate = $monthStart->copy()->day(min($profile->due_day, $monthStart->daysInMonth));
                $isOverdue = $month < $asOf || $today->greaterThan($dueDate);

                if ($isOverdue) {
                    $overdueCount++;
                }

                $unpaidItems[] = [
                    'month' => $month,
                    'label' => $this->formatMonthLong($month),
                    'short_label' => $this->formatMonthCompact($month),
                    'amount' => $profile->monthly_fee,
                    'is_overdue' => $isOverdue,
                    'due_date' => $dueDate->format('d/m/Y'),
                ];
            }
        }

        $groupedUnpaidItems = $this->groupUnpaidItemsByPastYear($unpaidItems, (int) substr($asOf, 0, 4), $profile->monthly_fee);
        $compactArrearsBadges = array_map(fn (array $g): string => $g['short_label'], $groupedUnpaidItems);

        $unpaidCount = count($unpaidMonths);
        $isCurrentMonthPaid = ($profile->last_paid_month !== null && $profile->last_paid_month >= $asOf)
            || isset($paidLookup[$asOf]);

        if ($unpaidCount === 0) {
            $status = 'lunas';
            $statusLabel = 'Lunas s/d Bulan Ini';
        } elseif ($overdueCount === 0) {
            $status = 'tagihan_berjalan';
            $statusLabel = 'Tagihan Bulan Ini Belum Dibayar';
        } else {
            $status = 'menunggak';
            $statusLabel = $unpaidCount === 1
                ? 'Menunggak 1 Bulan (Lewat Jatuh Tempo)'
                : "Menunggak {$unpaidCount} Bulan";
        }

        if ($unpaidCount > 0) {
            $nextPayable = $unpaidMonths[0];
        } elseif ($effectiveLastPaid !== null) {
            $nextPayable = Carbon::createFromFormat('Y-m', $effectiveLastPaid)
                ->startOfMonth()
                ->addMonth()
                ->format('Y-m');
        } else {
            $nextPayable = $asOf;
        }

        return [
            'profile' => $profile,
            'unpaid_months' => $unpaidMonths,
            'unpaid_items' => $unpaidItems,
            'grouped_unpaid_items' => $groupedUnpaidItems,
            'compact_arrears_badges' => $compactArrearsBadges,
            'unpaid_count' => $unpaidCount,
            'overdue_count' => $overdueCount,
            'total_arrears' => $unpaidCount * $profile->monthly_fee,
            'status' => $status,
            'status_label' => $statusLabel,
            'effective_last_paid_month' => $effectiveLastPaid,
            'effective_last_paid_label' => $effectiveLastPaid !== null ? $this->formatMonthShort($effectiveLastPaid) : 'Belum diatur',
            'next_payable_month' => $nextPayable,
            'next_payable_label' => $this->formatMonthShort($nextPayable),
            'is_current_month_paid' => $isCurrentMonthPaid,
        ];
    }

    /**
     * Collapse unpaid months from previous years into year-only entries (e.g. "2023", "2024", "2025"),
     * while keeping current-year unpaid entries at monthly granularity (e.g. "Jan 26", "Feb 26").
     *
     * @param  list<array{month: string, label: string, short_label: string, amount: int, is_overdue: bool, due_date: string}>  $unpaidItems
     * @return list<array{
     *     type: string,
     *     label: string,
     *     short_label: string,
     *     detail: string,
     *     start_month: string,
     *     months_count: int,
     *     amount: int,
     *     is_overdue: bool,
     *     due_date: ?string
     * }>
     */
    private function groupUnpaidItemsByPastYear(array $unpaidItems, int $currentYear, int $monthlyFee): array
    {
        $byYear = [];

        foreach ($unpaidItems as $item) {
            $yr = (int) substr($item['month'], 0, 4);
            $byYear[$yr][] = $item;
        }

        ksort($byYear);
        $grouped = [];

        foreach ($byYear as $yr => $items) {
            if ($yr < $currentYear) {
                $count = count($items);
                $first = $items[0];
                $last = $items[$count - 1];
                $detail = $count === 12
                    ? '1 tahun penuh (12 bulan belum dibayar)'
                    : ($count === 1
                        ? "1 bulan ({$first['label']})"
                        : "{$count} bulan ({$first['short_label']} – {$last['short_label']})");

                $grouped[] = [
                    'type' => 'year',
                    'label' => "Tahun {$yr}",
                    'short_label' => (string) $yr,
                    'detail' => $detail,
                    'start_month' => $first['month'],
                    'months_count' => $count,
                    'amount' => $count * $monthlyFee,
                    'is_overdue' => true,
                    'due_date' => null,
                ];
            } else {
                foreach ($items as $item) {
                    $grouped[] = [
                        'type' => 'month',
                        'label' => "IPL {$item['label']}",
                        'short_label' => $item['short_label'],
                        'detail' => "Jatuh tempo {$item['due_date']}",
                        'start_month' => $item['month'],
                        'months_count' => 1,
                        'amount' => $item['amount'],
                        'is_overdue' => $item['is_overdue'],
                        'due_date' => $item['due_date'],
                    ];
                }
            }
        }

        return $grouped;
    }

    /**
     * Build a 12-month IPL status calendar for a given year.
     *
     * @return list<array<string, mixed>>
     */
    public function getAnnualIplCalendar(int $year): array
    {
        $profile = $this->getProfile();
        $currentMonth = $this->currentMonth();
        $today = now();

        $paymentsByMonth = IplPayment::query()
            ->where('billing_month', 'like', "{$year}-%")
            ->get()
            ->keyBy('billing_month');

        $months = [];

        for ($m = 1; $m <= 12; $m++) {
            $ym = sprintf('%04d-%02d', $year, $m);
            $monthStart = Carbon::create($year, $m, 1)->startOfMonth();
            $dueDate = $monthStart->copy()->day(min($profile->due_day, $monthStart->daysInMonth));
            $payment = $paymentsByMonth->get($ym);

            if ($payment !== null) {
                $state = 'paid';
                $stateLabel = 'Lunas';
                $amount = $payment->amount;
            } elseif ($profile->last_paid_month !== null && $ym <= $profile->last_paid_month && $ym >= $profile->start_billing_month) {
                $state = 'settled_baseline';
                $stateLabel = 'Lunas (Awal)';
                $amount = $profile->monthly_fee;
            } elseif ($ym < $profile->start_billing_month) {
                $state = 'before_start';
                $stateLabel = 'Belum Mulai';
                $amount = 0;
            } elseif ($ym > $currentMonth) {
                $state = 'upcoming';
                $stateLabel = 'Akan Datang';
                $amount = $profile->monthly_fee;
            } elseif ($ym < $currentMonth || $today->greaterThan($dueDate)) {
                $state = 'overdue';
                $stateLabel = 'Menunggak';
                $amount = $profile->monthly_fee;
            } else {
                $state = 'due';
                $stateLabel = 'Belum Bayar';
                $amount = $profile->monthly_fee;
            }

            $months[] = [
                'month' => $ym,
                'month_short' => self::MONTH_SHORT_ID[$m],
                'month_long' => self::MONTH_LONG_ID[$m],
                'state' => $state,
                'state_label' => $stateLabel,
                'amount' => $amount,
                'payment' => $payment,
                'due_date' => $dueDate->format('d M Y'),
            ];
        }

        return $months;
    }

    /**
     * Record 1 or more consecutive monthly personal IPL payments.
     *
     * @return Collection<int, IplPayment>
     */
    public function recordPayment(
        string $startMonth,
        int $monthsCount,
        int $amountPerMonth,
        string $paidAt,
        string $paymentMethod,
        ?string $referenceCode = null,
        ?string $notes = null,
    ): Collection {
        $targetMonths = [];
        $cursor = Carbon::createFromFormat('Y-m', $startMonth)->startOfMonth();

        for ($i = 0; $i < $monthsCount; $i++) {
            $targetMonths[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        $existingMonths = IplPayment::query()
            ->whereIn('billing_month', $targetMonths)
            ->pluck('billing_month')
            ->all();

        if (count($existingMonths) > 0) {
            $labels = implode(', ', array_map(fn (string $m): string => $this->formatMonthShort($m), $existingMonths));

            throw ValidationException::withMessages([
                'billing_month' => "Pembayaran IPL periode {$labels} sudah tercatat lunas.",
            ]);
        }

        $profile = $this->getProfile();

        return DB::transaction(function () use ($profile, $targetMonths, $amountPerMonth, $paidAt, $paymentMethod, $referenceCode, $notes): Collection {
            $created = collect();

            foreach ($targetMonths as $month) {
                $payment = IplPayment::query()->create([
                    'receipt_number' => $this->generateReceiptNumber($month),
                    'billing_month' => $month,
                    'amount' => $amountPerMonth,
                    'paid_at' => $paidAt,
                    'payment_method' => $paymentMethod,
                    'reference_code' => $referenceCode,
                    'is_initial_sync' => false,
                    'notes' => $notes,
                ]);

                $created->push($payment);
            }

            $this->advanceLastPaidMonthContiguously($profile);

            return $created;
        });
    }

    public function advanceLastPaidMonthContiguously(IplProfile $profile): void
    {
        $paidMonths = IplPayment::query()->pluck('billing_month')->all();
        $paidLookup = array_fill_keys($paidMonths, true);

        $current = $profile->last_paid_month;

        if ($current === null) {
            $cursor = Carbon::createFromFormat('Y-m', $profile->start_billing_month)->startOfMonth();
            while (isset($paidLookup[$cursor->format('Y-m')])) {
                $current = $cursor->format('Y-m');
                $cursor->addMonth();
            }
        } else {
            $cursor = Carbon::createFromFormat('Y-m', $current)->startOfMonth()->addMonth();
            while (isset($paidLookup[$cursor->format('Y-m')])) {
                $current = $cursor->format('Y-m');
                $cursor->addMonth();
            }
        }

        if ($current !== $profile->last_paid_month) {
            $profile->update(['last_paid_month' => $current]);
        }
    }

    public function handleDeletedPayment(IplPayment $payment): void
    {
        $profile = $this->getProfile();

        if ($profile->last_paid_month === $payment->billing_month) {
            $previous = Carbon::createFromFormat('Y-m', $payment->billing_month)
                ->startOfMonth()
                ->subMonth()
                ->format('Y-m');

            $profile->update([
                'last_paid_month' => $previous >= $profile->start_billing_month ? $previous : null,
            ]);
        }
    }

    public function generateReceiptNumber(string $billingMonth): string
    {
        $ymClean = str_replace('-', '', $billingMonth);
        $prefix = "IPL-{$ymClean}-";
        $latest = IplPayment::query()
            ->where('receipt_number', 'like', "{$prefix}%")
            ->orderByDesc('receipt_number')
            ->value('receipt_number');

        $nextSeq = 1;

        if (is_string($latest)) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public function generateExpenseReference(string $spentAt): string
    {
        $ymClean = Carbon::parse($spentAt)->format('Ym');
        $prefix = "OUT-{$ymClean}-";
        $latest = Expense::query()
            ->where('reference_number', 'like', "{$prefix}%")
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSeq = 1;

        if (is_string($latest)) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $currentMonth = $this->currentMonth();
        $previousMonth = $this->previousMonth();
        $currentStart = Carbon::createFromFormat('Y-m', $currentMonth)->startOfMonth();
        $currentEnd = $currentStart->copy()->endOfMonth();
        $prevStart = Carbon::createFromFormat('Y-m', $previousMonth)->startOfMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();

        $billingStatus = $this->getPersonalBillingStatus($currentMonth);

        $iplThisMonth = (int) IplPayment::query()
            ->whereBetween('paid_at', [$currentStart->toDateString(), $currentEnd->toDateString()])
            ->sum('amount');

        $iplPrevMonth = (int) IplPayment::query()
            ->whereBetween('paid_at', [$prevStart->toDateString(), $prevEnd->toDateString()])
            ->sum('amount');

        $expenseThisMonth = (int) Expense::query()
            ->whereBetween('spent_at', [$currentStart->toDateString(), $currentEnd->toDateString()])
            ->sum('amount');

        $expenseThisMonthCount = Expense::query()
            ->whereBetween('spent_at', [$currentStart->toDateString(), $currentEnd->toDateString()])
            ->count();

        $expensePrevMonth = (int) Expense::query()
            ->whereBetween('spent_at', [$prevStart->toDateString(), $prevEnd->toDateString()])
            ->sum('amount');

        $totalOutThisMonth = $iplThisMonth + $expenseThisMonth;
        $totalOutPrevMonth = $iplPrevMonth + $expensePrevMonth;

        $totalIplAll = (int) IplPayment::query()->sum('amount');
        $totalExpenseAll = (int) Expense::query()->sum('amount');
        $totalOutAll = $totalIplAll + $totalExpenseAll;

        $sixMonthsStart = $currentStart->copy()->subMonths(5)->format('Y-m');
        $chartMonths = $this->monthSequence($sixMonthsStart, $currentMonth);
        $monthlySeries = $this->buildMonthlySpendingSeries($chartMonths);
        $avgMonthlySpending = count($monthlySeries['total']) > 0
            ? (int) round(array_sum($monthlySeries['total']) / count($monthlySeries['total']))
            : 0;

        $spendingByCategory = $this->getSpendingBreakdownWithIpl($sixMonthsStart, $currentMonth);
        $recentCalendar = array_slice($this->getAnnualIplCalendar((int) now()->year), max(0, now()->month - 6), 6);

        $recentPayments = IplPayment::query()
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (IplPayment $p): array => [
                'type' => 'ipl',
                'title' => 'Bayar IPL · '.$this->formatMonthLong($p->billing_month),
                'subtitle' => $p->payment_method.($p->reference_code ? ' · '.$p->reference_code : ''),
                'amount' => $p->amount,
                'date' => $p->paid_at,
                'reference' => $p->receipt_number,
            ]);

        $recentExpenses = Expense::query()
            ->with('category')
            ->orderByDesc('spent_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Expense $e): array => [
                'type' => 'expense',
                'title' => $e->title,
                'subtitle' => $e->category->name.' · '.$e->payment_method,
                'amount' => $e->amount,
                'date' => $e->spent_at,
                'reference' => $e->reference_number,
            ]);

        $recentActivities = $recentPayments
            ->concat($recentExpenses)
            ->sortByDesc(fn (array $item): string => $item['date']->format('Y-m-d').'-'.$item['reference'])
            ->take(8)
            ->values();

        return [
            'current_month' => $currentMonth,
            'current_month_label' => $this->formatMonthLong($currentMonth),
            'previous_month' => $previousMonth,
            'previous_month_label' => $this->formatMonthLong($previousMonth),
            'billing_status' => $billingStatus,
            'ipl_this_month' => $iplThisMonth,
            'ipl_prev_month' => $iplPrevMonth,
            'expense_this_month' => $expenseThisMonth,
            'expense_this_month_count' => $expenseThisMonthCount,
            'expense_prev_month' => $expensePrevMonth,
            'total_out_this_month' => $totalOutThisMonth,
            'total_out_prev_month' => $totalOutPrevMonth,
            'total_ipl_all' => $totalIplAll,
            'total_expense_all' => $totalExpenseAll,
            'total_out_all' => $totalOutAll,
            'avg_monthly_spending' => $avgMonthlySpending,
            'monthly_series' => $monthlySeries,
            'spending_by_category' => $spendingByCategory,
            'recent_calendar' => $recentCalendar,
            'recent_activities' => $recentActivities,
        ];
    }

    /**
     * @param  list<string>  $months
     * @return array{
     *     months: list<string>,
     *     labels: list<string>,
     *     ipl: list<int>,
     *     expense: list<int>,
     *     total: list<int>,
     *     cumulative: list<int>,
     *     rows: list<array<string, mixed>>
     * }
     */
    public function buildMonthlySpendingSeries(array $months): array
    {
        if (count($months) === 0) {
            return [
                'months' => [],
                'labels' => [],
                'ipl' => [],
                'expense' => [],
                'total' => [],
                'cumulative' => [],
                'rows' => [],
            ];
        }

        $firstStart = Carbon::createFromFormat('Y-m', $months[0])->startOfMonth();
        $lastEnd = Carbon::createFromFormat('Y-m', end($months))->endOfMonth();

        $iplByMonth = IplPayment::query()
            ->whereBetween('paid_at', [$firstStart->toDateString(), $lastEnd->toDateString()])
            ->get(['paid_at', 'amount'])
            ->groupBy(fn (IplPayment $p): string => $p->paid_at->format('Y-m'))
            ->map(fn (Collection $group): int => (int) $group->sum('amount'));

        $expensesByMonth = Expense::query()
            ->whereBetween('spent_at', [$firstStart->toDateString(), $lastEnd->toDateString()])
            ->get(['spent_at', 'amount'])
            ->groupBy(fn (Expense $e): string => $e->spent_at->format('Y-m'))
            ->map(fn (Collection $group): int => (int) $group->sum('amount'));

        $labels = [];
        $ipl = [];
        $expense = [];
        $total = [];
        $cumulative = [];
        $rows = [];
        $runningTotal = 0;

        foreach ($months as $ym) {
            $iplVal = (int) ($iplByMonth[$ym] ?? 0);
            $expVal = (int) ($expensesByMonth[$ym] ?? 0);
            $sumVal = $iplVal + $expVal;
            $runningTotal += $sumVal;

            $shortLabel = $this->formatMonthCompact($ym);
            $labels[] = $shortLabel;
            $ipl[] = $iplVal;
            $expense[] = $expVal;
            $total[] = $sumVal;
            $cumulative[] = $runningTotal;

            $rows[] = [
                'month' => $ym,
                'label' => $this->formatMonthLong($ym),
                'short_label' => $shortLabel,
                'ipl' => $iplVal,
                'expense' => $expVal,
                'total' => $sumVal,
                'cumulative' => $runningTotal,
            ];
        }

        return [
            'months' => $months,
            'labels' => $labels,
            'ipl' => $ipl,
            'expense' => $expense,
            'total' => $total,
            'cumulative' => $cumulative,
            'rows' => $rows,
        ];
    }

    /**
     * Breakdown of total personal housing spending (IPL + other household expense categories).
     *
     * @return list<array{name: string, color: string, total: int, count: int, percentage: float}>
     */
    public function getSpendingBreakdownWithIpl(string $startYm, string $endYm): array
    {
        $start = Carbon::createFromFormat('Y-m', $startYm)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $endYm)->endOfMonth()->toDateString();

        $iplTotal = (int) IplPayment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');
        $iplCount = IplPayment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->count();

        $totals = Expense::query()
            ->selectRaw('expense_category_id, SUM(amount) as total_amount, COUNT(*) as items_count')
            ->whereBetween('spent_at', [$start, $end])
            ->groupBy('expense_category_id')
            ->get()
            ->keyBy('expense_category_id');

        $items = [];

        if ($iplTotal > 0) {
            $items[] = [
                'name' => 'Pembayaran IPL',
                'color' => '#10B981',
                'total' => $iplTotal,
                'count' => $iplCount,
                'percentage' => 0.0,
            ];
        }

        foreach (ExpenseCategory::query()->orderBy('name')->get() as $cat) {
            $row = $totals->get($cat->id);
            $total = $row !== null ? (int) $row->total_amount : 0;
            $count = $row !== null ? (int) $row->items_count : 0;

            if ($total > 0) {
                $items[] = [
                    'name' => $cat->name,
                    'color' => $cat->color,
                    'total' => $total,
                    'count' => $count,
                    'percentage' => 0.0,
                ];
            }
        }

        $grandTotal = array_sum(array_column($items, 'total'));

        foreach ($items as &$item) {
            $item['percentage'] = $grandTotal > 0 ? round(($item['total'] / $grandTotal) * 100, 1) : 0.0;
        }
        unset($item);

        usort($items, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(int $year, string $range = '6m'): array
    {
        if ($range === 'year') {
            $startYm = sprintf('%04d-01', $year);
            $endYm = sprintf('%04d-12', $year);
        } else {
            $endDate = now()->year === $year
                ? now()->startOfMonth()
                : Carbon::create($year, 12, 1)->startOfMonth();
            $startYm = $endDate->copy()->subMonths(5)->format('Y-m');
            $endYm = $endDate->format('Y-m');
        }

        $months = $this->monthSequence($startYm, $endYm);
        $monthlySeries = $this->buildMonthlySpendingSeries($months);
        $spendingByCategory = $this->getSpendingBreakdownWithIpl($startYm, $endYm);
        $billingStatus = $this->getPersonalBillingStatus();
        $annualCalendar = $this->getAnnualIplCalendar($year);

        $totalIpl = array_sum($monthlySeries['ipl']);
        $totalExpense = array_sum($monthlySeries['expense']);
        $grandTotal = $totalIpl + $totalExpense;
        $monthsCount = max(1, count($months));

        return [
            'year' => $year,
            'range' => $range,
            'period_label' => $this->formatMonthShort($startYm).' – '.$this->formatMonthShort($endYm),
            'total_ipl' => $totalIpl,
            'total_expense' => $totalExpense,
            'grand_total' => $grandTotal,
            'avg_monthly' => (int) round($grandTotal / $monthsCount),
            'total_arrears' => $billingStatus['total_arrears'],
            'unpaid_count' => $billingStatus['unpaid_count'],
            'monthly_series' => $monthlySeries,
            'spending_by_category' => $spendingByCategory,
            'annual_calendar' => $annualCalendar,
        ];
    }
}
