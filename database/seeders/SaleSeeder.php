<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\Seeder;

/** One live demo sale so the home page sale block is visible straight after `migrate --seed`. */
class SaleSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::exists()) {
            return;
        }

        $sale = Sale::create([
            'name' => 'Winter Sale',
            'discount_percent' => 20,
            'starts_at' => now()->subDay()->startOfHour(),
            'ends_at' => now()->addDays(14)->startOfHour(),
            'is_active' => true,
        ]);
        $products = Product::ordered()->take(4)->pluck('id');
        $sale->syncProducts($products->mapWithKeys(fn ($id, $i) => [$id => $i === 0 ? 30 : null])->all());
    }
}
