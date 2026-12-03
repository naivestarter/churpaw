<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** Pictures and home-page placement for the starter categories and pet types. */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $featured = ['Leashes & Collars' => 'img/cat-collar.jpg', 'Pet Beds' => 'img/cat-bed.jpg', 'Tug Toys' => 'img/cat-toys.jpg'];
        $order = 0;
        foreach ($featured as $name => $image) {
            Category::findOrCreateByName($name, Category::CATEGORY)->update(['image' => $image, 'is_featured' => true, 'sort' => $order++]);
        }

        $pets = ['Dogs' => 'img/pet-dogs.jpg', 'Cats' => 'img/pet-cats.jpg', 'Birds' => 'img/pet-birds.jpg'];
        foreach ($pets as $name => $image) {
            Category::findOrCreateByName($name, Category::PET)->update(['image' => $image, 'is_active' => true, 'sort' => $order++]);
        }
    }
}
