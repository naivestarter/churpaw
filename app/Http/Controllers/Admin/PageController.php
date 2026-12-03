<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PageController as PublicPages;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShopController;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\PageContent;
use App\Support\Cms;
use App\Support\HtmlSanitizer;
use App\Support\ImageStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** On-page editor: renders the real public page with editing switched on, and saves the changed fields. */
class PageController extends Controller
{
    public function index(): View
    {
        $rows = PageContent::query()->get(['key', 'updated_at']);
        $pages = collect(PageContent::PAGES)->map(function ($page, $slug) use ($rows) {
            $mine = $rows->filter(fn ($r) => str_starts_with($r->key, $slug.'.'));

            return $page + ['slug' => $slug, 'changed' => $mine->count(), 'updated' => $mine->max('updated_at'), 'url' => $this->liveUrl($slug, $page)];
        });
        $shared = $rows->filter(fn ($r) => Str::startsWith($r->key, ['site.', 'certs.']));

        return view('admin.pages.index', ['pages' => $pages, 'sharedChanged' => $shared->count()]);
    }

    public function edit(string $page): View
    {
        abort_unless(isset(PageContent::PAGES[$page]), 404);

        Cms::enableEditing($page);

        return match ($page) {
            'home' => app(PublicPages::class)->home(),
            'about' => app(PublicPages::class)->about(),
            'contact' => app(ContactController::class)->show(),
            'shop' => app()->call([app(ShopController::class), 'index']),
            'wishlist' => app(PublicPages::class)->wishlist(),
            'cart' => app(CheckoutController::class)->cart(),
            'checkout' => app(CheckoutController::class)->show(),
            'blog' => app()->call([app(BlogController::class), 'index']),
            // dynamic pages are shown with a real or sample record; only their fixed wording is editable
            'product' => $this->withSample(Product::active()->ordered()->first(), 'products', fn ($p) => app(ProductController::class)->show($p)),
            'post' => $this->withSample($this->samplePost(), 'posts', fn ($p) => app(BlogController::class)->show($p)),
            'order' => app(CheckoutController::class)->complete($this->sampleOrder()),
        };
    }

    private function withSample(?object $record, string $section, \Closure $render): View
    {
        abort_if($record === null, 404, "Add a record in {$section} first, so there is something to show while you edit this page.");

        return $render($record);
    }

    /** A post with both a newer and an older neighbour when possible, so every label can be edited. */
    private function samplePost(): ?Post
    {
        $posts = Post::published()->latestFirst()->get();

        return $posts->count() >= 3 ? $posts[1] : $posts->first();
    }

    private function sampleOrder(): Order
    {
        $order = new Order([
            'number' => 'CP-000000-0000', 'status' => 'pending', 'name' => 'Sample Customer', 'email' => 'customer@example.com', 'phone' => '+1 234 567 890',
            'address' => '123 Sample Street', 'city' => 'Sampleville', 'postal_code' => '12345', 'country' => 'Country',
            'payment_method' => 'cod', 'subtotal' => 0, 'discount_total' => 0, 'shipping' => 0, 'total' => 0,
        ]);
        $order->created_at = now();
        $items = Product::active()->ordered()->take(2)->get()->map(fn ($p) => new OrderItem([
            'name' => $p->name, 'image' => $p->image, 'unit_price' => $p->current_price, 'original_price' => $p->price,
            'discount_percent' => $p->sale_discount, 'quantity' => 1, 'line_total' => $p->current_price,
        ]));
        $order->forceFill(['subtotal' => $items->sum('line_total'), 'discount_total' => $items->sum(fn ($i) => $i->original_price - $i->unit_price), 'total' => $items->sum('line_total')]);
        $order->setRelation('items', $items);

        return $order;
    }

    /** Public address of a page for the "View live" button, when it has a stable one. */
    private function liveUrl(string $slug, array $page): ?string
    {
        return match (true) {
            $page['route'] !== null => route($page['route']),
            $slug === 'product' => ($p = Product::active()->ordered()->first()) ? route('product.show', $p) : null,
            $slug === 'post' => ($p = $this->samplePost()) ? route('blog.show', $p) : null,
            default => null,
        };
    }

