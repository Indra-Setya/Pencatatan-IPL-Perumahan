<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternalTransfer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_number',
        'direction',
        'amount',
        'transferred_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transferred_at' => 'date',
        ];
    }

    public function isBankToCash(): bool
    {
        return $this->direction === 'bank_to_cash';
    }

    public function directionLabel(): string
    {
        return $this->isBankToCash()
            ? 'Tarik Tunai (Bank → Kas Tunai)'
            : 'Setor Bank (Kas Tunai → Bank)';
    }
}
