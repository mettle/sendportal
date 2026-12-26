<?php

declare(strict_types=1);

namespace App\Credits\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $credits
 * @property int $price_cents
 * @property bool $is_active
 * @property int $sort_order
 */
class CreditPackage extends Model
{
    protected $fillable = [
        'credits',
        'price_cents',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'credits' => 'int',
            'price_cents' => 'int',
            'is_active' => 'bool',
            'sort_order' => 'int',
        ];
    }

    public function priceEuros(): string
    {
        return number_format($this->price_cents / 100, 2, ',', '.');
    }
}
