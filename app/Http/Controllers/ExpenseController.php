<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\IplBillingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly IplBillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        $selectedMonth = (string) $request->query('month', '');
        $selectedCategory = (string) $request->query('category', '');
        $search = trim((string) $request->query('q', ''));

        $query = Expense::query()
            ->with('category')
            ->orderByDesc('spent_at')
            ->orderByDesc('id');

        if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth) === 1) {
            $start = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->toDateString();
            $end = Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth()->toDateString();
            $query->whereBetween('spent_at', [$start, $end]);
        }

        if ($selectedCategory !== '') {
            $query->where('expense_category_id', (int) $selectedCategory);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->whereLike('title', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('vendor', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('reference_number', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('notes', "%{$search}%", caseSensitive: false);
            });
        }

        $filteredTotal = (int) (clone $query)->sum('amount');
        $filteredCount = (clone $query)->count();
        $expenses = $query->paginate(15)->withQueryString();

        $categories = ExpenseCategory::query()->withCount('expenses')->orderBy('name')->get();
        $categoryTotals = (clone $query)
            ->reorder()
            ->selectRaw('expense_category_id, SUM(amount) as total_amount')
            ->groupBy('expense_category_id')
            ->pluck('total_amount', 'expense_category_id');

        $monthKeys = [];
        $cursor = now()->startOfMonth();
        for ($i = 0; $i < 12; $i++) {
            $monthKeys[$cursor->format('Y-m')] = true;
            $cursor->subMonth();
        }
        foreach (Expense::query()->select('spent_at')->distinct()->get() as $expDateRow) {
            if ($expDateRow->spent_at !== null) {
                $monthKeys[$expDateRow->spent_at->format('Y-m')] = true;
            }
        }
        if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth) === 1) {
            $monthKeys[$selectedMonth] = true;
        }
        krsort($monthKeys);
        $monthOptions = array_keys($monthKeys);

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'categoryTotals' => $categoryTotals,
            'filteredTotal' => $filteredTotal,
            'filteredCount' => $filteredCount,
            'monthOptions' => $monthOptions,
            'filters' => [
                'month' => $selectedMonth,
                'category' => $selectedCategory,
                'q' => $search,
            ],
            'billing' => $this->billingService,
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $expense = Expense::query()->create([
            'expense_category_id' => $validated['expense_category_id'],
            'reference_number' => $this->billingService->generateExpenseReference($validated['spent_at']),
            'title' => $validated['title'],
            'amount' => $validated['amount'],
            'spent_at' => $validated['spent_at'],
            'payment_method' => $validated['payment_method'],
            'vendor' => $validated['vendor'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $formatted = $this->billingService->formatRupiah($expense->amount);

        return redirect()
            ->back()
            ->with('success', "Pengeluaran \"{$expense->title}\" sebesar {$formatted} berhasil dicatat.");
    }

    public function update(StoreExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return redirect()
            ->back()
            ->with('success', "Data pengeluaran \"{$expense->title}\" berhasil diperbarui.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $title = $expense->title;
        $expense->delete();

        return redirect()
            ->back()
            ->with('success', "Pengeluaran \"{$title}\" telah dihapus.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $selectedMonth = (string) $request->query('month', '');
        $selectedCategory = (string) $request->query('category', '');
        $search = trim((string) $request->query('q', ''));

        $query = Expense::query()
            ->with('category')
            ->orderByDesc('spent_at')
            ->orderByDesc('id');

        if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth) === 1) {
            $start = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth()->toDateString();
            $end = Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth()->toDateString();
            $query->whereBetween('spent_at', [$start, $end]);
        }

        if ($selectedCategory !== '') {
            $query->where('expense_category_id', (int) $selectedCategory);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->whereLike('title', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('vendor', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('reference_number', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('notes', "%{$search}%", caseSensitive: false);
            });
        }

        $expenses = $query->get();
        $filename = 'pengeluaran-kas-ipl-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($expenses): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No. Ref',
                'Tanggal',
                'Uraian Pengeluaran',
                'Kategori',
                'Jenis (Rutin/Non-Rutin)',
                'Metode',
                'Nominal (Rp)',
                'Penerima / Toko',
                'Catatan',
            ]);

            foreach ($expenses as $e) {
                fputcsv($handle, [
                    $e->reference_number,
                    $e->spent_at->format('Y-m-d'),
                    $e->title,
                    $e->category?->name ?? '-',
                    ($e->category?->group_type ?? 'rutin') === 'non_rutin' ? 'Non-Rutin' : 'Rutin',
                    $e->payment_method,
                    $e->amount,
                    $e->vendor ?? '',
                    $e->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
