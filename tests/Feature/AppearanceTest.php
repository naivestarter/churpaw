<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function css(string $html): string
    {
        preg_match('~<style id="site-fonts">(.*?)</style>~s', $html, $m);

        return $m[1] ?? '';
    }

    /* ------------------------------------------------------------------ defaults */

    public function test_defaults_apply_when_nothing_is_saved(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertSame(":root{--sans:'Outfit', system-ui, sans-serif;--serif:'Cormorant Garamond', Georgia, serif}", $this->css($html));
        $this->assertStringContainsString('fonts/outfit-latin.woff2', $html);
        $this->assertStringContainsString('fonts/cormorant-garamond-latin.woff2', $html);
        $this->assertStringContainsString('rel="preload"', $html);
    }

    public function test_an_empty_or_stale_saved_value_falls_back_to_the_default(): void
    {
        Setting::put(['font_main' => '', 'font_accent' => 'a-font-that-was-removed']);
        $css = $this->css($this->get(route('about'))->getContent());
        $this->assertStringContainsString("--sans:'Outfit'", $css);
        $this->assertStringContainsString("--serif:'Cormorant Garamond'", $css);
    }

    /* ------------------------------------------------------------------ choosing fonts */

    public function test_a_valid_selection_saves_and_renders_the_matching_variables_and_preloads(): void
    {
        $this->get(route('home'))->assertOk();      // primes the settings cache with the defaults

        $this->admin()->put(route('admin.appearance.update'), ['font_main' => 'inter', 'font_accent' => 'playfair-display'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame('inter', Setting::get('font_main'));
        $this->assertSame('playfair-display', Setting::get('font_accent'));

        $html = $this->get(route('home'))->assertOk()->getContent();          // cache was invalidated on save
        $this->assertSame(":root{--sans:'Inter', system-ui, sans-serif;--serif:'Playfair Display', Georgia, serif}", $this->css($html));
        $this->assertStringContainsString('fonts/inter-latin.woff2', $html);
        $this->assertStringContainsString('fonts/playfair-display-latin.woff2', $html);
        $this->assertStringNotContainsString('fonts/outfit-latin.woff2', $html);
        $this->assertStringNotContainsString('fonts/cormorant-garamond-latin.woff2', $html);
    }

    public function test_every_curated_font_can_be_selected_and_rendered(): void
    {
        $this->admin();
        foreach (array_keys(config('fonts.main')) as $main) {
            foreach (array_keys(config('fonts.accent')) as $accent) {
                $this->put(route('admin.appearance.update'), ['font_main' => $main, 'font_accent' => $accent])->assertSessionHasNoErrors();
                $css = $this->css($this->get(route('contact'))->getContent());
                $this->assertStringContainsString(config("fonts.main.$main.stack"), $css);
                $this->assertStringContainsString(config("fonts.accent.$accent.stack"), $css);
            }
        }
    }

    public function test_the_editor_and_shop_pages_use_the_selected_fonts_too(): void
    {
        Setting::put(['font_main' => 'nunito', 'font_accent' => 'lora']);
        foreach ([route('shop'), route('cart'), route('blog.index')] as $url) {
            $this->assertStringContainsString("--sans:'Nunito'", $this->css($this->get($url)->getContent()));
        }
        $this->admin()->get(route('admin.pages.edit', 'home'))->assertSee("--serif:'Lora'", false);
    }

    /* ------------------------------------------------------------------ validation: curated list only */

    public function test_unknown_keys_are_rejected_and_nothing_changes(): void
    {
        $this->admin()->put(route('admin.appearance.update'), ['font_main' => 'inter', 'font_accent' => 'lora'])->assertSessionHasNoErrors();

        $this->put(route('admin.appearance.update'), ['font_main' => 'comic-sans', 'font_accent' => 'lora'])->assertSessionHasErrors('font_main');
        $this->put(route('admin.appearance.update'), ['font_main' => 'inter', 'font_accent' => 'papyrus'])->assertSessionHasErrors('font_accent');
        $this->assertSame('inter', Setting::get('font_main'));
        $this->assertSame('lora', Setting::get('font_accent'));
    }

    public function test_free_text_names_urls_and_css_are_never_accepted(): void
    {
        $this->admin();
        foreach (["Inter', sans-serif; } body { display:none } /*", 'https://evil.example/font.css', '//evil.example/x', '../../etc/passwd', "Outfit'", '<script>alert(1)</script>', 'Outfit, Arial', 'OUTFIT', ''] as $bad) {
            $this->put(route('admin.appearance.update'), ['font_main' => $bad, 'font_accent' => 'lora'])->assertSessionHasErrors('font_main');
            $this->put(route('admin.appearance.update'), ['font_main' => 'inter', 'font_accent' => $bad])->assertSessionHasErrors('font_accent');
        }
        $this->put(route('admin.appearance.update'), ['font_main' => ['inter'], 'font_accent' => 'lora'])->assertSessionHasErrors('font_main');
        $this->assertNull(\App\Models\Setting::query()->where('key', 'font_main')->value('value'));
        $this->assertStringNotContainsString('evil', $this->get(route('home'))->getContent());
    }

    public function test_a_font_from_the_wrong_list_is_rejected(): void
    {
        $this->admin()->put(route('admin.appearance.update'), ['font_main' => 'lora', 'font_accent' => 'inter'])->assertSessionHasErrors(['font_main', 'font_accent']);
    }

    public function test_both_fonts_are_required(): void
    {
        $this->admin()->put(route('admin.appearance.update'), ['font_main' => 'inter'])->assertSessionHasErrors('font_accent');
    }

    public function test_the_contact_settings_form_cannot_set_fonts_and_does_not_reset_them(): void
    {
        $this->admin()->put(route('admin.appearance.update'), ['font_main' => 'poppins', 'font_accent' => 'lora']);
        $this->put(route('admin.settings.update'), [
            'phone' => '+1 555', 'email' => 'a@b.co', 'address' => 'Somewhere', 'whatsapp' => '9771234567', 'font_main' => 'inter',
        ])->assertSessionHasNoErrors();
        $this->assertSame('poppins', Setting::get('font_main'));
    }

    /* ------------------------------------------------------------------ access + screen */

    public function test_only_admins_can_open_or_change_appearance(): void
    {
        $this->get(route('admin.appearance.edit'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.appearance.update'), ['font_main' => 'inter', 'font_accent' => 'lora'])->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.appearance.edit'))->assertForbidden();
        $this->put(route('admin.appearance.update'), ['font_main' => 'inter', 'font_accent' => 'lora'])->assertForbidden();
        $this->assertSame('outfit', Setting::get('font_main'));
    }

    public function test_the_screen_lists_every_curated_font_in_its_own_typeface_with_a_preview(): void
    {
        $this->admin()->get(route('admin.appearance.edit'))->assertOk()
            ->assertSee('Main font')->assertSee('Accent font')->assertSee('Preview')->assertSee('Site')
            ->assertSee('Body text, every heading, buttons, the menu and forms.')->assertSee('The CHURPAW logo');
        $html = $this->get(route('admin.appearance.edit'))->getContent();
        foreach (['main', 'accent'] as $role) {
            foreach (config("fonts.$role") as $key => $font) {
                $this->assertStringContainsString('<option value="'.$key.'" data-stack="'.e($font['stack']).'" style="font-family: '.e($font['stack']).'"', $html, $key);
            }
        }
        $this->assertStringContainsString('Outfit (default)', $html);
        $this->assertStringContainsString('Cormorant Garamond (default)', $html);
        $this->assertMatchesRegularExpression('~<option value="outfit"[^>]*selected~', $html);
        $this->assertStringContainsString('css/fonts.css', $html);
    }

    public function test_the_saved_choice_is_preselected_on_the_screen(): void
    {
        Setting::put(['font_main' => 'nunito', 'font_accent' => 'lora']);
        $html = $this->admin()->get(route('admin.appearance.edit'))->getContent();
        $this->assertMatchesRegularExpression('~<option value="nunito"[^>]*selected~', $html);
        $this->assertMatchesRegularExpression('~<option value="lora"[^>]*selected~', $html);
        $this->assertDoesNotMatchRegularExpression('~<option value="outfit"[^>]*selected~', $html);
    }

    /* ------------------------------------------------------------------ self-hosting */

    public function test_no_page_loads_fonts_from_google(): void
    {
        $pages = [route('home'), route('shop'), route('contact'), route('admin.login')];
        foreach ($pages as $url) {
            $html = $this->get($url)->getContent();
            $this->assertStringNotContainsString('fonts.googleapis.com', $html, $url);
            $this->assertStringNotContainsString('fonts.gstatic.com', $html, $url);
        }
        $this->admin()->get(route('admin.dashboard'))->assertDontSee('fonts.googleapis.com', false);
        $this->assertStringNotContainsString('googleapis', file_get_contents(public_path('css/fonts.css')));
    }

    public function test_every_curated_font_is_self_hosted_with_font_display_swap(): void
    {
        $css = file_get_contents(public_path('css/fonts.css'));
        foreach (['main', 'accent'] as $role) {
            foreach (config("fonts.$role") as $key => $font) {
                $this->assertFileExists(public_path('fonts/'.$font['preload']), "$key preload file");
                $this->assertStringContainsString("font-family:'{$font['label']}'", $css, "$key needs an @font-face");
                $this->assertStringContainsString("url(../fonts/{$font['preload']})", $css, "$key preload file is the one declared");
            }
        }
        preg_match_all('/@font-face\{[^}]*\}/', $css, $faces);
        $this->assertGreaterThanOrEqual(11, count($faces[0]));
        foreach ($faces[0] as $face) {
            $this->assertStringContainsString('font-display:swap', $face);
            $this->assertStringContainsString("format('woff2')", $face);
            preg_match('~url\(\.\./fonts/([^)]+)\)~', $face, $m);
            $this->assertFileExists(public_path('fonts/'.$m[1]));
            $this->assertStringStartsWith('wOF2', (string) file_get_contents(public_path('fonts/'.$m[1]), false, null, 0, 4), $m[1].' is a woff2 file');
        }
    }

    public function test_the_defaults_in_config_exist_in_the_lists(): void
    {
        $this->assertArrayHasKey(config('fonts.defaults.main'), config('fonts.main'));
        $this->assertArrayHasKey(config('fonts.defaults.accent'), config('fonts.accent'));
        $this->assertSame(['outfit', 'inter', 'nunito', 'poppins'], array_keys(config('fonts.main')));
        $this->assertSame(['cormorant-garamond', 'playfair-display', 'lora'], array_keys(config('fonts.accent')));
    }
}
