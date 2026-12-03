<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Data every page needs: the blog dropdown in the menu, and prices for the browser-side cart.
        View::composer('layouts.app', function ($view) {
            $ready = Schema::hasTable('products') && Schema::hasTable('posts') && Schema::hasTable('settings');

            $view->with([
                'navPosts' => $ready ? Post::published()->latestFirst()->take(4)->get(['id', 'slug', 'title']) : collect(),
                'cartProducts' => $ready ? Product::active()->ordered()->get(['id', 'slug', 'name', 'price', 'image'])
                    ->map(fn ($p) => ['id' => $p->slug, 'name' => $p->name, 'price' => $p->current_price, 'was' => $p->sale_discount ? $p->price : null, 'image' => asset($p->image), 'url' => route('product.show', $p->slug)])->values() : [],
                'shopConfig' => ['freeOver' => config('shop.free_shipping_over'), 'flat' => config('shop.shipping_flat'), 'maxPerLine' => config('shop.max_per_line')],
            ]);
        });

        View::composer('admin.layout', function ($view) {
            $view->with([
                'unreadCount' => Schema::hasTable('contact_messages') ? ContactMessage::whereNull('read_at')->count() : 0,
                'newOrders' => Schema::hasTable('orders') ? \App\Models\Order::where('status', 'pending')->count() : 0,
            ]);
        });

        // The featured sale (earliest-started live sale) feeds the sale block and banners on Home and About.
        View::composer(['pages.home', 'pages.about'], function ($view) {
            $ready = Schema::hasTable('sales');
            $sale = $ready ? Sale::featured() : null;
            $max = $sale?->maxDiscount();
            $shown = $sale && $max !== null;
            $view->with([
                'sale' => $sale,
                'saleShown' => $shown,
                'saleMax' => $max ?? 50,                       // 50 only ever appears as an editor sample
                'saleUrl' => $shown ? route('shop', ['sale' => $sale->id]) : route('shop'),
                'saleProducts' => $shown ? $sale->products->where('is_active', true)->values() : collect(),
            ]);
        });

        // Site settings (phone, email, social links…) are needed by page views as well as the layout.
        View::composer(['layouts.app', 'pages.*'], function ($view) {
            $view->with('site', Schema::hasTable('settings') ? Setting::map() : Setting::defaults());
        });
    }
}