    /**
     * Payload (multipart): `changes` = JSON {key: {value, type}}, `reset` = JSON [key, …],
     * `images[]` = files with `image_keys` = JSON [key, …] in the same order.
     * (Keys contain dots, so they travel inside JSON rather than as form field names.)
     */
    public function update(Request $request, string $page): JsonResponse
    {
        abort_unless(isset(PageContent::PAGES[$page]), 404);

        $maxKb = (int) floor(Cms::maxUploadBytes() / 1024);
        $request->validate([
            'changes' => ['nullable', 'json'],
            'reset' => ['nullable', 'json'],
            'image_keys' => ['nullable', 'json'],
            'images' => ['array', 'max:40'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.$maxKb],
        ], [
            'images.*.max' => 'That image is larger than the server allows ('.round($maxKb / 1024, 1).' MB).',
            'images.*.image' => 'Please choose a JPG, PNG, WebP or GIF image.',
            'images.*.mimes' => 'Please choose a JPG, PNG, WebP or GIF image.',
        ]);

        $changes = (array) json_decode((string) $request->input('changes', '{}'), true);
        $reset = array_values(array_unique(array_map('strval', (array) json_decode((string) $request->input('reset', '[]'), true))));
        $imageKeys = array_map('strval', (array) json_decode((string) $request->input('image_keys', '[]'), true));
        $files = array_values((array) $request->file('images', []));

        foreach ([...array_keys($changes), ...$reset, ...$imageKeys] as $key) {
            abort_unless(preg_match(PageContent::KEY_PATTERN, (string) $key), 422, "Unknown field: $key");
        }
        abort_unless(count($files) === count($imageKeys), 422, 'Image upload did not match.');

        $values = [];
        foreach ($changes as $key => $change) {
            $change = (array) $change;
            $values[(string) $key] = $this->clean((string) $key, (string) ($change['value'] ?? ''), (string) ($change['type'] ?? 'text'));
        }

        $uploads = [];
        DB::transaction(function () use ($values, $files, $imageKeys, &$uploads) {
            foreach ($values as $key => $value) {
                PageContent::updateOrCreate(['key' => $key], ['value' => $value]);
            }
            foreach ($files as $i => $file) {
                $key = $imageKeys[$i];
                $old = PageContent::where('key', $key)->value('value');
                $path = ImageStore::store($file, 'pages');
                PageContent::updateOrCreate(['key' => $key], ['value' => $path]);
                ImageStore::forget($old);
                $uploads[$key] = asset($path);
            }
        });

        // "reset" wins over anything sent for the same key in this request
        PageContent::restore($reset);
        PageContent::flush();

        return response()->json([
            'ok' => true,
            'message' => 'Changes saved. They are live on the website.',
            'values' => array_diff_key($values, array_flip($reset)),
            'images' => array_diff_key($uploads, array_flip($reset)),
        ]);
    }

    /** Puts every field of one page back to the template default (removes its uploaded images too). */
    public function reset(string $page): RedirectResponse
    {
        abort_unless(isset(PageContent::PAGES[$page]), 404);

        PageContent::restore(PageContent::where('key', 'like', $page.'.%')->pluck('key')->all());

        return back()->with('status', PageContent::PAGES[$page]['label'].' page restored to its original content.');
    }

    private function clean(string $key, string $raw, string $type): string
    {
        if (str_ends_with($key, '.hidden')) {
            return $raw === '1' ? '1' : '0';
        }
        if (str_ends_with($key, '.url')) {
            $url = trim($raw);
            if ($url !== '' && ! preg_match('~^(https?://|mailto:|tel:|/|#|\?)~i', $url)) {
                // "name@site.com" → mailto:, "example.com" → https://example.com
                $url = (preg_match('/^[^\s@\/]+@[^\s@\/]+$/', $url) ? 'mailto:' : 'https://').$url;
            }

            return mb_substr($url, 0, 500);
        }
        if (str_ends_with($key, '.alt') || str_contains($key, '.meta.')) {
            return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($raw))), 0, 300);
        }

        return match ($type) {
            'rich' => HtmlSanitizer::clean($raw),
            'inline' => $this->inline($raw),
            default => mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 0, 500),
        };
    }

    /** Bold / italic / links / line breaks only: block elements from the editor are flattened. */
    private function inline(string $raw): string
    {
        $html = HtmlSanitizer::clean($raw);
        $html = preg_replace('~</p>\s*<p>~i', '<br>', $html);
        $html = preg_replace('~</?(p|h[2-4]|ul|ol|li|blockquote)>~i', '', $html);

        return trim(preg_replace('~(<br\s*/?>\s*)+$~i', '', $html));
    }
}
