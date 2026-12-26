<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Credits\Models\CreditPackage;
use Illuminate\Database\Seeder;

class CreditPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['credits' => 1000, 'price_cents' => 5000, 'sort_order' => 10],
            ['credits' => 2000, 'price_cents' => 7000, 'sort_order' => 20],
            ['credits' => 3000, 'price_cents' => 8000, 'sort_order' => 30],
            ['credits' => 4000, 'price_cents' => 9000, 'sort_order' => 40],
            ['credits' => 5000, 'price_cents' => 10000, 'sort_order' => 50],
            ['credits' => 7500, 'price_cents' => 12000, 'sort_order' => 60],
            ['credits' => 9000, 'price_cents' => 14200, 'sort_order' => 70],
            ['credits' => 10000, 'price_cents' => 15000, 'sort_order' => 80],
            ['credits' => 15000, 'price_cents' => 19000, 'sort_order' => 90],
            ['credits' => 20000, 'price_cents' => 21000, 'sort_order' => 100],
        ];

        foreach ($packages as $package) {
            CreditPackage::query()->updateOrCreate(
                ['credits' => $package['credits']],
                [
                    'price_cents' => $package['price_cents'],
                    'sort_order' => $package['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
