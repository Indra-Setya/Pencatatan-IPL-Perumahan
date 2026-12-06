<?php

namespace App\Models;

use Database\Factories\ResidentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resident extends Model
{
    /** @use HasFactory<ResidentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'unit_code',
        'payment_code',
        'block',
        'name',
        'phone',
        'monthly_fee',
        'start_billing_month',
        'last_paid_month',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_fee' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<IplPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(IplPayment::class);
    }
}
