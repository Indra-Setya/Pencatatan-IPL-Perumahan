<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:expense_categories,name'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'group_type' => ['nullable', 'string', 'in:rutin,non_rutin'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori ini sudah ada.',
            'color.regex' => 'Pilih warna kategori yang valid.',
        ]);

        $category = ExpenseCategory::query()->create([
            'name' => trim($validated['name']),
            'color' => strtoupper($validated['color']),
            'icon' => 'tag',
            'group_type' => $validated['group_type'] ?? 'rutin',
        ]);

        return redirect()
            ->back()
            ->with('success', "Kategori pengeluaran \"{$category->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('expense_categories', 'name')->ignore($expenseCategory->id)],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'group_type' => ['required', 'string', 'in:rutin,non_rutin'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori ini sudah dipakai kategori lain.',
            'color.regex' => 'Pilih warna kategori yang valid.',
        ]);

        $expenseCategory->update([
            'name' => trim($validated['name']),
            'color' => strtoupper($validated['color']),
            'group_type' => $validated['group_type'],
        ]);

        return redirect()
            ->back()
            ->with('success', "Kategori pengeluaran \"{$expenseCategory->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, ExpenseCategory $expenseCategory): RedirectResponse|JsonResponse
    {
        if ($expenseCategory->expenses()->exists()) {
            $errorMsg = "Kategori \"{$expenseCategory->name}\" masih dipakai oleh transaksi pengeluaran dan tidak dapat dihapus.";

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errorMsg], 422);
            }

            return redirect()
                ->back()
                ->with('error', $errorMsg);
        }

        $name = $expenseCategory->name;
        $expenseCategory->delete();

        $message = "Kategori pengeluaran \"{$name}\" telah dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'deleted_count' => 1,
            ]);
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }
}
