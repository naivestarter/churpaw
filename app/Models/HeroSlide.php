<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $fillable = ['title', 'text', 'button_label', 'button_url', 'image', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort')->orderBy('id');
    }

    /** Buttons may point at a site path (/shop), a full URL, or be left empty. */
    public function buttonHref(): ?string
    {
        $url = trim((string) $this->button_url);

        return $url === '' ? null : (preg_match('~^(https?:)?//~i', $url) ? $url : url('/'.ltrim($url, '/')));
    }
}
