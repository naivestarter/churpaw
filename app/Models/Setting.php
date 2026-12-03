<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Site-wide key/value settings edited from Admin → Settings (contact details, social links, WhatsApp). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function defaults(): array
    {
        return [
            'phone' => '+1 (234) 567-890',
            'email' => 'support@churpaw.com',
            'address' => '123 Luxury Lane, Petville, PV 45678',
            'hours' => 'Monday – Friday, 9:00 AM – 6:00 PM',
            'whatsapp' => (string) env('WHATSAPP_NUMBER', '12345678900'),
            'facebook' => '',
            'twitter' => '',
            'instagram' => '',
            'pinterest' => '',
            'logo' => '',                                   // path of the uploaded logo image; empty = show the logo text
            'font_main' => config('fonts.defaults.main'),
            'font_accent' => config('fonts.defaults.accent'),
        ];
    }

    /** All settings, saved values over defaults (cached; cleared on save). */
    public static function map(): array
    {
        $saved = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());

        return array_merge(static::defaults(), array_filter($saved, fn ($v) => $v !== null));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::map()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach (array_intersect_key($values, static::defaults()) as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }
        Cache::forget('settings');
    }
}
