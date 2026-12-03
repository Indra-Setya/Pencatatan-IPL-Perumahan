<?php

namespace App\Models;

use Database\Factories\IplProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IplProfile extends Model
{
    /** @use HasFactory<IplProfileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'property_name',
        'unit_label',
        'monthly_fee',
        'due_day',
        'start_billing_month',
        'last_paid_month',
        'management_name',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monthly_fee' => 'integer',
            'due_day' => 'integer',
        ];
    }
}
