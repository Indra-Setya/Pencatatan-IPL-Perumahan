<?php

namespace App\Models;

use Database\Factories\IplPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IplPayment extends Model
{
    /** @use HasFactory<IplPaymentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'receipt_number',
        'billing_month',
        'amount',
        'paid_at',
        'payment_method',
        'reference_code',
        'is_initial_sync',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'date',
            'is_initial_sync' => 'boolean',
        ];
    }
}
