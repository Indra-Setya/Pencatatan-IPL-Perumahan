<?php

namespace App\Models;

use Database\Factories\IplPaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IplPayment extends Model
{
    /** @use HasFactory<IplPaymentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'resident_id',
        'receipt_number',
        'billing_month',
        'amount',
        'discount_amount',
        'extra_fund_amount',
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
            'discount_amount' => 'integer',
            'extra_fund_amount' => 'integer',
            'paid_at' => 'date',
            'is_initial_sync' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Resident, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }
}
