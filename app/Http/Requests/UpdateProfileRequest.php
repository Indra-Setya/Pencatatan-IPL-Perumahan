<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'property_name' => ['required', 'string', 'max:120'],
            'unit_label' => ['nullable', 'string', 'max:64'],
            'monthly_fee' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'start_billing_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'last_paid_month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'management_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'property_name.required' => 'Nama rumah / properti wajib diisi.',
            'monthly_fee.required' => 'Tarif IPL bulanan wajib diisi.',
            'due_day.min' => 'Tanggal jatuh tempo minimal tanggal 1.',
            'due_day.max' => 'Tanggal jatuh tempo maksimal tanggal 28.',
        ];
    }
}
