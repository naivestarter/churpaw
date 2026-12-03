<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A shop grouping. type "category" is a kind of product (Pet Beds, Leashes & Collars); type "pet" is a kind of
 * pet (Dogs, Cats). Both filter the shop: /shop?cat={slug} and /shop?pet={slug}.
 */
class Category extends Model
{
    public const CATEGORY = 'category';
    public const PET = 'pet';

    protected $fillable = ['name', 'slug', 'type', 'image', 'is_featured', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function scopeOfType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort')->orderBy('name');
    }

    /** Active, and used by at least one product that is for sale: the only ones visitors should be sent to. */
    public function scopeShown(Builder $q): Builder
    {
        return $q->active()->whereHas('products', fn ($p) => $p->where('products.is_active', true));
    }

    public function getIsPetAttribute(): bool
    {
        return $this->type === self::PET;
    }

    /** The shop address that lists this group's products. */
    public function shopUrl(): string
    {
        return route('shop', [$this->is_pet ? 'pet' : 'cat' => $this->slug]);
    }

    /** Looks a group up by slug, then by name (so old links like ?cat=Pet%20Beds keep working). */
    public static function resolve(?string $value, ?string $type = null): ?self
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $q = static::query()->when($type, fn ($w) => $w->where('type', $type));

        return (clone $q)->where('slug', $value)->first() ?? (clone $q)->whereRaw('lower(name) = ?', [Str::lower($value)])->first();
    }

    /** Finds a group by name (any case) or creates it. */
    public static function findOrCreateByName(string $name, string $type): self
    {
        $name = trim($name);

        return static::where('type', $type)->whereRaw('lower(name) = ?', [Str::lower($name)])->first()
            ?? static::create(['name' => $name, 'type' => $type, 'slug' => static::uniqueSlug($name), 'sort' => (static::max('sort') ?? -1) + 1]);
    }

    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        for ($n = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
