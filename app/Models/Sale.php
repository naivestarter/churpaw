<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

/**
 * A timed discount on a set of products.
 *
 * Several sales may be live at once. Two rules decide what shoppers see:
 *  - featured()        = the live sale that STARTED EARLIEST (ties: lowest id). It drives the homepage
 *                        sale block: countdown, products, "up to X%" and the Shop Now link.
 *  - discountMap()     = for every product, the LARGEST discount among ALL live sales that include it.
 *                        Shop, cart and product cards use this, so nobody sees less than they qualify for.
 */
class Sale extends Model
{
    protected $fillable = ['name', 'discount_percent', 'starts_at', 'ends_at', 'is_active'];

    /** Rows older than this are re-read from the database (the time window itself is always checked live). */
    private const CACHE_SECONDS = 60;
    private const CACHE_KEY = 'sales.candidates';

    protected function casts(): array
    {
        return [
            'discount_percent' => 'float',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flush());
        static::deleted(fn () => static::flush());
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('discount_percent');
    }

    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    /** live | scheduled | ended | off */
    public function getStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'off';
        }

        return $this->ends_at->lte(now()) ? 'ended' : ($this->starts_at->gt(now()) ? 'scheduled' : 'live');
    }

    /** Replaces the sale's products. $items = [product_id => override percent or null]. */
    public function syncProducts(array $items): void
    {
        $this->products()->sync(collect($items)->map(fn ($pct) => ['discount_percent' => $pct])->all());
        static::flush();
    }

    /** Discount a product gets from THIS sale: its override, else the sale default. */
    public function discountFor(Product $product): float
    {
        $override = $product->pivot->discount_percent ?? null;

        return (float) ($override ?? $this->discount_percent);
    }

    /** Biggest whole-number discount among this sale's visible products (null when it has none). */
    public function maxDiscount(): ?int
    {
        $products = $this->products->where('is_active', true);

        return $products->isEmpty() ? null : (int) floor($products->max(fn ($p) => $this->discountFor($p)));
    }

    /* ----------------------------------------------------------------- read side (cached ≤ 60 s) */

    /** Active, not-yet-ended sales as plain arrays. Cached briefly; the start/end window is checked at read time. */
    private static function candidates(): array
    {
        $bag = request()->attributes;
        if ($bag->has(self::CACHE_KEY)) {
            return $bag->get(self::CACHE_KEY);
        }

        $rows = Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => static::query()
            ->where('is_active', true)->where('ends_at', '>', now())
            ->with('products:id')->orderBy('starts_at')->orderBy('id')->get()
            ->map(fn (Sale $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'default' => $s->discount_percent,
                'starts' => $s->starts_at->getTimestamp(),
                'ends' => $s->ends_at->getTimestamp(),
                'items' => $s->products->mapWithKeys(fn ($p) => [$p->id => $p->pivot->discount_percent])->all(),
            ])->all());

        $bag->set(self::CACHE_KEY, $rows);

        return $rows;
    }

    /** Rows of the sales that are live right now, earliest start first (ties: lowest id). */
    private static function liveRows(): array
    {
        $t = now()->getTimestamp();
        $rows = array_filter(static::candidates(), fn ($r) => $r['starts'] <= $t && $r['ends'] > $t);
        usort($rows, fn ($a, $b) => [$a['starts'], $a['id']] <=> [$b['starts'], $b['id']]);

        return array_values($rows);
    }

    /** The live sale that started earliest (ties: lowest id); null when nothing is live. */
    public static function featured(): ?self
    {
        $row = static::liveRows()[0] ?? null;

        return $row ? static::with(['products' => fn ($q) => $q->orderBy('sort')->orderBy('id')])->find($row['id']) : null;
    }

    /** The live sale that gives a product its largest discount: ['id', 'name', 'percent', 'ends' (Carbon)], or null. */
    public static function bestFor(int $productId): ?array
    {
        $best = null;
        foreach (static::liveRows() as $row) {
            if (! array_key_exists($productId, $row['items'])) {
                continue;
            }
            $pct = (float) ($row['items'][$productId] ?? $row['default']);
            if ($best === null || $pct > $best['percent']) {   // earlier-started sale wins an exact tie
                $best = ['id' => $row['id'], 'name' => $row['name'], 'percent' => $pct, 'ends' => \Illuminate\Support\Carbon::createFromTimestamp($row['ends'])];
            }
        }

        return $best;
    }

    /** @return array<int, float> product id => largest discount % among all live sales that include it */
    public static function discountMap(): array
    {
        $map = [];
        foreach (static::liveRows() as $row) {
            foreach ($row['items'] as $productId => $override) {
                $pct = (float) ($override ?? $row['default']);
                $map[$productId] = max($map[$productId] ?? 0, $pct);
            }
        }

        return $map;
    }

    /** Ids of the products in one live sale, or in any live sale when $saleId is null. Null = that sale is not live. */
    public static function liveProductIds(?int $saleId = null): ?array
    {
        $rows = static::liveRows();
        if ($saleId !== null) {
            $rows = array_values(array_filter($rows, fn ($r) => $r['id'] === $saleId));
            if (! $rows) {
                return null;
            }
        }

        return array_values(array_unique(array_merge(...array_map(fn ($r) => array_keys($r['items']), $rows) ?: [[]])));
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        request()->attributes->remove(self::CACHE_KEY);
    }

    /* ----------------------------------------------------------------- admin warnings (never block saving) */

    /**
     * Friendly, non-blocking notes about how a sale relates to other active sales.
     *
     * @return list<string>
     */
    public static function warningsFor(CarbonInterface $start, CarbonInterface $end, ?int $ignoreId = null): array
    {
        $others = static::query()->where('is_active', true)->where('ends_at', '>', now())
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->orderBy('starts_at')->orderBy('id')->get();

        // date pickers only have minute precision, so up to 60 s of "overlap" counts as back-to-back
        $overlap = $others->filter(fn ($o) => $o->starts_at->lt($end->copy()->subSeconds(60)) && $o->ends_at->gt($start->copy()->addSeconds(60)));
        $warnings = [];

        foreach ($overlap as $o) {
            $earliest = $o->starts_at->lt($start) || ($o->starts_at->eq($start) && $ignoreId !== null && $o->id < $ignoreId);
            $warnings[] = sprintf(
                'Overlaps with “%s” (%s – %s). That is allowed: both can be live at once. %s Shoppers get the larger discount on products that are in both.',
                $o->name, $o->starts_at->format('j M, H:i'), $o->ends_at->format('j M, H:i'),
                $earliest ? 'The earlier-started sale (“'.$o->name.'”) drives the homepage countdown while they overlap.' : 'This sale would drive the homepage countdown while they overlap.'
            );
        }

        foreach ($others->diff($overlap) as $o) {
            if (abs($o->ends_at->diffInSeconds($start, false)) <= 60) {
                $warnings[] = sprintf('Back-to-back with “%s”: this sale starts right as that one ends. The homepage countdown switches over at that moment.', $o->name);
            } elseif (abs($o->starts_at->diffInSeconds($end, false)) <= 60) {
                $warnings[] = sprintf('Back-to-back with “%s”: that sale starts right as this one ends. The homepage countdown switches over at that moment.', $o->name);
            }
        }

        return $warnings;
    }
}
