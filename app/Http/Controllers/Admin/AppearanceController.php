<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageContent;
use App\Models\Setting;
use App\Support\ImageStore;
use App\Support\Fonts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Site → Appearance: pick the site's fonts from the curated list in config/fonts.php. */
class AppearanceController extends Controller
{
    public function edit()
    {
        return view('admin.appearance', ['logo' => Setting::get('logo'), 'logoText' => \App\Support\Cms::get('site.logo') ?? 'CHURPAW', 'selected' => Fonts::selected(), 'main' => config('fonts.main'), 'accent' => config('fonts.accent'), 'defaults' => config('fonts.defaults')]);
    }

    public function update(Request $request): RedirectResponse
    {
        // only keys from config/fonts.php are accepted: never a free-text font name or a URL
        $data = $request->validate([
            'font_main' => ['required', 'string', Rule::in(Fonts::keys('main'))],
            'font_accent' => ['required', 'string', Rule::in(Fonts::keys('accent'))],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,gif', 'max:2048'],     // no SVG: uploads are never executed or inlined
            'logo_text' => ['nullable', 'string', 'max:60'],
        ], [
            'logo.image' => 'Please choose a PNG, JPG, WebP or GIF image.',
            'logo.mimes' => 'Please choose a PNG, JPG, WebP or GIF image.',
            'logo.max' => 'The logo must be 2 MB or smaller.',
            'font_main.in' => 'Please choose one of the listed fonts.',
            'font_accent.in' => 'Please choose one of the listed fonts.',
        ]);

        $values = ['font_main' => $data['font_main'], 'font_accent' => $data['font_accent']];

        // logo image: replace, remove, or leave as it is
        $current = Setting::get('logo');
        if ($request->file('logo')) {
            ImageStore::forget($current);
            $values['logo'] = ImageStore::store($request->file('logo'), 'logo');
        } elseif ($request->boolean('remove_image')) {
            ImageStore::forget($current);
            $values['logo'] = '';
        }

        // the logo text doubles as the image's alternative text; it is the same value the page editor changes (site.logo)
        if ($request->has('logo_text')) {
            $text = trim(strip_tags((string) $request->input('logo_text')));
            if ($text === '' || $text === 'CHURPAW') {
                PageContent::restore(['site.logo']);
            } else {
                PageContent::updateOrCreate(['key' => 'site.logo'], ['value' => $text]);
                PageContent::flush();
            }
        }

        Setting::put($values);   // also clears the settings cache

        return back()->with('status', 'Appearance saved. It is live on your website.');
    }
}
