<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        if ($expenseCategory->expenses()->exists()) {
            return redirect()
                ->back()
                ->with('error', "Kategori \"{$expenseCategory->name}\" masih dipakai oleh transaksi pengeluaran dan tidak dapat dihapus.");
        }

        $name = $expenseCategory->name;
        $expenseCategory->delete();

        return redirect()
            ->back()
            ->with('success', "Kategori pengeluaran \"{$name}\" telah dihapus.");
    }
}
