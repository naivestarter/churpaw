<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'price', 'compare_price', 'image', 'featured', 'is_active', 'sort'];

    /** Categories and pet types are always needed with a product (cards, filters), so load them together. */
    protected $with = ['terms'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'compare_price' => 'float',
            'featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort')->orderBy('id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeFeatured(Builder $q): Builder
    {
        return $q->where('featured', true);
    }

    /** Case-insensitive match on name or category. */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $q : $q->where(function (Builder $w) use ($term) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $w->where('name', 'like', $like)->orWhereHas('terms', fn ($t) => $t->where('categories.name', 'like', $like));
        });
    }

    /** Products in one category or pet type (a Category model). */
    public function scopeInGroup(Builder $q, ?Category $group): Builder
    {
        return $group ? $q->whereHas('terms', fn ($t) => $t->where('categories.id', $group->id)) : $q;
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /** Names of this product's categories (kinds of product). */
    protected function categories(): Attribute
    {
        return Attribute::get(fn () => $this->terms->where('type', Category::CATEGORY)->where('is_active', true)->sortBy('sort')->pluck('name')->values()->all());
    }

    /** Names of the pet types this product is for. */
    protected function pets(): Attribute
    {
        return Attribute::get(fn () => $this->terms->where('type', Category::PET)->where('is_active', true)->sortBy('sort')->pluck('name')->values()->all());
    }

    /** Categories first, then pet types: the small label shown on cards and the product page. */
    protected function labels(): Attribute
    {
        return Attribute::get(fn () => array_merge($this->categories, $this->pets));
    }

    /** Largest discount (%) among ALL live sales containing this product; null when it is not in a live sale. */
    protected function saleDiscount(): Attribute
    {
        return Attribute::get(fn () => Sale::discountMap()[$this->id] ?? null);
    }

    /** What the customer pays: the regular price with the best live-sale discount applied. */
    protected function currentPrice(): Attribute
    {
        return Attribute::get(function () {
            $d = $this->sale_discount;

            return $d ? round($this->price * (1 - $d / 100), 2) : $this->price;
        });
    }

    /** The struck-through "was" price, or null when nothing is discounted. */
    protected function wasPrice(): Attribute
    {
        return Attribute::get(function () {
            if ($this->sale_discount) {
                return $this->price;
            }

            return $this->compare_price !== null && $this->compare_price > $this->price ? $this->compare_price : null;
        });
    }

    protected function onSale(): Attribute
    {
        return Attribute::get(fn () => $this->was_price !== null);
    }
}
