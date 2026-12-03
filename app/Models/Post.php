<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Post extends Model
{
    protected $fillable = ['slug', 'title', 'published_at', 'image', 'tags', 'excerpt', 'body', 'is_published'];

    protected function casts(): array
    {
        return ['published_at' => 'date', 'tags' => 'array', 'is_published' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Visible on the public site: switched on and not dated in the future. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->whereDate('published_at', '<=', now()->toDateString());
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('published_at')->orderByDesc('id');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $q : $q->where(function (Builder $w) use ($term) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('tags', 'like', $like);
        });
    }

    public function scopeTagged(Builder $q, ?string $tag): Builder
    {
        return $tag ? $q->whereJsonContains('tags', $tag) : $q;
    }

    public function readingMinutes(): int
    {
        return max(1, (int) round(str_word_count(strip_tags($this->body)) / 200));
    }

    /** Other posts, ranked by number of shared tags, then newest. */
    public function similar(int $limit = 3): Collection
    {
        return static::published()->where('id', '!=', $this->id)->latestFirst()->get()
            ->sortByDesc(fn (Post $p) => count(array_intersect($p->tags, $this->tags)))
            ->values()->take($limit);
    }

    public function newer(): ?self
    {
        return static::published()->where('published_at', '>', $this->published_at)->orderBy('published_at')->orderBy('id')->first();
    }

    public function older(): ?self
    {
        return static::published()->where('published_at', '<', $this->published_at)->latestFirst()->first();
    }
}
