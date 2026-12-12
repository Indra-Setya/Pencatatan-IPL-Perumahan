<?php

namespace App\Models;

use Database\Factories\ClusterSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClusterSetting extends Model
{
    /** @use HasFactory<ClusterSettingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cluster_name',
        'bank_account_label',
        'payment_instruction',
        'opening_cash_balance',
        'opening_bank_balance',
        'admin_name',
        'admin_title',
        'chairman_rt1_name',
        'chairman_rt1_title',
        'chairman_rt2_name',
        'chairman_rt2_title',
        'public_transparency_enabled',
        'public_token',
        'promo_6m_discount_percent',
        'promo_12m_free_months',
        'operational_buffer_amount',
        'default_monthly_fee',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_cash_balance' => 'integer',
            'opening_bank_balance' => 'integer',
            'public_transparency_enabled' => 'boolean',
            'promo_6m_discount_percent' => 'integer',
            'promo_12m_free_months' => 'integer',
            'operational_buffer_amount' => 'integer',
            'default_monthly_fee' => 'integer',
        ];
    }

    public function totalOpeningBalance(): int
    {
        return (int) $this->opening_cash_balance + (int) $this->opening_bank_balance;
    }
}
