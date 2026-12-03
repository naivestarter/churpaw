<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /** Names in the seed data that mean "a kind of pet" rather than "a kind of product". */
    private const PETS = ['dogs', 'cats', 'birds', 'small pets'];

    public function run(): void
    {
        foreach (json_decode(file_get_contents(__DIR__.'/data/products.json'), true) as $row) {
            $names = $row['categories'] ?? [];
            unset($row['categories']);

            $product = Product::updateOrCreate(['slug' => $row['slug']], $row);
            $product->terms()->sync(collect($names)->map(
                fn ($n) => Category::findOrCreateByName($n, in_array(strtolower($n), self::PETS, true) ? Category::PET : Category::CATEGORY)->id
            )->all());
        }
    }
}
