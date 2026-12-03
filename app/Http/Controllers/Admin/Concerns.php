<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Str;

/** Small helpers shared by the CMS controllers. */
trait Concerns
{
    /** "a, b ,a" → ['a', 'b']  (tag-style inputs post a comma separated string). */
    protected function splitList(?string $value, int $max = 8): array
    {
        return collect(explode(',', (string) $value))->map(fn ($v) => trim($v))->filter()
            ->unique(fn ($v) => Str::lower($v))->take($max)->values()->all();
    }

    /** A unique slug for $model: the typed slug if any, otherwise built from $title. */
    protected function uniqueSlug(string $modelClass, ?string $typed, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($typed ?: $title) ?: 'item';
        $slug = $base;
        $n = 2;
        while ($modelClass::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** Moves $model one place up/down in the `sort` order and re-numbers everything cleanly. */
    protected function reorder($model, string $dir): void
    {
        $class = $model::class;
        $ids = $class::ordered()->pluck('id')->all();
        $i = array_search($model->id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        foreach ($ids as $pos => $id) {
            $class::whereKey($id)->update(['sort' => $pos]);
        }
    }
}
