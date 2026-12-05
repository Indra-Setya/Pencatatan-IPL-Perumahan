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
        'opening_cash_balance',
        'opening_bank_balance',
        'admin_name',
        'chairman_rt1_name',
        'chairman_rt2_name',
        'public_transparency_enabled',
        'public_token',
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
        ];
    }

    public function totalOpeningBalance(): int
    {
        return (int) $this->opening_cash_balance + (int) $this->opening_bank_balance;
    }
}
