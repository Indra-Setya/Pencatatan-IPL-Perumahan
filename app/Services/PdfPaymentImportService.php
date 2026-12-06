<?php

namespace App\Services;

use App\Models\IplPayment;
use App\Models\Resident;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Smalot\PdfParser\Parser;

class PdfPaymentImportService
{
    /**
     * Month name/abbreviation lookup (both Indonesian & English, lowercase).
     *
     * @var array<string, int>
     */
    private const MONTH_MAP = [
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'february' => 2, 'peb' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'agus' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8, 'agt' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oct' => 10, 'oktober' => 10, 'october' => 10,
        'nov' => 11, 'nop' => 11, 'november' => 11, 'nopember' => 11,
        'des' => 12, 'dec' => 12, 'desember' => 12, 'december' => 12,
    ];

    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    /**
     * Parse raw PDF binary content (in-memory, Vercel-safe) into structured IPL payment rows.
     *
     * @return array<string, mixed>
     */
    public function parseContent(string $pdfBinary, string $filename = 'laporan.pdf'): array
    {
        $parser = new Parser;
        $pdf = $parser->parseContent($pdfBinary);
        $pages = $pdf->getPages();

        $clusterTitle = null;
        $documentMonth = now()->format('Y-m');
        $documentYear = (int) now()->year;

        // Column X coordinates (dynamically calibrated from page 1 headers)
        $itemStartX = 100.0;
        $unitX = 435.0;
        $cashX = 485.0;
        $transferX = 543.0;
        $hasHeaderCoords = false;

        // Step 1: Extract document title, period, and table column X headers from page 1
        if (isset($pages[0])) {
            $page1Text = $pages[0]->getText();

            if (preg_match('/PERIODE\s+([A-Za-z]+)\s+(\d{4})/i', $page1Text, $m) === 1) {
                $monthNum = self::MONTH_MAP[mb_strtolower($m[1])] ?? null;

                if ($monthNum !== null) {
                    $documentYear = (int) $m[2];
                    $documentMonth = sprintf('%04d-%02d', $documentYear, $monthNum);
                }
            }

            foreach (preg_split('/\r\n|\r|\n/', $page1Text) ?: [] as $line) {
                $clean = trim($line);

                if (preg_match('/CLUSTER|PERUMAHAN|RESIDENCE|HARMONY/i', $clean) === 1 && ! str_contains(mb_strtoupper($clean), 'PEMASUKAN')) {
                    $clusterTitle = $clean;
                    break;
                }
            }

            foreach ($pages[0]->getDataTm() as $entry) {
                $txt = mb_strtoupper(trim((string) ($entry[1] ?? '')));
                $x = (float) ($entry[0][4] ?? 0.0);

                if ($txt === 'UNIT') {
                    $unitX = $x;
                } elseif ($txt === 'CASH' || $txt === 'TUNAI') {
                    $cashX = $x;
                    $hasHeaderCoords = true;
                } elseif ($txt === 'TRANSFER' || $txt === 'BANK') {
                    $transferX = $x;
                    $hasHeaderCoords = true;
                }
            }
        }

        $cashTransferMidpoint = ($cashX + $transferX) / 2.0;
        $unitCashMidpoint = ($unitX + $cashX) / 2.0;
        $itemUnitBoundary = $unitX - 18.0;

        $rows = [];
        $pdfReportedUnits = null;
        $pdfReportedCash = null;
        $pdfReportedTransfer = null;
        $pdfReportedGrandTotal = null;

        // Track existing residents & payments for conflict/duplicate detection
        $existingResidents = Resident::query()
            ->with('payments:id,resident_id,billing_month')
            ->get()
            ->keyBy(fn (Resident $r): string => mb_strtoupper($r->unit_code));

        // Track months already allocated within this PDF per unit_code (prevents collision on 2x Cicilan rows)
        /** @var array<string, array<string, bool>> $allocatedMonthsByUnit */
        $allocatedMonthsByUnit = [];
        $nonIplCounter = 0;

        foreach ($pages as $pageIndex => $page) {
            $groupedRows = $this->groupPageEntriesByY($page->getDataTm());

            foreach ($groupedRows as $lineFragments) {
                usort($lineFragments, fn (array $a, array $b): int => $a['x'] <=> $b['x']);

                $joinedText = trim(implode(' ', array_map(fn (array $f): string => $f['text'], $lineFragments)));
                $compactUpper = preg_replace('/\s+/', '', mb_strtoupper($joinedText)) ?? '';

                // Detect TOTAL / GRAND TOTAL summary rows for reconciliation
                if (str_starts_with($compactUpper, 'GRANDTOTAL')) {
                    foreach ($lineFragments as $frag) {
                        $num = $this->parseFormattedAmount($frag['text']);

                        if ($num !== null && $num > 0) {
                            $pdfReportedGrandTotal = $num;
                        }
                    }

                    continue;
                }

                if (str_starts_with($compactUpper, 'TOTAL') && ! str_contains($compactUpper, 'GRAND')) {
                    foreach ($lineFragments as $frag) {
                        $num = $this->parseFormattedAmount($frag['text']);

                        if ($num === null) {
                            continue;
                        }

                        if ($frag['x'] < $unitCashMidpoint) {
                            $pdfReportedUnits = $num;
                        } elseif ($frag['x'] < $cashTransferMidpoint) {
                            $pdfReportedCash = $num;
                        } else {
                            $pdfReportedTransfer = $num;
                        }
                    }

                    continue;
                }

                // Check if leftmost fragment is a date (e.g. 1-Nov-25)
                $firstFrag = $lineFragments[0] ?? null;

                if ($firstFrag === null) {
                    continue;
                }

                $paidAt = $this->parseDateToken($firstFrag['text'], $documentYear);

                if ($paidAt === null) {
                    continue;
                }

                // Extract Item Description, Unit count, and Cash/Transfer amount using X coordinates
                $itemParts = [];
                $unitMonths = null;
                $cashAmount = 0;
                $transferAmount = 0;

                foreach (array_slice($lineFragments, 1) as $frag) {
                    $x = $frag['x'];
                    $txt = $frag['text'];

                    if ($x < $itemUnitBoundary && $x >= ($firstFrag['x'] + 20.0)) {
                        $itemParts[] = $txt;

                        continue;
                    }

                    $num = $this->parseFormattedAmount($txt);

                    if ($num !== null) {
                        if ($x < $unitCashMidpoint && $num <= 60 && ! str_contains($txt, ',') && ! str_contains($txt, '.')) {
                            $unitMonths = $num;
                        } elseif ($hasHeaderCoords && $x < $cashTransferMidpoint) {
                            $cashAmount = $num;
                        } else {
                            $transferAmount = $num;
                        }
                    } elseif ($x < $unitX) {
                        $itemParts[] = $txt;
                    }
                }

                $rawItem = trim(preg_replace('/\s+/', ' ', implode(' ', $itemParts)) ?? '');
                $totalAmount = $cashAmount > 0 ? $cashAmount : $transferAmount;
                $paymentMethod = $cashAmount > 0 ? 'Tunai' : 'Transfer Bank';

                if ($rawItem === '' || $totalAmount <= 0) {
                    continue;
                }

                $parsed = $this->parseItemDescription(
                    rawItem: $rawItem,
                    unitMonths: $unitMonths,
                    totalAmount: $totalAmount,
                    defaultYm: $documentMonth,
                    defaultYear: $documentYear,
                    allocatedMonthsByUnit: $allocatedMonthsByUnit,
                    nonIplCounter: $nonIplCounter,
                );

                // Check if resident already exists & whether any target month is already in DB
                $existingRes = $existingResidents->get(mb_strtoupper($parsed['unit_code']));
                $existingMonthsLookup = [];

                if ($existingRes !== null) {
                    foreach ($existingRes->payments as $p) {
                        $existingMonthsLookup[$p->billing_month] = true;
                    }
                }

                $targetMonths = $this->expandMonths($parsed['start_month'], $parsed['months_count']);
                $duplicateMonths = array_values(array_filter(
                    $targetMonths,
                    fn (string $ym): bool => isset($existingMonthsLookup[$ym]),
                ));

                // Register allocated months in this PDF batch so subsequent rows for same unit don't collide
                foreach ($targetMonths as $ym) {
                    $allocatedMonthsByUnit[$parsed['unit_code']][$ym] = true;
                }

                $rows[] = [
                    'index' => count($rows),
                    'page' => $pageIndex + 1,
                    'paid_at' => $paidAt,
                    'raw_item' => $rawItem,
                    'row_type' => $parsed['row_type'],
                    'unit_code' => $parsed['unit_code'],
                    'block' => $parsed['block'],
                    'resident_name' => $parsed['resident_name'],
                    'start_month' => $parsed['start_month'],
                    'months_count' => $parsed['months_count'],
                    'period_label' => $this->formatPeriodRange($parsed['start_month'], $parsed['months_count']),
                    'total_amount' => $totalAmount,
                    'amount_per_month' => intdiv($totalAmount, max(1, $parsed['months_count'])),
                    'payment_method' => $paymentMethod,
                    'notes' => $parsed['notes'],
                    'resident_exists' => $existingRes !== null,
                    'duplicate_months' => $duplicateMonths,
                    'all_duplicate' => count($duplicateMonths) === count($targetMonths) && count($targetMonths) > 0,
                    'selected' => count($duplicateMonths) < count($targetMonths),
                ];
            }
        }

        $parsedCashTotal = array_sum(array_map(
            fn (array $r): int => $r['payment_method'] === 'Tunai' ? $r['total_amount'] : 0,
            $rows,
        ));
        $parsedTransferTotal = array_sum(array_map(
            fn (array $r): int => $r['payment_method'] !== 'Tunai' ? $r['total_amount'] : 0,
            $rows,
        ));
        $parsedGrandTotal = $parsedCashTotal + $parsedTransferTotal;
        $parsedTotalUnits = array_sum(array_map(
            fn (array $r): int => $r['row_type'] === 'non_ipl' ? 0 : $r['months_count'],
            $rows,
        ));

        return [
            'filename' => $filename,
            'pages_count' => count($pages),
            'cluster_title' => $clusterTitle,
            'document_month' => $documentMonth,
            'document_month_label' => $this->billingService->formatMonthLong($documentMonth),
            'rows' => $rows,
            'summary' => [
                'rows_count' => count($rows),
                'ipl_rows_count' => count(array_filter($rows, fn (array $r): bool => $r['row_type'] !== 'non_ipl')),
                'non_ipl_rows_count' => count(array_filter($rows, fn (array $r): bool => $r['row_type'] === 'non_ipl')),
                'new_residents_count' => count(array_unique(array_map(
                    fn (array $r): string => $r['unit_code'],
                    array_filter($rows, fn (array $r): bool => ! $r['resident_exists'] && $r['row_type'] !== 'non_ipl'),
                ))),
                'parsed_units' => $parsedTotalUnits,
                'parsed_cash' => $parsedCashTotal,
                'parsed_transfer' => $parsedTransferTotal,
                'parsed_grand_total' => $parsedGrandTotal,
                'pdf_reported_units' => $pdfReportedUnits,
                'pdf_reported_cash' => $pdfReportedCash,
                'pdf_reported_transfer' => $pdfReportedTransfer,
                'pdf_reported_grand_total' => $pdfReportedGrandTotal,
                'is_reconciled' => $pdfReportedGrandTotal === null || $pdfReportedGrandTotal === $parsedGrandTotal,
            ],
        ];
    }

