<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('monthly_fee')) {
            $clean = preg_replace('/[^\d]/', '', (string) $this->input('monthly_fee'));
            $this->merge(['monthly_fee' => $clean !== '' ? (int) $clean : null]);
        }

        if ($this->input('last_paid_month') === '') {
            $this->merge(['last_paid_month' => null]);
        }

        if (trim((string) $this->input('start_billing_month', '')) === '') {
            $this->merge(['start_billing_month' => now()->startOfMonth()->format('Y-m')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'unit_code' => ['required', 'string', 'max:32', 'unique:residents,unit_code'],
            'payment_code' => ['nullable', 'string', 'max:16'],
            'block' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'monthly_fee' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'start_billing_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'last_paid_month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unit_code.required' => 'Kode unit / nomor rumah wajib diisi.',
            'unit_code.unique' => 'Kode unit ini sudah terdaftar.',
            'block.required' => 'Blok / RT wajib diisi.',
            'name.required' => 'Nama warga / KK wajib diisi.',
            'monthly_fee.required' => 'Tarif IPL bulanan wajib diisi.',
            'start_billing_month.required' => 'Bulan mulai iuran wajib diisi.',
        ];
    }
}
