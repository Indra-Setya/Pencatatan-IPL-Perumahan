<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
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

        if ($this->has('months_count') && $this->input('months_count') !== '') {
            $this->merge(['months_count' => (int) $this->input('months_count')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'billing_month' => ['sometimes', 'required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'months_count' => ['sometimes', 'required', 'integer', 'min:1', 'max:60'],
            'apply_group' => ['sometimes', 'boolean'],
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'paid_at' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'in:Transfer Bank,Virtual Account,QRIS,Tunai,E-Wallet'],
            'reference_code' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'billing_month.regex' => 'Format bulan mulai harus YYYY-MM.',
            'months_count.min' => 'Jumlah bulan minimal 1 bulan.',
            'months_count.max' => 'Jumlah bulan maksimal 60 bulan.',
            'amount.required' => 'Nominal IPL wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 1.000.',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_method.required' => 'Pilih metode pembayaran.',
        ];
    }
}
