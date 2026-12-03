<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    private const SORTS = [
        'price' => ['price', 'asc'],
        'price-desc' => ['price', 'desc'],
        'name' => ['name', 'asc'],
    ];

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'cat' => ['nullable', 'string', 'max:60'],
            'pet' => ['nullable', 'string', 'max:60'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
            'sale' => ['nullable', 'regex:/^(live|not-live|\d{1,9})$/'],   // live = in any live sale, not-live = in none, number = that sale
        ]);

        // ?cat=slug and ?pet=slug (names work too, so older links keep working). Unknown or switched-off groups have no products.
        $live = fn (?Category $c) => $c && $c->is_active ? $c : null;
        $catGroup = $live(Category::resolve($data['cat'] ?? null));
        $petGroup = $live(Category::resolve($data['pet'] ?? null));
        $unknown = (filled($data['cat'] ?? null) && ! $catGroup) || (filled($data['pet'] ?? null) && ! $petGroup);
        if ($catGroup?->is_pet && ! $petGroup) {   // an old link like ?cat=Dogs now means the pet type Dogs
            [$petGroup, $catGroup] = [$catGroup, null];
        }

        $query = Product::active()->inGroup($catGroup)->inGroup($petGroup)->search($data['q'] ?? null);
        if ($unknown) {
            $query->whereRaw('1 = 0');   // a category that does not exist has no products
        }

        // ?sale=live: products in any live sale · ?sale=not-live: products in none · ?sale=ID: one sale's products (nothing if it is not live)
        $saleFilter = $data['sale'] ?? '';
        $sale = null;
        if ($saleFilter === 'live' || $saleFilter === 'not-live') {
            $ids = Sale::liveProductIds() ?? [];
            $saleFilter === 'live' ? $query->whereIn('id', $ids) : $query->whereNotIn('id', $ids);
            $sale = $saleFilter;
        } elseif ($saleFilter !== '') {
            $ids = Sale::liveProductIds((int) $saleFilter);
            $query->whereIn('id', $ids ?? []);
            $sale = $ids === null ? 'ended' : Sale::find((int) $saleFilter);
        }
        [$column, $dir] = self::SORTS[$data['sort'] ?? ''] ?? [null, null];
        $products = ($column ? $query->orderBy($column, $dir) : $query->ordered())->get();

        $all = Product::active()->ordered()->get();
        $withCount = fn ($type) => Category::ofType($type)->active()->ordered()
            ->withCount(['products as products_count' => fn ($p) => $p->where('products.is_active', true)])->get()->filter(fn ($c) => $c->products_count > 0);
        $categories = $withCount(Category::CATEGORY);
        $pets = $withCount(Category::PET);

        return view('pages.shop', [
            'products' => $products,
            'categories' => $categories,
            'pets' => $pets,
            'filters' => collect([$catGroup?->name, $petGroup?->name])->filter()->all(),
            'total' => $all->count(),
            'q' => $data['q'] ?? '',
            'cat' => $catGroup?->slug ?? ($data['cat'] ?? ''),
            'pet' => $petGroup?->slug ?? ($data['pet'] ?? ''),
            'sort' => $data['sort'] ?? '',
            'saleFilter' => $saleFilter,
            'sale' => $sale,
        ]);
    }
}
