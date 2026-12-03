<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Prices a cart on the server. The browser only sends product slugs and quantities; every price,
 * discount and total comes from the database and the live sales at this moment, never from the client.
 */
class Cart
{
    /** @var Collection<int, array{product: Product, quantity: int, unit_price: float, original_price: float, discount_percent: ?float, line_total: float}> */
    public Collection $lines;
    public float $subtotal = 0;       // after sale discounts
    public float $discount = 0;       // how much the sales took off
    public float $shipping = 0;
    public float $total = 0;
    /** @var list<string> slugs that are unknown or no longer sold */
    public array $missing = [];

    /** @param array<string, int> $quantities slug => quantity */
    public function __construct(array $quantities)
    {
        $products = Product::active()->whereIn('slug', array_keys($quantities))->get()->keyBy('slug');
        $this->lines = collect();

        foreach ($quantities as $slug => $qty) {
            $product = $products->get($slug);
            if (! $product) {
                $this->missing[] = (string) $slug;

                continue;
            }
            $qty = max(1, min((int) $qty, (int) config('shop.max_per_line')));
            $unit = (float) $product->current_price;
            $this->lines->push([
                'product' => $product,
                'quantity' => $qty,
                'unit_price' => $unit,
                'original_price' => (float) $product->price,
                'discount_percent' => $product->sale_discount ? (float) $product->sale_discount : null,
                'line_total' => round($unit * $qty, 2),
            ]);
        }

        $this->subtotal = round($this->lines->sum('line_total'), 2);
        $this->discount = round($this->lines->sum(fn ($l) => ($l['original_price'] - $l['unit_price']) * $l['quantity']), 2);
        $this->shipping = $this->lines->isEmpty() || $this->subtotal >= config('shop.free_shipping_over') ? 0.0 : (float) config('shop.shipping_flat');
        $this->total = round($this->subtotal + $this->shipping, 2);
    }

    /**
     * Decodes the browser cart: JSON {"slug": qty, …} or a list of slugs where repeats mean quantity.
     *
     * @return array<string, int>
     */
    public static function parse(?string $json): array
    {
        $data = json_decode((string) $json, true);
        if (! is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $key => $value) {
            [$slug, $qty] = is_string($key) ? [$key, $value] : [$value, 1];
            if (! is_string($slug) || $slug === '' || ! is_numeric($qty)) {
                continue;
            }
            $out[$slug] = ($out[$slug] ?? 0) + max(0, (int) $qty);
        }

        return array_filter($out, fn ($q) => $q > 0);
    }
}
