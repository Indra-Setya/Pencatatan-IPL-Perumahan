<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClusterSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['opening_cash_balance', 'opening_bank_balance', 'operational_buffer_amount', 'default_monthly_fee'] as $field) {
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
            'cluster_name' => ['required', 'string', 'max:120'],
            'bank_account_label' => ['nullable', 'string', 'max:160'],
            'payment_instruction' => ['nullable', 'string', 'max:500'],
            'opening_cash_balance' => ['required', 'integer', 'min:0', 'max:10000000000'],
            'opening_bank_balance' => ['required', 'integer', 'min:0', 'max:10000000000'],
            'admin_name' => ['nullable', 'string', 'max:120'],
            'admin_title' => ['nullable', 'string', 'max:80'],
            'chairman_rt1_name' => ['nullable', 'string', 'max:120'],
            'chairman_rt1_title' => ['nullable', 'string', 'max:80'],
            'chairman_rt2_name' => ['nullable', 'string', 'max:120'],
            'chairman_rt2_title' => ['nullable', 'string', 'max:80'],
            'public_transparency_enabled' => ['nullable', 'boolean'],
            'promo_6m_discount_percent' => ['nullable', 'integer', 'min:0', 'max:50'],
            'promo_12m_free_months' => ['nullable', 'integer', 'min:0', 'max:6'],
            'operational_buffer_amount' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'default_monthly_fee' => ['nullable', 'integer', 'min:10000', 'max:10000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cluster_name.required' => 'Nama cluster / perumahan wajib diisi.',
            'opening_cash_balance.min' => 'Saldo awal tunai tidak boleh negatif.',
            'opening_bank_balance.min' => 'Saldo awal bank tidak boleh negatif.',
        ];
    }
}
