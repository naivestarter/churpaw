<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        // hidden products are only visible to signed-in admins (so they can check them before switching on)
        abort_unless($product->is_active || auth()->user()?->is_admin, 404);

        $mine = collect($product->labels);
        $related = Product::active()->where('id', '!=', $product->id)->ordered()->get()
            ->sortByDesc(fn ($p) => collect($p->labels)->intersect($mine)->count())->values()->take(4);

        return view('pages.product', [
            'product' => $product,
            'related' => $related,
            'saleInfo' => Sale::bestFor($product->id),
        ]);
    }
}
