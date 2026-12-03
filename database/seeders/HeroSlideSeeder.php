<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use Illuminate\Database\Seeder;

class HeroSlideSeeder extends Seeder
{
    public function run(): void
    {
        if (HeroSlide::exists()) {
            return;
        }

        foreach ([
            ['title' => 'Welcome to Churpaw', 'text' => 'Discover premium pet products and services designed to keep your furry family happy.', 'button_label' => 'Shop Now', 'button_url' => '/shop', 'image' => 'img/hero-0.jpeg'],
            ['title' => 'Premium Pet Care', 'text' => 'Expert care and thoughtfully crafted essentials for every pet.', 'button_label' => 'Learn More', 'button_url' => '/about', 'image' => 'img/hero-2.jpg'],
        ] as $i => $slide) {
            HeroSlide::create($slide + ['sort' => $i, 'is_active' => true]);
        }
    }
}
