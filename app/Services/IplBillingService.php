<?php

namespace App\Services;

use App\Models\ClusterSetting;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InternalTransfer;
use App\Models\IplPayment;
use App\Models\Resident;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    /**
     * @var list<string>
     */
    private const CASH_METHODS = ['Tunai', 'Kas Tunai', 'Cash'];

    public function getClusterSetting(): ClusterSetting
    {
        $setting = ClusterSetting::query()->first();

        if ($setting === null) {
            return ClusterSetting::query()->create([
                'cluster_name' => 'Cluster Harmony',
                'bank_account_label' => 'Rekening Bank Kas Cluster',
                'opening_cash_balance' => 0,
                'opening_bank_balance' => 0,
                'admin_name' => 'Admin IPL',
                'chairman_rt1_name' => 'Ketua RT 001',
                'chairman_rt2_name' => 'Ketua RT 002',
                'public_transparency_enabled' => true,
                'public_token' => Str::lower(Str::random(16)),
            ]);
        }

        if ($setting->public_token === null || $setting->public_token === '') {
            $setting->update(['public_token' => Str::lower(Str::random(16))]);
        }

        return $setting;
    }

    public function buildWhatsAppUrl(?string $phone, string $message): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/[^\d]/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 9) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    public function isCashMethod(string $method): bool
    {
        return in_array(mb_strtolower(trim($method)), ['tunai', 'kas tunai', 'cash'], true);
    }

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

    public function formatCompactRupiah(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $abs = abs($amount);

        if ($abs >= 1_000_000_000) {
            return $sign.'Rp '.rtrim(rtrim(number_format($abs / 1_000_000_000, 2, ',', '.'), '0'), ',').' M';
        }

        if ($abs >= 1_000_000) {
            return $sign.'Rp '.rtrim(rtrim(number_format($abs / 1_000_000, 2, ',', '.'), '0'), ',').' jt';
        }

        if ($abs >= 1_000) {
            return $sign.'Rp '.rtrim(rtrim(number_format($abs / 1_000, 1, ',', '.'), '0'), ',').' rb';
        }

        return $sign.'Rp '.$abs;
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
     * Compute billing status, unpaid months, multi-year compact badges, and next payable month for a resident.
     * Past years (< current year) collapse to year-only badges ("2023", "2024", "2025"),
     * while the current year displays monthly badges ("Jan 26", "Feb 26", ...).
     *
     * @return array{
     *     resident: Resident,
     *     unpaid_months: list<string>,
     *     unpaid_month_labels: list<string>,
     *     compact_arrears_badges: list<string>,
     *     unpaid_count: int,
     *     overdue_past_count: int,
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
    public function getResidentBillingSummary(Resident $resident, ?string $asOfMonth = null): array
    {
        $asOf = $asOfMonth ?? $this->currentMonth();
        $paidMonths = $resident->relationLoaded('payments')
            ? $resident->payments->pluck('billing_month')->all()
            : $resident->payments()->pluck('billing_month')->all();

        $paidLookup = array_fill_keys($paidMonths, true);

        $maxRecordedMonth = count($paidMonths) > 0 ? max($paidMonths) : null;
        $effectiveLastPaid = $resident->last_paid_month;

        if ($maxRecordedMonth !== null && ($effectiveLastPaid === null || $maxRecordedMonth > $effectiveLastPaid)) {
            $effectiveLastPaid = $maxRecordedMonth;
        }

        if (! $resident->is_active) {
            $nextMonth = $effectiveLastPaid !== null
                ? Carbon::createFromFormat('Y-m', $effectiveLastPaid)->startOfMonth()->addMonth()->format('Y-m')
                : $asOf;

            return [
                'resident' => $resident,
                'unpaid_months' => [],
                'unpaid_month_labels' => [],
                'compact_arrears_badges' => [],
                'unpaid_count' => 0,
                'overdue_past_count' => 0,
                'total_arrears' => 0,
                'status' => 'nonaktif',
                'status_label' => 'Nonaktif',
                'effective_last_paid_month' => $effectiveLastPaid,
                'effective_last_paid_label' => $effectiveLastPaid !== null ? $this->formatMonthShort($effectiveLastPaid) : 'Belum pernah',
                'next_payable_month' => $nextMonth,
                'next_payable_label' => $this->formatMonthShort($nextMonth),
                'is_current_month_paid' => false,
            ];
        }

        $checkFrom = $resident->start_billing_month;

        if ($resident->last_paid_month !== null) {
            $afterBaseline = Carbon::createFromFormat('Y-m', $resident->last_paid_month)
                ->startOfMonth()
                ->addMonth()
                ->format('Y-m');

            if ($afterBaseline > $checkFrom) {
                $checkFrom = $afterBaseline;
            }
        }

        $unpaidMonths = [];

        foreach ($this->monthSequence($checkFrom, $asOf) as $month) {
            if (! isset($paidLookup[$month])) {
                $unpaidMonths[] = $month;
            }
        }

        $unpaidCount = count($unpaidMonths);
        $overduePastCount = count(array_filter($unpaidMonths, fn (string $m): bool => $m < $asOf));
        $isCurrentMonthPaid = ($resident->last_paid_month !== null && $resident->last_paid_month >= $asOf)
            || isset($paidLookup[$asOf]);

        if ($unpaidCount === 0) {
            $status = 'lunas';
            $statusLabel = 'Lunas';
        } elseif ($overduePastCount === 0 && $unpaidCount === 1) {
            $status = 'belum_bayar';
            $statusLabel = 'Belum Bayar Bulan Ini';
        } else {
            $status = 'menunggak';
            $statusLabel = "Menunggak {$unpaidCount} Bulan";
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

        $compactBadges = $this->buildCompactArrearsBadges($unpaidMonths, (int) substr($asOf, 0, 4));

        return [
            'resident' => $resident,
            'unpaid_months' => $unpaidMonths,
            'unpaid_month_labels' => array_map(fn (string $m): string => $this->formatMonthCompact($m), $unpaidMonths),
            'compact_arrears_badges' => $compactBadges,
            'unpaid_count' => $unpaidCount,
            'overdue_past_count' => $overduePastCount,
            'total_arrears' => $unpaidCount * $resident->monthly_fee,
            'status' => $status,
            'status_label' => $statusLabel,
            'effective_last_paid_month' => $effectiveLastPaid,
            'effective_last_paid_label' => $effectiveLastPaid !== null ? $this->formatMonthShort($effectiveLastPaid) : 'Belum pernah',
            'next_payable_month' => $nextPayable,
            'next_payable_label' => $this->formatMonthShort($nextPayable),
            'is_current_month_paid' => $isCurrentMonthPaid,
        ];
    }

    /**
     * Collapse unpaid months from past years (< currentYear) into year-only strings ("2023", "2024", "2025"),
     * keeping current-year unpaid entries at monthly granularity ("Jan 26", "Feb 26", ...).
     *
     * @param  list<string>  $unpaidMonths
     * @return list<string>
     */
    private function buildCompactArrearsBadges(array $unpaidMonths, int $currentYear): array
    {
        $badges = [];
        $seenPastYears = [];

        foreach ($unpaidMonths as $ym) {
            $yr = (int) substr($ym, 0, 4);

            if ($yr < $currentYear) {
                if (! isset($seenPastYears[$yr])) {
                    $seenPastYears[$yr] = true;
                    $badges[] = (string) $yr;
                }
            } else {
                $badges[] = $this->formatMonthCompact($ym);
            }
        }

        return $badges;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getAllResidentsSummaries(?string $asOfMonth = null, bool $onlyActive = true): Collection
    {
        $query = Resident::query()->with('payments')->orderBy('block')->orderBy('unit_code');

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get()->map(fn (Resident $resident): array => $this->getResidentBillingSummary($resident, $asOfMonth));
    }

    /**
     * Record 1 or more consecutive monthly IPL payments for a resident.
     *
     * @return Collection<int, IplPayment>
     */
    public function recordPayment(
        Resident $resident,
        string $startMonth,
        int $monthsCount,
        int $amountPerMonth,
        string $paidAt,
        string $paymentMethod,
        ?string $referenceCode = null,
        ?string $notes = null,
        int $discountTotal = 0,
        int $extraFundTotal = 0,
    ): Collection {
        $targetMonths = [];
        $cursor = Carbon::createFromFormat('Y-m', $startMonth)->startOfMonth();

        for ($i = 0; $i < $monthsCount; $i++) {
            $targetMonths[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        $existingMonths = $resident->payments()
            ->whereIn('billing_month', $targetMonths)
            ->pluck('billing_month')
            ->all();

        if (count($existingMonths) > 0) {
            $labels = implode(', ', array_map(fn (string $m): string => $this->formatMonthShort($m), $existingMonths));

            throw ValidationException::withMessages([
                'billing_month' => "Periode {$labels} sudah tercatat lunas untuk unit {$resident->unit_code}.",
            ]);
        }

        $grossIplTotal = $amountPerMonth * $monthsCount;
        $clampedDiscount = max(0, min($discountTotal, $grossIplTotal));
        $netIplTotal = $grossIplTotal - $clampedDiscount;
        $clampedExtra = max(0, $extraFundTotal);

        $baseIpl = intdiv($netIplTotal, $monthsCount);
        $remIpl = $netIplTotal - ($baseIpl * $monthsCount);

        $baseDiscount = intdiv($clampedDiscount, $monthsCount);
        $remDiscount = $clampedDiscount - ($baseDiscount * $monthsCount);

        $recordedAt = now();

        return DB::transaction(function () use (
            $resident,
            $targetMonths,
            $paidAt,
            $paymentMethod,
            $referenceCode,
            $notes,
            $baseIpl,
            $remIpl,
            $baseDiscount,
            $remDiscount,
            $clampedExtra,
            $recordedAt,
        ): Collection {
            $created = collect();

            foreach ($targetMonths as $index => $month) {
                $rowIpl = $baseIpl + ($index === 0 ? $remIpl : 0);
                $rowDiscount = $baseDiscount + ($index === 0 ? $remDiscount : 0);
                $rowExtra = $index === 0 ? $clampedExtra : 0;

                $payment = IplPayment::query()->create([
                    'resident_id' => $resident->id,
                    'receipt_number' => $this->generateReceiptNumber($month),
                    'billing_month' => $month,
                    'amount' => $rowIpl + $rowExtra,
                    'discount_amount' => $rowDiscount,
                    'extra_fund_amount' => $rowExtra,
                    'paid_at' => $paidAt,
                    'payment_method' => $paymentMethod,
                    'reference_code' => $referenceCode,
                    'is_initial_sync' => false,
                    'notes' => $notes,
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);

                $created->push($payment);
            }

            $this->advanceLastPaidMonthContiguously($resident);

            return $created;
        });
    }

    /**
     * Build a deterministic transfer-group key so multi-month payments submitted together
     * appear as 1 transfer row matching the real bank transfer / cash receipt nominal.
     */
    public function paymentGroupKey(IplPayment $payment): string
    {
        return implode('|', [
            (string) $payment->resident_id,
            $payment->paid_at->format('Y-m-d'),
            $payment->payment_method,
            (string) ($payment->reference_code ?? ''),
            $payment->created_at?->format('Y-m-d H:i') ?? '',
        ]);
    }

    /**
     * Find all sibling IplPayment rows belonging to the same transfer submission as $payment.
     *
     * @return Collection<int, IplPayment>
     */
    public function findTransferSiblings(IplPayment $payment): Collection
    {
        $targetKey = $this->paymentGroupKey($payment);

        $candidates = IplPayment::query()
            ->with('resident')
            ->where('resident_id', $payment->resident_id)
            ->whereDate('paid_at', $payment->paid_at->toDateString())
            ->where('payment_method', $payment->payment_method)
            ->when(
                $payment->reference_code === null || $payment->reference_code === '',
                fn ($q) => $q->where(fn ($sub) => $sub->whereNull('reference_code')->orWhere('reference_code', '')),
                fn ($q) => $q->where('reference_code', $payment->reference_code),
            )
            ->orderBy('billing_month')
            ->orderBy('id')
            ->get();

        $matched = $candidates
            ->filter(fn (IplPayment $item): bool => $this->paymentGroupKey($item) === $targetKey)
            ->values();

        return $matched->isNotEmpty() ? $matched : collect([$payment->loadMissing('resident')]);
    }

    /**
     * Group per-month IplPayment rows into transfer-level records sorted newest first.
     *
     * @param  Collection<int, IplPayment>  $payments
     * @return Collection<int, array<string, mixed>>
     */
    public function groupPaymentsIntoTransfers(Collection $payments): Collection
    {
        return $payments
            ->groupBy(fn (IplPayment $p): string => $this->paymentGroupKey($p))
            ->map(function (Collection $group): array {
                /** @var Collection<int, IplPayment> $sorted */
                $sorted = $group->sortBy('billing_month')->values();
                /** @var IplPayment $primary */
                $primary = $sorted->first();
                $months = $sorted->pluck('billing_month')->values()->all();
                $shortLabels = array_map(fn (string $m): string => $this->formatMonthShort($m), $months);
                $longLabels = array_map(fn (string $m): string => $this->formatMonthLong($m), $months);
                $count = count($months);

                $periodLabel = $count <= 4
                    ? implode(', ', $shortLabels)
                    : $shortLabels[0].' – '.$shortLabels[$count - 1]." ({$count} bln)";

                $periodLongLabel = $count <= 3
                    ? implode(', ', $longLabels)
                    : $longLabels[0].' – '.$longLabels[$count - 1]." ({$count} Bulan)";

                $firstNote = $sorted->first(fn (IplPayment $p): bool => filled($p->notes))?->notes;

                return [
                    'primary' => $primary,
                    'payments' => $sorted,
                    'resident' => $primary->resident,
                    'receipt_number' => $primary->receipt_number,
                    'reference_code' => $primary->reference_code,
                    'paid_at' => $primary->paid_at,
                    'payment_method' => $primary->payment_method,
                    'notes' => $firstNote,
                    'is_initial_sync' => (bool) $primary->is_initial_sync,
                    'months' => $months,
                    'month_short_labels' => $shortLabels,
                    'month_long_labels' => $longLabels,
                    'period_label' => $periodLabel,
                    'period_long_label' => $periodLongLabel,
                    'months_count' => $count,
                    'total_amount' => (int) $sorted->sum('amount'),
                    'total_discount' => (int) $sorted->sum('discount_amount'),
                    'total_extra_fund' => (int) $sorted->sum('extra_fund_amount'),
                    'max_id' => (int) $sorted->max('id'),
                ];
            })
            ->sortByDesc(fn (array $tx): string => $tx['paid_at']->format('Y-m-d').'-'.str_pad((string) $tx['max_id'], 10, '0', STR_PAD_LEFT))
            ->values();
    }

    public function advanceLastPaidMonthContiguously(Resident $resident): void
    {
        $paidMonths = $resident->payments()->pluck('billing_month')->all();
        $paidLookup = array_fill_keys($paidMonths, true);

        $current = $resident->last_paid_month;

        if ($current === null) {
            $cursor = Carbon::createFromFormat('Y-m', $resident->start_billing_month)->startOfMonth();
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

        if ($current !== $resident->last_paid_month) {
            $resident->update(['last_paid_month' => $current]);
        }
    }

    public function recalculateLastPaidMonthAfterRemoval(Resident $resident, array $removedMonths): void
    {
        $resident->refresh();

        if (count($removedMonths) === 0) {
            $this->advanceLastPaidMonthContiguously($resident);

            return;
        }

        sort($removedMonths);
        $earliestRemoved = $removedMonths[0];

        if ($resident->last_paid_month !== null && $resident->last_paid_month >= $earliestRemoved) {
            $previous = Carbon::createFromFormat('Y-m', $earliestRemoved)
                ->startOfMonth()
                ->subMonth()
                ->format('Y-m');

            $resident->update([
                'last_paid_month' => $previous >= $resident->start_billing_month ? $previous : null,
            ]);
        }

        $this->advanceLastPaidMonthContiguously($resident->fresh());
    }

    /**
     * Update a single payment or grouped multi-month transfer, including shifting its start billing_month
     * or resizing months_count while preserving transfer grouping and baseline last_paid_month safety.
     *
     * @param  array<string, mixed>  $validated
     * @return Collection<int, IplPayment>
     */
    public function updatePaymentTransfer(IplPayment $payment, array $validated, bool $applyGroup): Collection
    {
        $payment->loadMissing('resident');
        $resident = $payment->resident;
        $existingRows = $applyGroup
            ? $this->findTransferSiblings($payment)
            : collect([$payment]);

        /** @var Collection<int, IplPayment> $sortedExisting */
        $sortedExisting = $existingRows->sortBy('billing_month')->values();
        $oldMonths = $sortedExisting->pluck('billing_month')->values()->all();
        $existingIds = $sortedExisting->pluck('id')->values()->all();

        $startMonth = (string) ($validated['billing_month'] ?? $oldMonths[0] ?? $payment->billing_month);
        $monthsCount = max(1, min(60, (int) ($validated['months_count'] ?? max(1, count($oldMonths)))));

        $cursor = Carbon::createFromFormat('Y-m', $startMonth)->startOfMonth();
        $targetMonths = [];

        for ($i = 0; $i < $monthsCount; $i++) {
            $targetMonths[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        if ($resident !== null) {
            $conflicts = IplPayment::query()
                ->where('resident_id', $resident->id)
                ->whereNotIn('id', $existingIds)
                ->whereIn('billing_month', $targetMonths)
                ->orderBy('billing_month')
                ->pluck('billing_month')
                ->all();

            if (count($conflicts) > 0) {
                $labels = array_map(fn (string $m): string => $this->formatMonthShort($m), $conflicts);

                throw ValidationException::withMessages([
                    'billing_month' => 'Periode '.implode(', ', $labels)." sudah tercatat pada transaksi lain untuk unit {$resident->unit_code}.",
                ]);
            }
        }

        $totalAmount = (int) $validated['amount'];
        $baseAmount = intdiv($totalAmount, $monthsCount);
        $remAmount = $totalAmount - ($baseAmount * $monthsCount);

        $totalDiscount = (int) $sortedExisting->sum('discount_amount');
        $totalExtra = (int) $sortedExisting->sum('extra_fund_amount');
        $baseDiscount = intdiv($totalDiscount, $monthsCount);
        $remDiscount = $totalDiscount - ($baseDiscount * $monthsCount);

        $preservedCreatedAt = $sortedExisting->first()?->created_at ?? now();
        $preservedReceiptsByMonth = $sortedExisting->pluck('receipt_number', 'billing_month')->all();
        $preservedInitialSync = (bool) ($sortedExisting->first()?->is_initial_sync ?? false);

        return DB::transaction(function () use (
            $resident,
            $sortedExisting,
            $oldMonths,
            $targetMonths,
            $validated,
            $baseAmount,
            $remAmount,
            $baseDiscount,
            $remDiscount,
            $totalExtra,
            $preservedCreatedAt,
            $preservedReceiptsByMonth,
            $preservedInitialSync,
        ): Collection {
            $periodChanged = $oldMonths !== $targetMonths;

            if (! $periodChanged) {
                foreach ($sortedExisting->values() as $idx => $row) {
                    $row->update([
                        'amount' => $baseAmount + ($idx === 0 ? $remAmount : 0),
                        'paid_at' => $validated['paid_at'],
                        'payment_method' => $validated['payment_method'],
                        'reference_code' => $validated['reference_code'] ?? null,
                        'notes' => $validated['notes'] ?? null,
                    ]);
                }

                return $sortedExisting;
            }

            foreach ($sortedExisting as $row) {
                $row->delete();
            }

            $updated = collect();

            foreach ($targetMonths as $idx => $month) {
                $receipt = $preservedReceiptsByMonth[$month] ?? $this->generateReceiptNumber($month);
                $row = IplPayment::query()->create([
                    'resident_id' => $resident?->id ?? $sortedExisting->first()->resident_id,
                    'receipt_number' => $receipt,
                    'billing_month' => $month,
                    'amount' => $baseAmount + ($idx === 0 ? $remAmount : 0),
                    'discount_amount' => $baseDiscount + ($idx === 0 ? $remDiscount : 0),
                    'extra_fund_amount' => $idx === 0 ? $totalExtra : 0,
                    'paid_at' => $validated['paid_at'],
                    'payment_method' => $validated['payment_method'],
                    'reference_code' => $validated['reference_code'] ?? null,
                    'is_initial_sync' => $preservedInitialSync,
                    'notes' => $validated['notes'] ?? null,
                    'created_at' => $preservedCreatedAt,
                    'updated_at' => now(),
                ]);
                $updated->push($row);
            }

            if ($resident !== null) {
                $removedMonths = array_values(array_diff($oldMonths, $targetMonths));
                $this->recalculateLastPaidMonthAfterRemoval($resident, $removedMonths);
            }

            return $updated;
        });
    }

    public function handleDeletedPayment(IplPayment $payment): void
    {
        $resident = $payment->resident;

        if ($resident === null) {
            return;
        }

        $this->recalculateLastPaidMonthAfterRemoval($resident, [$payment->billing_month]);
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

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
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

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    public function generateInternalTransferReference(string $transferredAt): string
    {
        $ymClean = Carbon::parse($transferredAt)->format('Ym');
        $prefix = "TRF-{$ymClean}-";
        $latest = InternalTransfer::query()
            ->where('reference_number', 'like', "{$prefix}%")
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSeq = 1;

        if (is_string($latest)) {
            $nextSeq = ((int) substr($latest, strlen($prefix))) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  list<string>  $months
     * @return array{
     *     months: list<string>,
     *     labels: list<string>,
     *     income: list<int>,
     *     expense: list<int>,
     *     surplus: list<int>,
     *     cumulative_balance: list<int>,
     *     rows: list<array<string, mixed>>
     * }
     */
    public function buildMonthlyCashflowSeries(array $months): array
    {
        if (count($months) === 0) {
            return [
                'months' => [],
                'labels' => [],
                'income' => [],
                'expense' => [],
                'surplus' => [],
                'cumulative_balance' => [],
                'rows' => [],
            ];
        }

        $firstStart = Carbon::createFromFormat('Y-m', $months[0])->startOfMonth();
        $lastEnd = Carbon::createFromFormat('Y-m', end($months))->endOfMonth();

        $openingTotal = $this->getClusterSetting()->totalOpeningBalance();

        $priorIncome = (int) IplPayment::query()
            ->where('paid_at', '<', $firstStart->toDateString())
            ->sum('amount');

        $priorExpense = (int) Expense::query()
            ->where('spent_at', '<', $firstStart->toDateString())
            ->sum('amount');

        $runningBalance = $openingTotal + $priorIncome - $priorExpense;

        $paymentsByMonth = IplPayment::query()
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
        $income = [];
        $expense = [];
        $surplus = [];
        $cumulative = [];
        $rows = [];

        foreach ($months as $ym) {
            $inc = (int) ($paymentsByMonth[$ym] ?? 0);
            $exp = (int) ($expensesByMonth[$ym] ?? 0);
            $net = $inc - $exp;
            $runningBalance += $net;

            $label = $this->formatMonthCompact($ym);
            $labels[] = $label;
            $income[] = $inc;
            $expense[] = $exp;
            $surplus[] = $net;
            $cumulative[] = $runningBalance;

            $rows[] = [
                'month' => $ym,
                'label' => $this->formatMonthLong($ym),
                'short_label' => $label,
                'income' => $inc,
                'expense' => $exp,
                'surplus' => $net,
                'balance' => $runningBalance,
            ];
        }

        return [
            'months' => $months,
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
            'surplus' => $surplus,
            'cumulative_balance' => $cumulative,
            'rows' => $rows,
        ];
    }

    /**
     * Build accrual / period-allocated monthly income (grouped by IPL billing_month)
     * versus monthly expenses (grouped by spent_at), so 1-year advance payments are
     * distributed into each respective month to reveal true monthly Surplus or Minus.
     *
     * @param  list<string>  $months
     * @return array<string, mixed>
     */
    public function buildMonthlyAllocatedBalanceSeries(array $months): array
    {
        if (count($months) === 0) {
            return [
                'period_label' => '',
                'months' => [],
                'labels' => [],
                'income' => [],
                'expense' => [],
                'net' => [],
                'current_month' => '',
                'current_month_label' => '',
                'current_income' => 0,
                'current_expense' => 0,
                'current_net' => 0,
                'total_income' => 0,
                'total_expense' => 0,
                'total_net' => 0,
                'rows' => [],
            ];
        }

        $firstStart = Carbon::createFromFormat('Y-m', $months[0])->startOfMonth();
        $lastYm = end($months);
        $lastEnd = Carbon::createFromFormat('Y-m', $lastYm)->endOfMonth();

        $allocatedIncomeByMonth = IplPayment::query()
            ->whereIn('billing_month', $months)
            ->get(['billing_month', 'amount'])
            ->groupBy('billing_month')
            ->map(fn (Collection $group): int => (int) $group->sum('amount'));

        $expensesByMonth = Expense::query()
            ->whereBetween('spent_at', [$firstStart->toDateString(), $lastEnd->toDateString()])
            ->get(['spent_at', 'amount'])
            ->groupBy(fn (Expense $e): string => $e->spent_at->format('Y-m'))
            ->map(fn (Collection $group): int => (int) $group->sum('amount'));

        $labels = [];
        $income = [];
        $expense = [];
        $net = [];
        $rows = [];

        foreach ($months as $ym) {
            $inc = (int) ($allocatedIncomeByMonth[$ym] ?? 0);
            $exp = (int) ($expensesByMonth[$ym] ?? 0);
            $diff = $inc - $exp;

            $shortLabel = $this->formatMonthCompact($ym);
            $labels[] = $shortLabel;
            $income[] = $inc;
            $expense[] = $exp;
            $net[] = $diff;

            $rows[] = [
                'month' => $ym,
                'label' => $this->formatMonthLong($ym),
                'short_label' => $shortLabel,
                'income' => $inc,
                'expense' => $exp,
                'net' => $diff,
            ];
        }

        $currentRow = end($rows);

        return [
            'period_label' => $this->formatMonthShort($months[0]).' – '.$this->formatMonthShort($lastYm),
            'months' => $months,
            'labels' => $labels,
            'income' => $income,
            'expense' => $expense,
            'net' => $net,
            'current_month' => $lastYm,
            'current_month_label' => $this->formatMonthLong($lastYm),
            'current_income' => (int) ($currentRow['income'] ?? 0),
            'current_expense' => (int) ($currentRow['expense'] ?? 0),
            'current_net' => (int) ($currentRow['net'] ?? 0),
            'total_income' => array_sum($income),
            'total_expense' => array_sum($expense),
            'total_net' => array_sum($net),
            'rows' => $rows,
        ];
    }

    /**
     * @return list<array{id: int, name: string, color: string, total: int, count: int, percentage: float}>
     */
    public function getExpenseByCategoryBreakdown(string $startYm, string $endYm): array
    {
        $start = Carbon::createFromFormat('Y-m', $startYm)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $endYm)->endOfMonth()->toDateString();

        $totals = Expense::query()
            ->selectRaw('expense_category_id, SUM(amount) as total_amount, COUNT(*) as items_count')
            ->whereBetween('spent_at', [$start, $end])
            ->groupBy('expense_category_id')
            ->get()
            ->keyBy('expense_category_id');

        $grandTotal = (int) $totals->sum('total_amount');

        return ExpenseCategory::query()
            ->orderBy('name')
            ->get()
            ->map(function (ExpenseCategory $cat) use ($totals, $grandTotal): array {
                $row = $totals->get($cat->id);
                $total = $row !== null ? (int) $row->total_amount : 0;
                $count = $row !== null ? (int) $row->items_count : 0;

                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'color' => $cat->color,
                    'total' => $total,
                    'count' => $count,
                    'percentage' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
                ];
            })
            ->filter(fn (array $item): bool => $item['total'] > 0)
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(int $year, string $range = '6m'): array
    {
        $currentMonth = $this->currentMonth();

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
        $monthlySeries = $this->buildMonthlyCashflowSeries($months);
        $expenseByCategory = $this->getExpenseByCategoryBreakdown($startYm, $endYm);

        $summaries = $this->getAllResidentsSummaries($currentMonth, true);
        $blockStats = $summaries
            ->groupBy(fn (array $s): string => $s['resident']->block)
            ->map(function (Collection $items, string $block): array {
                $target = (int) $items->sum(fn (array $s): int => $s['resident']->monthly_fee);
                $collected = (int) $items
                    ->filter(fn (array $s): bool => $s['is_current_month_paid'])
                    ->sum(fn (array $s): int => $s['resident']->monthly_fee);
                $arrears = (int) $items->sum('total_arrears');
                $totalUnits = $items->count();
                $paidUnits = $items->filter(fn (array $s): bool => $s['is_current_month_paid'])->count();

                return [
                    'block' => $block,
                    'units' => $totalUnits,
                    'paid_units' => $paidUnits,
                    'compliance_pct' => $totalUnits > 0 ? (int) round(($paidUnits / $totalUnits) * 100) : 0,
                    'target' => $target,
                    'collected' => $collected,
                    'arrears' => $arrears,
                ];
            })
            ->sortBy('block')
            ->values()
            ->all();

        return [
            'year' => $year,
            'range' => $range,
            'period_label' => $this->formatMonthShort($startYm).' – '.$this->formatMonthShort($endYm),
            'total_income' => array_sum($monthlySeries['income']),
            'total_expense' => array_sum($monthlySeries['expense']),
            'total_surplus' => array_sum($monthlySeries['surplus']),
            'ending_balance' => count($monthlySeries['cumulative_balance']) > 0
                ? end($monthlySeries['cumulative_balance'])
                : 0,
            'total_arrears' => (int) $summaries->sum('total_arrears'),
            'monthly_series' => $monthlySeries,
            'expense_by_category' => $expenseByCategory,
            'block_stats' => $blockStats,
        ];
    }

    /**
     * Build the formal monthly cashflow report (Format Laporan Keuangan Bulanan Cluster):
     * A. Saldo Bulan Lalu (Cash & Bank)
     * B. Pemasukan Bulan Ini (IPL Cash & IPL Bank/Transfer/QRIS)
     * C. Pengeluaran Bulan Ini (C.1 Pengeluaran Rutin & C.2 Pengeluaran Non-Rutin)
     * D. Saldo Akhir Bulan Ini (Cash & Bank)
     *
     * @return array<string, mixed>
     */
    public function getOfficialMonthlyReport(string $ym): array
    {
        $setting = $this->getClusterSetting();
        $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $startDate = $monthStart->toDateString();
        $endDate = $monthEnd->toDateString();

        // A. Opening balance as of start of $ym (Opening Setting + all transactions strictly before $ym)
        $priorIncomeAll = (int) IplPayment::query()
            ->where('paid_at', '<', $startDate)
            ->sum('amount');
        $priorIncomeCash = (int) IplPayment::query()
            ->where('paid_at', '<', $startDate)
            ->whereIn('payment_method', self::CASH_METHODS)
            ->sum('amount');
        $priorIncomeBank = $priorIncomeAll - $priorIncomeCash;

        $priorExpenseAll = (int) Expense::query()
            ->where('spent_at', '<', $startDate)
            ->sum('amount');
        $priorExpenseCash = (int) Expense::query()
            ->where('spent_at', '<', $startDate)
            ->whereIn('payment_method', self::CASH_METHODS)
            ->sum('amount');
        $priorExpenseBank = $priorExpenseAll - $priorExpenseCash;

        $priorBankToCash = (int) InternalTransfer::query()
            ->where('transferred_at', '<', $startDate)
            ->where('direction', 'bank_to_cash')
            ->sum('amount');
        $priorCashToBank = (int) InternalTransfer::query()
            ->where('transferred_at', '<', $startDate)
            ->where('direction', 'cash_to_bank')
            ->sum('amount');
        $priorNetCashTransfer = $priorBankToCash - $priorCashToBank;

        $openingCash = (int) $setting->opening_cash_balance + $priorIncomeCash - $priorExpenseCash + $priorNetCashTransfer;
        $openingBank = (int) $setting->opening_bank_balance + $priorIncomeBank - $priorExpenseBank - $priorNetCashTransfer;
        $openingTotal = $openingCash + $openingBank;

        // B. Income within $ym
        $monthPayments = IplPayment::query()
            ->with('resident')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $cashPayments = $monthPayments->filter(fn (IplPayment $p): bool => $this->isCashMethod($p->payment_method));
        $bankPayments = $monthPayments->reject(fn (IplPayment $p): bool => $this->isCashMethod($p->payment_method));

        $incomeCash = (int) $cashPayments->sum('amount');
        $incomeBank = (int) $bankPayments->sum('amount');
        $incomeTotal = $incomeCash + $incomeBank;

        // C. Expenses within $ym (split into Rutin vs Non-Rutin)
        $monthExpenses = Expense::query()
            ->with('category')
            ->whereBetween('spent_at', [$startDate, $endDate])
            ->orderBy('spent_at')
            ->orderBy('id')
            ->get();

        $routineExpenses = $monthExpenses
            ->filter(fn (Expense $e): bool => ($e->category?->group_type ?? 'rutin') !== 'non_rutin')
            ->values();
        $nonRoutineExpenses = $monthExpenses
            ->filter(fn (Expense $e): bool => ($e->category?->group_type ?? 'rutin') === 'non_rutin')
            ->values();

        $routineTotal = (int) $routineExpenses->sum('amount');
        $nonRoutineTotal = (int) $nonRoutineExpenses->sum('amount');
        $expenseTotal = $routineTotal + $nonRoutineTotal;

        $expenseCash = (int) $monthExpenses
            ->filter(fn (Expense $e): bool => $this->isCashMethod($e->payment_method))
            ->sum('amount');
        $expenseBank = $expenseTotal - $expenseCash;

        // C2. Internal transfers within $ym (Bank <-> Kas Tunai; net total kas unchanged!)
        $monthTransfers = InternalTransfer::query()
            ->whereBetween('transferred_at', [$startDate, $endDate])
            ->orderBy('transferred_at')
            ->orderBy('id')
            ->get();

        $transferBankToCash = (int) $monthTransfers->where('direction', 'bank_to_cash')->sum('amount');
        $transferCashToBank = (int) $monthTransfers->where('direction', 'cash_to_bank')->sum('amount');
        $netCashTransfer = $transferBankToCash - $transferCashToBank;

        // D. Closing balance (Total kas invariant: closingCash + closingBank === closingTotal)
        $closingCash = $openingCash + $incomeCash - $expenseCash + $netCashTransfer;
        $closingBank = $openingBank + $incomeBank - $expenseBank - $netCashTransfer;
        $closingTotal = $openingTotal + $incomeTotal - $expenseTotal;

        // Month selector options (12 most recent months + any historical months that have transactions)
        $monthKeys = [];
        $activeMonthKeys = [];
        $cursor = now()->startOfMonth();

        for ($i = 0; $i < 12; $i++) {
            $monthKeys[$cursor->format('Y-m')] = true;
            $cursor->subMonth();
        }

        foreach (IplPayment::query()->select('paid_at')->distinct()->get() as $p) {
            if ($p->paid_at !== null) {
                $k = $p->paid_at->format('Y-m');
                $monthKeys[$k] = true;
                $activeMonthKeys[$k] = true;
            }
        }

        foreach (Expense::query()->select('spent_at')->distinct()->get() as $e) {
            if ($e->spent_at !== null) {
                $k = $e->spent_at->format('Y-m');
                $monthKeys[$k] = true;
                $activeMonthKeys[$k] = true;
            }
        }

        foreach (InternalTransfer::query()->select('transferred_at')->distinct()->get() as $t) {
            if ($t->transferred_at !== null) {
                $k = $t->transferred_at->format('Y-m');
                $monthKeys[$k] = true;
                $activeMonthKeys[$k] = true;
            }
        }

        $monthKeys[$ym] = true;
        krsort($monthKeys);

        $monthOptions = [];

        foreach (array_keys($monthKeys) as $optYm) {
            $label = $this->formatMonthLong($optYm);
            $monthOptions[$optYm] = isset($activeMonthKeys[$optYm]) ? $label.' •' : $label;
        }

        return [
            'setting' => $setting,
            'month' => $ym,
            'month_label' => $this->formatMonthLong($ym),
            'prev_month_label' => $this->formatMonthLong($monthStart->copy()->subMonth()->format('Y-m')),
            'report_date_label' => now()->translatedFormat('d F Y'),
            'month_options' => $monthOptions,
            'opening_cash' => $openingCash,
            'opening_bank' => $openingBank,
            'opening_total' => $openingTotal,
            'income_cash' => $incomeCash,
            'income_cash_count' => $cashPayments->count(),
            'income_bank' => $incomeBank,
            'income_bank_count' => $bankPayments->count(),
            'income_total' => $incomeTotal,
            'income_count' => $monthPayments->count(),
            'routine_expenses' => $routineExpenses,
            'routine_total' => $routineTotal,
            'non_routine_expenses' => $nonRoutineExpenses,
            'non_routine_total' => $nonRoutineTotal,
            'expense_cash' => $expenseCash,
            'expense_bank' => $expenseBank,
            'expense_total' => $expenseTotal,
            'internal_transfers' => $monthTransfers,
            'transfer_bank_to_cash' => $transferBankToCash,
            'transfer_cash_to_bank' => $transferCashToBank,
            'net_cash_transfer' => $netCashTransfer,
            'closing_cash' => $closingCash,
            'closing_bank' => $closingBank,
            'closing_total' => $closingTotal,
        ];
    }

    /**
     * Resolve default month for the Reports page: current month if it has activity,
     * otherwise the latest month that has recorded payments or expenses.
     */
    public function resolveDefaultReportMonth(): string
    {
        $current = $this->currentMonth();
        $start = Carbon::createFromFormat('Y-m', $current)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $current)->endOfMonth()->toDateString();

        $hasCurrentActivity = IplPayment::query()->whereBetween('paid_at', [$start, $end])->exists()
            || Expense::query()->whereBetween('spent_at', [$start, $end])->exists();

        if ($hasCurrentActivity) {
            return $current;
        }

        $latestPaid = IplPayment::query()->max('paid_at');
        $latestSpent = Expense::query()->max('spent_at');
        $latestDate = max((string) $latestPaid, (string) $latestSpent);

        if ($latestDate !== '') {
            return Carbon::parse($latestDate)->format('Y-m');
        }

        return $current;
    }

    /**
     * Build complete monthly report page payload for /laporan:
     * Top: Formal Monthly Statement (1. Saldo Bulan Lalu, 2. Pemasukan, 3. Pengeluaran, 4. Saldo Akhir)
     * Bottom 4 Charts:
     *   1. Pemasukan & Pengeluaran (selected month)
     *   2. Tren Pembayaran Harian (day 1..31 with Awal / Tengah / Akhir Bulan insights)
     *   3. Rincian Pengeluaran per Kategori (selected month)
     *   4. Tren Pembayaran per Bulan (6 bulan terakhir ending at selected month)
     *
     * @return array<string, mixed>
     */
    public function getMonthlyReportPageData(string $ym): array
    {
        $official = $this->getOfficialMonthlyReport($ym);
        $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        // Chart 1: Pemasukan & Pengeluaran bulan terpilih
        $incomeVsExpense = [
            'month_label' => $official['month_label'],
            'income' => $official['income_total'],
            'expense' => $official['expense_total'],
            'surplus' => $official['income_total'] - $official['expense_total'],
            'income_cash' => $official['income_cash'],
            'income_bank' => $official['income_bank'],
            'routine_expense' => $official['routine_total'],
            'non_routine_expense' => $official['non_routine_total'],
        ];

        // Chart 2: Tren Pembayaran Harian (Tanggal 1 .. 30/31)
        $monthPayments = IplPayment::query()
            ->whereBetween('paid_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['paid_at', 'amount']);

        $dailyAmounts = array_fill(1, $daysInMonth, 0);
        $dailyCounts = array_fill(1, $daysInMonth, 0);

        $earlyAmount = 0;
        $earlyCount = 0;
        $midAmount = 0;
        $midCount = 0;
        $lateAmount = 0;
        $lateCount = 0;
        $weightedDaySum = 0;
        $totalAmountForAvg = 0;

        foreach ($monthPayments as $payment) {
            $day = (int) $payment->paid_at->day;

            if ($day < 1 || $day > $daysInMonth) {
                continue;
            }

            $amt = (int) $payment->amount;
            $dailyAmounts[$day] += $amt;
            $dailyCounts[$day]++;
            $weightedDaySum += ($day * $amt);
            $totalAmountForAvg += $amt;

            if ($day <= 10) {
                $earlyAmount += $amt;
                $earlyCount++;
            } elseif ($day <= 20) {
                $midAmount += $amt;
                $midCount++;
            } else {
                $lateAmount += $amt;
                $lateCount++;
            }
        }

        $totalDayAmount = $earlyAmount + $midAmount + $lateAmount;
        $totalDayCount = $earlyCount + $midCount + $lateCount;
        $avgPayDay = $totalAmountForAvg > 0 ? (int) round($weightedDaySum / $totalAmountForAvg) : null;

        $dailyTrend = [
            'labels' => array_map(fn (int $d): string => (string) $d, range(1, $daysInMonth)),
            'amounts' => array_values($dailyAmounts),
            'counts' => array_values($dailyCounts),
            'early_amount' => $earlyAmount,
            'early_count' => $earlyCount,
            'early_pct' => $totalDayAmount > 0 ? (int) round(($earlyAmount / $totalDayAmount) * 100) : 0,
            'mid_amount' => $midAmount,
            'mid_count' => $midCount,
            'mid_pct' => $totalDayAmount > 0 ? (int) round(($midAmount / $totalDayAmount) * 100) : 0,
            'late_amount' => $lateAmount,
            'late_count' => $lateCount,
            'late_pct' => $totalDayAmount > 0 ? (int) round(($lateAmount / $totalDayAmount) * 100) : 0,
            'total_count' => $totalDayCount,
            'average_day' => $avgPayDay,
        ];

        // Chart 3: Rincian Pengeluaran per Kategori (bulan terpilih)
        $expenseByCategory = $this->getExpenseByCategoryBreakdown($ym, $ym);

        // Chart 4: Tren Pembayaran per Bulan (6 bulan terakhir berakhir di $ym)
        $sixStartYm = $monthStart->copy()->subMonths(5)->format('Y-m');
        $sixMonths = $this->monthSequence($sixStartYm, $ym);
        $sixSeries = $this->buildMonthlyCashflowSeries($sixMonths);

        $first6Start = Carbon::createFromFormat('Y-m', $sixStartYm)->startOfMonth()->toDateString();
        $last6End = $monthEnd->toDateString();

        $txCountsMap = IplPayment::query()
            ->whereBetween('paid_at', [$first6Start, $last6End])
            ->get(['paid_at'])
            ->groupBy(fn (IplPayment $p): string => $p->paid_at->format('Y-m'))
            ->map(fn (Collection $g): int => $g->count());

        $sixTxCounts = array_map(fn (string $m): int => (int) ($txCountsMap[$m] ?? 0), $sixMonths);

        $monthlyPaymentTrend = [
            'period_label' => $this->formatMonthShort($sixStartYm).' – '.$this->formatMonthShort($ym),
            'months' => $sixMonths,
            'labels' => $sixSeries['labels'],
            'income' => $sixSeries['income'],
            'expense' => $sixSeries['expense'],
            'surplus' => $sixSeries['surplus'],
            'tx_counts' => $sixTxCounts,
            'rows' => $sixSeries['rows'],
        ];

        // Chart 5: Dana Masuk per Periode Bulan (Hak IPL billing_month) vs Pengeluaran Bulanan (Surplus / Minus murni per bulan)
        $monthlyAllocatedBalance = $this->buildMonthlyAllocatedBalanceSeries($sixMonths);

        // Operational Dashboard Widgets (Compliance for selected month & Active Arrears)
        $summariesForMonth = $this->getAllResidentsSummaries($ym, true);
        $activeResidentsCount = $summariesForMonth->count();
        $paidMonthCount = $summariesForMonth->where('is_current_month_paid', true)->count();
        $complianceRate = $activeResidentsCount > 0
            ? (int) round(($paidMonthCount / $activeResidentsCount) * 100)
            : 0;
        $monthlyTarget = (int) $summariesForMonth->sum(fn (array $s): int => $s['resident']->monthly_fee);

        $currentArrearsSummaries = ($ym === $this->currentMonth() ? $summariesForMonth : $this->getAllResidentsSummaries($this->currentMonth(), true))
            ->filter(fn (array $s): bool => $s['unpaid_count'] > 0)
            ->sortByDesc('total_arrears')
            ->values();

        $treasurySurplus = $this->getTreasurySurplusAnalytics($ym, $official, $monthlyTarget, $activeResidentsCount);

        return [
            'month' => $ym,
            'year' => (int) substr($ym, 0, 4),
            'official' => $official,
            'income_vs_expense' => $incomeVsExpense,
            'daily_trend' => $dailyTrend,
            'expense_by_category' => $expenseByCategory,
            'monthly_payment_trend' => $monthlyPaymentTrend,
            'monthly_allocated_balance' => $monthlyAllocatedBalance,
            'treasury_surplus' => $treasurySurplus,
            'operational' => [
                'active_residents_count' => $activeResidentsCount,
                'paid_month_count' => $paidMonthCount,
                'compliance_rate' => $complianceRate,
                'monthly_target' => $monthlyTarget,
                'arrears_units_count' => $currentArrearsSummaries->count(),
                'total_arrears_amount' => (int) $currentArrearsSummaries->sum('total_arrears'),
                'top_arrears' => $currentArrearsSummaries->take(5),
            ],
        ];
    }

    /**
     * Build prepaid IPL allocation, true surplus (Kelebihan Dana Siap Perbaikan), cash runway,
     * and 12-month forward locked-in projection for executive & resident presentation.
     *
     * @param  array<string, mixed>  $official
     * @return array<string, mixed>
     */
    public function getTreasurySurplusAnalytics(
        string $ym,
        array $official,
        int $monthlyTarget,
        int $activeResidentsCount,
    ): array {
        $monthStart = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $monthStartStr = $monthStart->toDateString();
        $monthEndStr = $monthEnd->toDateString();

        /** @var ClusterSetting $setting */
        $setting = $official['setting'];
        $closingTotal = (int) $official['closing_total'];

        // 1. Breakdown of payments received DURING the selected report month
        $monthPayments = IplPayment::query()
            ->whereBetween('paid_at', [$monthStartStr, $monthEndStr])
            ->get(['resident_id', 'billing_month', 'amount', 'discount_amount', 'extra_fund_amount']);

        $monthRegularIpl = 0;
        $monthPrepaidIpl = 0;
        $monthExtraFund = 0;
        $monthDiscountGiven = 0;

        foreach ($monthPayments as $payment) {
            $extra = (int) $payment->extra_fund_amount;
            $iplPart = max(0, (int) $payment->amount - $extra);
            $monthExtraFund += $extra;
            $monthDiscountGiven += (int) $payment->discount_amount;

            if ($payment->billing_month > $ym) {
                $monthPrepaidIpl += $iplPart;
            } else {
                $monthRegularIpl += $iplPart;
            }
        }

        // 2. Active Prepaid Liability (Dana Titipan Masa Depan) as of end of selected month:
        //    All IPL portions already collected (paid_at <= monthEnd) for future billing months (billing_month > $ym).
        $prepaidRows = IplPayment::query()
            ->where('paid_at', '<=', $monthEndStr)
            ->where('billing_month', '>', $ym)
            ->get(['resident_id', 'billing_month', 'amount', 'extra_fund_amount']);

        $prepaidLiability = 0;
        $prepaidResidentIds = [];

        /** @var array<string, int> $lockedAmountByMonth */
        $lockedAmountByMonth = [];
        /** @var array<string, array<int, bool>> $lockedUnitsByMonth */
        $lockedUnitsByMonth = [];

        foreach ($prepaidRows as $row) {
            $iplPart = max(0, (int) $row->amount - (int) $row->extra_fund_amount);
            $prepaidLiability += $iplPart;
            $prepaidResidentIds[$row->resident_id] = true;

            $bm = (string) $row->billing_month;
            $lockedAmountByMonth[$bm] = ($lockedAmountByMonth[$bm] ?? 0) + $iplPart;
            $lockedUnitsByMonth[$bm][$row->resident_id] = true;
        }

        $cumulativeExtraFund = (int) IplPayment::query()
            ->where('paid_at', '<=', $monthEndStr)
            ->sum('extra_fund_amount');

        // 3. Routine monthly expense baseline (average of months with routine expenses up to $ym)
        $routineExpensesUpToMonth = Expense::query()
            ->with('category')
            ->where('spent_at', '<=', $monthEndStr)
            ->get(['expense_category_id', 'spent_at', 'amount']);

        $routineByMonth = [];
        $allByMonth = [];

        foreach ($routineExpensesUpToMonth as $expense) {
            $expYm = $expense->spent_at->format('Y-m');
            $allByMonth[$expYm] = ($allByMonth[$expYm] ?? 0) + (int) $expense->amount;

            if ($expense->category?->group_type === 'rutin') {
                $routineByMonth[$expYm] = ($routineByMonth[$expYm] ?? 0) + (int) $expense->amount;
            }
        }

        if (count($routineByMonth) > 0) {
            $avgMonthlyRoutineExpense = (int) round(array_sum($routineByMonth) / count($routineByMonth));
        } elseif (count($allByMonth) > 0) {
            $avgMonthlyRoutineExpense = (int) round(array_sum($allByMonth) / count($allByMonth));
        } else {
            $avgMonthlyRoutineExpense = 0;
        }

        $manualBuffer = (int) $setting->operational_buffer_amount;
        $bufferMode = $manualBuffer > 0 ? 'manual' : 'auto';
        $operationalBuffer = $manualBuffer > 0 ? $manualBuffer : $avgMonthlyRoutineExpense;

        // 4. True Surplus (Kelebihan Dana Siap Perbaikan) = Saldo Akhir - Dana Titipan - Cadangan Wajib
        $surplusRaw = $closingTotal - $prepaidLiability - $operationalBuffer;
        $surplusAvailable = max(0, $surplusRaw);
        $runwayMonths = $avgMonthlyRoutineExpense > 0
            ? round(max(0, $closingTotal) / $avgMonthlyRoutineExpense, 1)
            : null;

        // Visual segments for Chart: Alokasi Saldo & Kelebihan Dana (distinct palette: Lime, Indigo, Bronze Gold)
        $allocationDenominator = max(1, $surplusAvailable + $prepaidLiability + $operationalBuffer);
        $segments = [
            [
                'key' => 'surplus',
                'label' => 'Kelebihan Dana (Siap Perbaikan)',
                'amount' => $surplusAvailable,
                'percentage' => round(($surplusAvailable / $allocationDenominator) * 100, 1),
                'color' => '#65A30D',
            ],
            [
                'key' => 'prepaid',
                'label' => 'Dana Titipan Bayar di Muka',
                'amount' => $prepaidLiability,
                'percentage' => round(($prepaidLiability / $allocationDenominator) * 100, 1),
                'color' => '#4F46E5',
            ],
            [
                'key' => 'buffer',
                'label' => 'Cadangan Wajib Operasional',
                'amount' => $operationalBuffer,
                'percentage' => round(($operationalBuffer / $allocationDenominator) * 100, 1),
                'color' => '#A16207',
            ],
        ];

        // 5. 12-Month Forward Projection (Next 12 months after $ym)
        $forwardStartYm = $monthStart->copy()->addMonth()->format('Y-m');
        $forwardEndYm = $monthStart->copy()->addMonths(12)->format('Y-m');
        $forwardMonths = $this->monthSequence($forwardStartYm, $forwardEndYm);

        $forwardLabels = [];
        $forwardLockedAmounts = [];
        $forwardRemainingAmounts = [];
        $forwardLockedUnits = [];
        $forwardRoutineBaseline = [];

        foreach ($forwardMonths as $fm) {
            $lockedAmt = $lockedAmountByMonth[$fm] ?? 0;
            $lockedUnits = isset($lockedUnitsByMonth[$fm]) ? count($lockedUnitsByMonth[$fm]) : 0;
            $remainingAmt = max(0, $monthlyTarget - $lockedAmt);

            $forwardLabels[] = $this->formatMonthCompact($fm);
            $forwardLockedAmounts[] = $lockedAmt;
            $forwardRemainingAmounts[] = $remainingAmt;
            $forwardLockedUnits[] = $lockedUnits;
            $forwardRoutineBaseline[] = $avgMonthlyRoutineExpense;
        }

        $totalLocked12m = array_sum($forwardLockedAmounts);
        $totalTarget12m = $monthlyTarget * count($forwardMonths);
        $lockedCoveragePct = $totalTarget12m > 0
            ? (int) round(($totalLocked12m / $totalTarget12m) * 100)
            : 0;

        return [
            'month_breakdown' => [
                'regular_ipl' => $monthRegularIpl,
                'prepaid_ipl' => $monthPrepaidIpl,
                'extra_fund' => $monthExtraFund,
                'discount_given' => $monthDiscountGiven,
            ],
            'fund_allocation' => [
                'closing_total' => $closingTotal,
                'prepaid_liability' => $prepaidLiability,
                'prepaid_units_count' => count($prepaidResidentIds),
                'cumulative_extra_fund' => $cumulativeExtraFund,
                'avg_monthly_routine' => $avgMonthlyRoutineExpense,
                'operational_buffer' => $operationalBuffer,
                'buffer_mode' => $bufferMode,
                'surplus_available' => $surplusAvailable,
                'surplus_raw' => $surplusRaw,
                'has_surplus' => $surplusAvailable > 0,
                'runway_months' => $runwayMonths,
                'segments' => $segments,
            ],
            'forward_projection' => [
                'period_label' => $this->formatMonthShort($forwardStartYm).' – '.$this->formatMonthShort($forwardEndYm),
                'labels' => $forwardLabels,
                'locked_amounts' => $forwardLockedAmounts,
                'remaining_amounts' => $forwardRemainingAmounts,
                'locked_units' => $forwardLockedUnits,
                'routine_baseline' => $forwardRoutineBaseline,
                'total_locked_12m' => $totalLocked12m,
                'total_target_12m' => $totalTarget12m,
                'locked_coverage_pct' => $lockedCoveragePct,
                'active_units' => $activeResidentsCount,
                'avg_monthly_routine' => $avgMonthlyRoutineExpense,
            ],
        ];
    }

    /**
     * Build 12-month annual payment status matrix for all active residents (Unit x Jan..Des).
     *
     * @return array<string, mixed>
     */
    public function getAnnualPaymentMatrix(int $year, string $block = ''): array
    {
        $currentMonth = $this->currentMonth();
        $months = [];

        for ($m = 1; $m <= 12; $m++) {
            $ym = sprintf('%04d-%02d', $year, $m);
            $months[] = [
                'ym' => $ym,
                'short' => self::MONTH_SHORT_ID[$m],
                'long' => self::MONTH_LONG_ID[$m],
            ];
        }

        $query = Resident::query()
            ->where('is_active', true)
            ->with(['payments' => fn ($q) => $q->where('billing_month', 'like', sprintf('%04d-%%', $year))])
            ->orderBy('block')
            ->orderBy('unit_code');

        if ($block !== '') {
            $query->where('block', $block);
        }

        $residents = $query->get();
        $monthlyPaidCounts = array_fill_keys(array_column($months, 'ym'), 0);
        $rows = [];
        $totalPaidCells = 0;
        $totalUnpaidCells = 0;

        foreach ($residents as $resident) {
            $paymentMap = $resident->payments->keyBy('billing_month');
            $cells = [];
            $rowPaidCount = 0;
            $rowUnpaidCount = 0;

            foreach ($months as $monthMeta) {
                $ym = $monthMeta['ym'];
                /** @var IplPayment|null $payment */
                $payment = $paymentMap->get($ym);

                if ($payment !== null) {
                    $status = 'lunas';
                    $rowPaidCount++;
                    $totalPaidCells++;
                    $monthlyPaidCounts[$ym]++;
                } elseif ($resident->last_paid_month !== null && $ym <= $resident->last_paid_month && $ym >= $resident->start_billing_month) {
                    $status = 'lunas_awal';
                    $rowPaidCount++;
                    $totalPaidCells++;
                    $monthlyPaidCounts[$ym]++;
                } elseif ($ym < $resident->start_billing_month) {
                    $status = 'belum_mulai';
                } elseif ($ym <= $currentMonth) {
                    $status = 'belum_bayar';
                    $rowUnpaidCount++;
                    $totalUnpaidCells++;
                } else {
                    $status = 'akan_datang';
                }

                $cells[$ym] = [
                    'ym' => $ym,
                    'status' => $status,
                    'payment_id' => $payment?->id,
                    'receipt_number' => $payment?->receipt_number,
                    'amount' => $payment?->amount ?? $resident->monthly_fee,
                ];
            }

            $rows[] = [
                'resident' => $resident,
                'cells' => $cells,
                'paid_count' => $rowPaidCount,
                'unpaid_count' => $rowUnpaidCount,
            ];
        }

        return [
            'year' => $year,
            'block' => $block,
            'months' => $months,
            'rows' => $rows,
            'monthly_paid_counts' => $monthlyPaidCounts,
            'total_units' => $residents->count(),
            'total_paid_cells' => $totalPaidCells,
            'total_unpaid_cells' => $totalUnpaidCells,
        ];
    }
}
