<?php

namespace App\Support;

use App\Models\Setting;

/** Resolves the fonts chosen in Admin → Appearance against the curated list in config/fonts.php. */
class Fonts
{
    /**
     * The selected main and accent font. An empty, missing or unknown saved value falls back to the default,
     * so a stale setting (for example a font removed from the config) can never break the page.
     *
     * @return array{main: array{key: string, label: string, stack: string, preload: string}, accent: array{key: string, label: string, stack: string, preload: string}}
     */
    public static function selected(): array
    {
        $settings = Setting::map();
        $out = [];
        foreach (['main' => 'font_main', 'accent' => 'font_accent'] as $role => $setting) {
            $list = config("fonts.$role");
            $key = $settings[$setting] ?? null;
            $key = is_string($key) && isset($list[$key]) ? $key : config("fonts.defaults.$role");
            $out[$role] = ['key' => $key] + $list[$key];
        }

        return $out;
    }

    /** The keys the settings may hold, for validation. */
    public static function keys(string $role): array
    {
        return array_keys(config("fonts.$role"));
    }
}
