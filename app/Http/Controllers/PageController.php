<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HeroSlide;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'slides' => HeroSlide::active()->ordered()->get(),
            // visitors only see groups that have something to buy; the editor also shows empty ones so the block can be styled
            'featuredCategories' => $this->groups(Category::CATEGORY, featuredOnly: true),
            'petTypes' => $this->groups(Category::PET),
            'featured' => Product::active()->featured()->ordered()->get(),
            'posts' => Post::published()->latestFirst()->take(4)->get(),
        ]);
    }

    private function groups(string $type, bool $featuredOnly = false)
    {
        $q = Category::ofType($type)->ordered()->when($featuredOnly, fn ($w) => $w->where('is_featured', true));

        return \App\Support\Cms::editing() ? $q->active()->get() : $q->shown()->get();
    }

    public function about(): View
    {
        return view('pages.about');
    }

    /** The wishlist itself lives in the browser (localStorage); every product is rendered and JS shows the saved ones. */
    public function wishlist(): View
    {
        return view('pages.wishlist', ['products' => Product::active()->ordered()->get()]);
    }
}
