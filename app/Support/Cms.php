<?php

namespace App\Support;

use App\Models\PageContent;

/** Read side of the page editor: template defaults are overridden by whatever is stored in `page_contents`. */
class Cms
{
    // Editing state lives on the current request (never in static properties), so it cannot leak into other requests.

    public static function editing(): bool
    {
        return (bool) request()->attributes->get('cms.editing', false);
    }

    public static function enableEditing(string $page): void
    {
        request()->attributes->set('cms.editing', true);
        request()->attributes->set('cms.page', $page);
    }

    public static function page(): ?string
    {
        return request()->attributes->get('cms.page');
    }

    /** Stored value, or null when the template default applies. An empty string is a real value (text cleared on purpose). */
    public static function get(string $key): ?string
    {
        return PageContent::map()[$key] ?? null;
    }

    public static function visible(string $sectionKey): bool
    {
        return static::get($sectionKey.'.hidden') !== '1';
    }

    /** SEO fields (<title>, meta description) of a page, remembered so the editor can list them. */
    public static function meta(string $page, string $field, string $default): string
    {
        $key = "$page.meta.$field";
        if (static::editing()) {
            $meta = request()->attributes->get('cms.meta', []);
            $meta[$key] = ['label' => $field === 'title' ? 'Page title' : 'Search description', 'default' => $default];
            request()->attributes->set('cms.meta', $meta);
        }

        return static::get($key) ?? $default;
    }

    /** @return array<int, array{key: string, label: string, value: string, default: string}> */
    public static function metaFields(): array
    {
        $out = [];
        foreach (request()->attributes->get('cms.meta', []) as $key => $m) {
            $out[] = ['key' => $key, 'label' => $m['label'], 'default' => $m['default'], 'value' => static::get($key) ?? $m['default']];
        }

        return $out;
    }

    /** Largest upload the server will accept, in bytes (smaller of upload_max_filesize and post_max_size). */
    public static function maxUploadBytes(): int
    {
        $limits = array_filter([
            ini_parse_quantity((string) ini_get('upload_max_filesize')),
            ini_parse_quantity((string) ini_get('post_max_size')),
        ]);

        return min($limits ?: [2 * 1024 * 1024]);
    }
}
