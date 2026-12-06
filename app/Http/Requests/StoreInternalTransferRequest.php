<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInternalTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $clean = preg_replace('/[^\d]/', '', (string) $this->input('amount'));
            $this->merge(['amount' => $clean !== '' ? (int) $clean : null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', 'string', 'in:bank_to_cash,cash_to_bank'],
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'transferred_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'direction.required' => 'Pilih arah mutasi internal (Tarik Tunai atau Setor Bank).',
            'direction.in' => 'Arah mutasi internal tidak valid.',
            'amount.required' => 'Nominal mutasi internal wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 1.000.',
            'transferred_at.required' => 'Tanggal mutasi wajib diisi.',
        ];
    }
}
