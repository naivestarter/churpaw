<?php

namespace App\Models;

use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache as CacheFacade;

/**
 * One editable value on a public page (text, image path, link, "section hidden" flag …).
 * Only values that differ from the template default are stored, so "no row" always means "original".
 */
class PageContent extends Model
{
    protected $fillable = ['key', 'value'];

    /** Every page that can be edited on-page, with the key prefixes whose values belong to it. */
    public const PAGES = [
        'home' => ['label' => 'Home', 'group' => 'Main pages', 'route' => 'home', 'blurb' => 'Landing page: story, why choose us, categories, mission, sale banner, packages and more.'],
        'about' => ['label' => 'About', 'group' => 'Main pages', 'route' => 'about', 'blurb' => 'Heritage, recipe, why chews, benefits, certifications and testimonials.'],
        'contact' => ['label' => 'Contact', 'group' => 'Main pages', 'route' => 'contact', 'blurb' => 'Contact form wording, FAQ and studio details.'],
        'shop' => ['label' => 'Shop', 'group' => 'Shop', 'route' => 'shop', 'blurb' => 'Shop page banner, sidebar headings and empty-state wording. Products come from Products.'],
        'product' => ['label' => 'Product page', 'group' => 'Shop', 'route' => null, 'blurb' => 'Labels, buttons and perks shown on every product page. Name, price and description come from Products.'],
        'wishlist' => ['label' => 'Wishlist', 'group' => 'Shop', 'route' => 'wishlist', 'blurb' => 'Wishlist banner and empty-state wording.'],
        'cart' => ['label' => 'Cart', 'group' => 'Shop', 'route' => 'cart', 'blurb' => 'Cart page headings, buttons and empty-state wording. Cart items are the customer\'s own.'],
        'checkout' => ['label' => 'Checkout', 'group' => 'Shop', 'route' => 'checkout', 'blurb' => 'Checkout headings, form labels and payment wording.'],
        'order' => ['label' => 'Order confirmation', 'group' => 'Shop', 'route' => null, 'blurb' => 'Thank-you page wording. Order details are filled in per customer; the editor shows a sample.'],
        'blog' => ['label' => 'Blog', 'group' => 'Blog', 'route' => 'blog.index', 'blurb' => 'Blog banner, sidebar headings and empty-state wording. Posts come from Blog posts.'],
        'post' => ['label' => 'Blog post page', 'group' => 'Blog', 'route' => null, 'blurb' => 'Labels shown on every blog post (tags, next/previous, back link). The post itself is written in Blog posts.'],
    ];

    /** Prefixes accepted by the editor. `site` (footer) and `certs` are shared by several pages. */
    public const KEY_PATTERN = '/^(home|about|contact|shop|product|wishlist|cart|checkout|order|blog|post|site|certs)\.[a-z0-9][a-z0-9._-]{0,90}$/';

    /** @return array<string, string|null> */
    public static function map(): array
    {
        return CacheFacade::rememberForever('page_contents', fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function flush(): void
    {
        CacheFacade::forget('page_contents');
    }

    /** Remove stored values (and their uploaded files) so the template default shows again. */
    public static function restore(array $keys): void
    {
        if (! $keys) {
            return;
        }
        foreach (static::whereIn('key', $keys)->get() as $row) {
            ImageStore::forget($row->value);
            $row->delete();
        }
        static::flush();
    }
}
