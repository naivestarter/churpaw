<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ProductSeeder::class, CategorySeeder::class, PostSeeder::class, HeroSlideSeeder::class]);

        // demo sale for local setups only; tests build their own sales
        if (! app()->environment('testing')) {
            $this->call(SaleSeeder::class);
        }
    }
}
