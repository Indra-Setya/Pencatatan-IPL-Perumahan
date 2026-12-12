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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
            'amount.required' => 'Nominal IPL wajib diisi.',
            'amount.min' => 'Nominal minimal Rp 1.000.',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_method.required' => 'Pilih metode pembayaran.',
        ];
    }
}
