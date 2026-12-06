<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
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

        foreach (['discount_amount', 'extra_fund_amount'] as $field) {
            if ($this->has($field)) {
                $clean = preg_replace('/[^\d]/', '', (string) $this->input($field));
                $this->merge([$field => $clean !== '' ? (int) $clean : 0]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'resident_id' => ['required', 'integer', 'exists:residents,id'],
            'billing_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'months_count' => ['required', 'integer', 'min:1', 'max:60'],
            'amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'extra_fund_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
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
            'resident_id.required' => 'Pilih warga / unit rumah terlebih dahulu.',
            'billing_month.required' => 'Periode bulan mulai wajib diisi.',
            'billing_month.regex' => 'Format bulan harus YYYY-MM.',
            'months_count.min' => 'Minimal pembayaran adalah 1 bulan.',
            'amount.required' => 'Nominal iuran per bulan wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 1.000.',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_method.required' => 'Pilih metode pembayaran.',
        ];
    }
}