    /**
     * Persist confirmed preview rows into `residents` and `ipl_payments` inside a transaction.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{imported_rows: int, imported_months: int, imported_amount: int, created_residents: int, skipped_duplicates: int}
     */
    public function commitRows(array $rows): array
    {
        $importedRows = 0;
        $importedMonths = 0;
        $importedAmount = 0;
        $createdResidents = 0;
        $skippedDuplicates = 0;

        DB::transaction(function () use (
            $rows,
            &$importedRows,
            &$importedMonths,
            &$importedAmount,
            &$createdResidents,
            &$skippedDuplicates,
        ): void {
            /** @var array<int, Resident> $touchedResidents */
            $touchedResidents = [];

            foreach ($rows as $row) {
                $unitCode = strtoupper(trim((string) ($row['unit_code'] ?? '')));
                $block = trim((string) ($row['block'] ?? ''));
                $residentName = trim((string) ($row['resident_name'] ?? ''));
                $startMonth = trim((string) ($row['start_month'] ?? ''));
                $monthsCount = max(1, min(60, (int) ($row['months_count'] ?? 1)));
                $totalAmount = max(0, (int) preg_replace('/[^\d]/', '', (string) ($row['total_amount'] ?? '0')));
                $paidAt = trim((string) ($row['paid_at'] ?? now()->toDateString()));
                $paymentMethod = trim((string) ($row['payment_method'] ?? 'Transfer Bank'));
                $rowType = (string) ($row['row_type'] ?? 'ipl');
                $notes = trim((string) ($row['notes'] ?? ''));

                if ($unitCode === '' || $residentName === '' || $totalAmount <= 0) {
                    continue;
                }

                if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $startMonth) !== 1) {
                    $startMonth = now()->format('Y-m');
                }

                if (! in_array($paymentMethod, ['Transfer Bank', 'Virtual Account', 'QRIS', 'Tunai', 'E-Wallet'], true)) {
                    $paymentMethod = 'Transfer Bank';
                }

                if ($block === '') {
                    $block = $rowType === 'non_ipl' ? 'Kas Lainnya' : 'Blok Umum';
                }

                $isNonIpl = $rowType === 'non_ipl';
                $basePerMonth = intdiv($totalAmount, $monthsCount);
                $remainder = $totalAmount - ($basePerMonth * $monthsCount);

                $resident = Resident::query()->where('unit_code', $unitCode)->first();

                if ($resident === null) {
                    $resident = Resident::query()->create([
                        'unit_code' => $unitCode,
                        'block' => $block,
                        'name' => mb_substr($residentName, 0, 120),
                        'phone' => null,
                        'monthly_fee' => max(1000, $basePerMonth),
                        'start_billing_month' => $startMonth,
                        'last_paid_month' => null,
                        'is_active' => ! $isNonIpl,
                        'notes' => $isNonIpl ? 'Pemasukan Non-IPL (otomatis dari impor PDF)' : 'Dibuat otomatis dari impor PDF',
                    ]);
                    $createdResidents++;
                } elseif ($resident->start_billing_month > $startMonth && ! $isNonIpl) {
                    $resident->update(['start_billing_month' => $startMonth]);
                }

                $targetMonths = $this->expandMonths($startMonth, $monthsCount);
                $existingMonths = $resident->payments()
                    ->whereIn('billing_month', $targetMonths)
                    ->pluck('billing_month')
                    ->all();
                $existingLookup = array_fill_keys($existingMonths, true);

                $rowCreatedAny = false;

                foreach ($targetMonths as $idx => $ym) {
                    if (isset($existingLookup[$ym])) {
                        $skippedDuplicates++;

                        continue;
                    }

                    $monthAmount = $basePerMonth + ($idx === 0 ? $remainder : 0);

                    IplPayment::query()->create([
                        'resident_id' => $resident->id,
                        'receipt_number' => $this->billingService->generateReceiptNumber($ym),
                        'billing_month' => $ym,
                        'amount' => $monthAmount,
                        'paid_at' => $paidAt,
                        'payment_method' => $paymentMethod,
                        'reference_code' => 'PDF-IMP',
                        'is_initial_sync' => false,
                        'notes' => $notes !== '' ? mb_substr($notes, 0, 255) : null,
                    ]);

                    $importedMonths++;
                    $importedAmount += $monthAmount;
                    $rowCreatedAny = true;
                }

                if ($rowCreatedAny) {
                    $importedRows++;
                }

                if (! $isNonIpl) {
                    $touchedResidents[$resident->id] = $resident;
                }
            }

            foreach ($touchedResidents as $resident) {
                $this->billingService->advanceLastPaidMonthContiguously($resident);
            }
        });

        return [
            'imported_rows' => $importedRows,
            'imported_months' => $importedMonths,
            'imported_amount' => $importedAmount,
            'created_residents' => $createdResidents,
            'skipped_duplicates' => $skippedDuplicates,
        ];
    }

    /**
     * Group PDF text matrix fragments into horizontal lines using a ±3.0pt Y tolerance.
     *
     * @param  array<int, array<int, mixed>>  $entries
     * @return list<list<array{x: float, y: float, text: string}>>
     */
    private function groupPageEntriesByY(array $entries): array
    {
        $rows = [];

        foreach ($entries as $entry) {
            $text = trim((string) ($entry[1] ?? ''));

            if ($text === '') {
                continue;
            }

            $x = (float) ($entry[0][4] ?? 0.0);
            $y = (float) ($entry[0][5] ?? 0.0);

            $matchedKey = null;

            foreach ($rows as $rowKey => $row) {
                if (abs($row['y'] - $y) <= 3.0) {
                    $matchedKey = $rowKey;
                    break;
                }
            }

            if ($matchedKey === null) {
                $rows[] = [
                    'y' => $y,
                    'fragments' => [
                        ['x' => $x, 'y' => $y, 'text' => $text],
                    ],
                ];
            } else {
                $rows[$matchedKey]['fragments'][] = ['x' => $x, 'y' => $y, 'text' => $text];
            }
        }

        // Sort top-to-bottom (higher Y is higher on a PDF page)
        usort($rows, fn (array $a, array $b): int => $b['y'] <=> $a['y']);

        return array_map(fn (array $row): array => $row['fragments'], $rows);
    }

    private function parseDateToken(string $token, int $fallbackYear): ?string
    {
        $token = trim($token);

        // Pattern 1: 1-Nov-25 or 01-Nov-2025 or 1/Nov/25
        if (preg_match('/^(\d{1,2})[\-\/\s]([A-Za-z]+)[\-\/\s](\d{2,4})$/', $token, $m) === 1) {
            $day = (int) $m[1];
            $month = self::MONTH_MAP[mb_strtolower($m[2])] ?? null;
            $year = (int) $m[3];

            if ($year < 100) {
                $year += 2000;
            }

            if ($month !== null && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        // Pattern 2: 01/11/2025 or 01-11-25
        if (preg_match('/^(\d{1,2})[\-\/](\d{1,2})[\-\/](\d{2,4})$/', $token, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];

            if ($year < 100) {
                $year += 2000;
            }

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        // Pattern 3: 2025-11-01
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $token, $m) === 1) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return $token;
            }
        }

        return null;
    }

    private function parseFormattedAmount(string $text): ?int
    {
        $clean = trim(str_ireplace(['Rp', 'IDR', ' '], '', $text));

        if ($clean === '' || preg_match('/^[\d,\.]+$/', $clean) !== 1) {
            return null;
        }

        $digits = preg_replace('/[^\d]/', '', $clean) ?? '';

        return $digits !== '' ? (int) $digits : null;
    }

    /**
     * Parse real-world Harmony 2 item descriptions (IPL, Cicilan, Jaminan, Titipan, typos like Nlok/Ppak).
     *
     * @param  array<string, array<string, bool>>  $allocatedMonthsByUnit
     * @return array{row_type: string, unit_code: string, block: string, resident_name: string, start_month: string, months_count: int, notes: string}
     */
    private function parseItemDescription(
        string $rawItem,
        ?int $unitMonths,
        int $totalAmount,
        string $defaultYm,
        int $defaultYear,
        array $allocatedMonthsByUnit,
        int &$nonIplCounter,
    ): array {
        $lower = mb_strtolower($rawItem);
        $isNonIpl = $unitMonths === null
            || str_starts_with($lower, 'jaminan')
            || str_starts_with($lower, 'titipan')
            || (! str_contains($lower, 'ipl') && ! preg_match('/\b(?:B|N)lok\s+[A-Za-z0-9]+/i', $rawItem));

        if ($isNonIpl) {
            $nonIplCounter++;
            $ymShort = str_replace('-', '', substr($defaultYm, 2));

            return [
                'row_type' => 'non_ipl',
                'unit_code' => sprintf('LAIN-%s-%02d', $ymShort, $nonIplCounter),
                'block' => 'Kas Lainnya',
                'resident_name' => mb_substr($rawItem, 0, 120),
                'start_month' => $defaultYm,
                'months_count' => 1,
                'notes' => 'Pemasukan Non-IPL: '.$rawItem,
            ];
        }

        $isCicilan = str_contains($lower, 'cicilan');
        $rowType = $isCicilan ? 'cicilan' : 'ipl';

        // Extract Blok & No (handles typos like "Nlok", ranges like "No.38-50", "No.9 - 11")
        $block = 'Blok Umum';
        $unitCode = 'UNIT-'.substr(md5($rawItem), 0, 6);
        $residentName = $rawItem;
        $afterBlockText = '';

        if (preg_match('/^(.*?)\b(?:B|N)lok\s+([A-Za-z0-9]+)\s+No\.?\s*([0-9]+(?:\s*-\s*[0-9]+)?)(.*)$/i', $rawItem, $m) === 1) {
            $beforeBlock = trim($m[1]);
            $blokId = strtoupper(trim($m[2]));
            $houseNo = preg_replace('/\s+/', '', trim($m[3])) ?? trim($m[3]);
            $afterBlockText = trim($m[4]);

            $block = 'Blok '.$blokId;
            $unitCode = 'B'.$blokId.'-'.$houseNo;

            // Strip leading IPL / Cicilan prefixes from resident name
            $cleanedName = preg_replace('/^(?:Cicilan\s+tunggakan\s+IPL|Cicilan\s+IPL|IPL)\s+/i', '', $beforeBlock) ?? $beforeBlock;
            $cleanedName = preg_replace('/^Ppak\b/i', 'Pak', $cleanedName) ?? $cleanedName;
            $cleanedName = preg_replace('/^BU\b/', 'Bu', $cleanedName) ?? $cleanedName;
            $cleanedName = trim(preg_replace('/\s+/', ' ', $cleanedName) ?? $cleanedName);
            $residentName = $cleanedName !== '' ? $cleanedName : "Warga {$unitCode}";
        }

        // Parse Periode range from text after Blok/No
        $periodResult = $this->parsePeriodFromText($afterBlockText, $unitMonths, $defaultYm, $defaultYear);
        $startMonth = $periodResult['start_month'];
        $monthsCount = $periodResult['months_count'];
        $extraNote = $periodResult['extra_note'];

        // If Cicilan without explicit period, avoid colliding with earlier Cicilan row for the same unit
        if ($isCicilan && ! $periodResult['explicit']) {
            $allocated = $allocatedMonthsByUnit[$unitCode] ?? [];
            $cursor = Carbon::createFromFormat('Y-m', $defaultYm)->startOfMonth();

            // Walk backwards until we find a free contiguous block of $monthsCount months
            for ($attempt = 0; $attempt < 48; $attempt++) {
                $candidateStart = $cursor->copy()->subMonths($monthsCount - 1)->format('Y-m');
                $candidateMonths = $this->expandMonths($candidateStart, $monthsCount);
                $hasOverlap = false;

                foreach ($candidateMonths as $cm) {
                    if (isset($allocated[$cm])) {
                        $hasOverlap = true;
                        break;
                    }
                }

                if (! $hasOverlap) {
                    $startMonth = $candidateStart;
                    break;
                }

                $cursor->subMonth();
            }
        }

        $notesParts = [];

        if ($isCicilan) {
            $notesParts[] = 'Cicilan tunggakan IPL';
        }

        if ($extraNote !== '') {
            $notesParts[] = $extraNote;
        }

        $notesParts[] = 'Impor PDF';

        return [
            'row_type' => $rowType,
            'unit_code' => $unitCode,
            'block' => $block,
            'resident_name' => $residentName,
            'start_month' => $startMonth,
            'months_count' => $monthsCount,
            'notes' => implode(' · ', array_unique($notesParts)),
        ];
    }

    /**
     * Parse period strings such as:
     *  - "Periode Jul 24 - Mei 25"
     *  - "Periode Aug - Okt 25"
     *  - "Periode Aug & Sept 25"
     *  - "Periode Nov 25 + Dansos"
     *  - "Periode" (missing month -> fallback to document month)
     *
     * @return array{start_month: string, months_count: int, extra_note: string, explicit: bool}
     */
    private function parsePeriodFromText(string $text, ?int $unitMonths, string $defaultYm, int $defaultYear): array
    {
        $extraNote = '';

        if (preg_match('/(\+\s*.+)$/', $text, $plusMatch) === 1) {
            $extraNote = trim($plusMatch[1]);
            $text = trim(str_replace($plusMatch[1], '', $text));
        }

        // Case 1: Cross-year range: "Periode Jul 24 - Mei 25"
        if (preg_match('/Periode\s+([A-Za-z]+)\s+(\d{2,4})\s*(?:-|&|s\/d)\s*([A-Za-z]+)\s+(\d{2,4})/i', $text, $m) === 1) {
            $m1 = self::MONTH_MAP[mb_strtolower($m[1])] ?? null;
            $m2 = self::MONTH_MAP[mb_strtolower($m[3])] ?? null;
            $y1 = (int) $m[2];
            $y2 = (int) $m[4];

            if ($y1 < 100) {
                $y1 += 2000;
            }

            if ($y2 < 100) {
                $y2 += 2000;
            }

            if ($m1 !== null && $m2 !== null) {
                $startYm = sprintf('%04d-%02d', $y1, $m1);
                $endYm = sprintf('%04d-%02d', $y2, $m2);
                $computedCount = count($this->billingService->monthSequence($startYm, $endYm));

                return [
                    'start_month' => $startYm,
                    'months_count' => max(1, $unitMonths ?? $computedCount),
                    'extra_note' => $extraNote,
                    'explicit' => true,
                ];
            }
        }

        // Case 2: Same-year range: "Periode Aug - Okt 25" or "Periode Aug & Sept 25"
        if (preg_match('/Periode\s+([A-Za-z]+)\s*(?:-|&|s\/d)\s*([A-Za-z]+)(?:\s+(\d{2,4}))?/i', $text, $m) === 1) {
            $m1 = self::MONTH_MAP[mb_strtolower($m[1])] ?? null;
            $m2 = self::MONTH_MAP[mb_strtolower($m[2])] ?? null;
            $year = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : $defaultYear;

            if ($year < 100) {
                $year += 2000;
            }

            if ($m1 !== null && $m2 !== null) {
                $startYear = $m1 > $m2 ? $year - 1 : $year;
                $startYm = sprintf('%04d-%02d', $startYear, $m1);
                $endYm = sprintf('%04d-%02d', $year, $m2);
                $computedCount = count($this->billingService->monthSequence($startYm, $endYm));

                return [
                    'start_month' => $startYm,
                    'months_count' => max(1, $unitMonths ?? $computedCount),
                    'extra_note' => $extraNote,
                    'explicit' => true,
                ];
            }
        }

        // Case 3: Single month: "Periode Nov 25" or "Periode Des 25"
        if (preg_match('/Periode\s+([A-Za-z]+)(?:\s+(\d{2,4}))?/i', $text, $m) === 1) {
            $m1 = self::MONTH_MAP[mb_strtolower($m[1])] ?? null;
            $year = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : $defaultYear;

            if ($year < 100) {
                $year += 2000;
            }

            if ($m1 !== null) {
                return [
                    'start_month' => sprintf('%04d-%02d', $year, $m1),
                    'months_count' => max(1, $unitMonths ?? 1),
                    'extra_note' => $extraNote,
                    'explicit' => true,
                ];
            }
        }

        return [
            'start_month' => $defaultYm,
            'months_count' => max(1, $unitMonths ?? 1),
            'extra_note' => $extraNote,
            'explicit' => false,
        ];
    }

    /**
     * @return list<string>
     */
    private function expandMonths(string $startYm, int $count): array
    {
        $months = [];
        $cursor = Carbon::createFromFormat('Y-m', $startYm)->startOfMonth();

        for ($i = 0; $i < $count; $i++) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $months;
    }

    private function formatPeriodRange(string $startYm, int $count): string
    {
        if ($count <= 1) {
            return $this->billingService->formatMonthShort($startYm);
        }

        $endYm = Carbon::createFromFormat('Y-m', $startYm)
            ->startOfMonth()
            ->addMonths($count - 1)
            ->format('Y-m');

        return $this->billingService->formatMonthCompact($startYm).' – '.$this->billingService->formatMonthCompact($endYm);
    }
}
