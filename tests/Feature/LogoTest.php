<?php

namespace Tests\Feature;

use App\Models\PageContent;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function save(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->put(route('admin.appearance.update'), array_merge(['font_main' => 'outfit', 'font_accent' => 'cormorant-garamond'], $extra));
    }

    private function png(string $name = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 600, 160);
    }

    /** The <a class="logo …"> element of the header. */
    private function headerLogo(string $html): string
    {
        preg_match('~<a class="logo[^"]*"[^>]*>.*?</a>~s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_without_a_logo_image_the_site_name_is_shown_as_text(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $logo = $this->headerLogo($html);
        $this->assertStringContainsString('CHURPAW', $logo);
        $this->assertStringNotContainsString('<img', $logo);
        $this->assertStringContainsString('aria-label="Churpaw home"', $logo);
    }

    public function test_an_uploaded_logo_replaces_the_text_in_the_header_and_footer_with_the_text_as_alt(): void
    {
        $this->admin()->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png()])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $path = Setting::get('logo');
        $this->assertStringStartsWith('storage/uploads/logo/', $path);
        Storage::disk('public')->assertExists(substr($path, strlen('storage/')));

        foreach ([route('home'), route('shop'), route('product.show', \App\Models\Product::first()), route('cart')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $logo = $this->headerLogo($html);
            $this->assertStringContainsString('logo-img', $logo, $url);
            $this->assertStringContainsString('<img src="'.asset($path).'" alt="CHURPAW"', $logo, $url);
            $this->assertStringNotContainsString('>CHURPAW<', $logo, $url);                     // the text is no longer drawn
            $this->assertMatchesRegularExpression('~<div class="logo big logo-img">\s*<img src="'.preg_quote(asset($path), '~').'" alt="CHURPAW"~', $html, $url);
        }
    }

    public function test_the_navbar_text_becomes_the_alternative_text(): void
    {
        $this->admin()->put(route('admin.pages.update', 'home'), [], ['Accept' => 'application/json']);   // (no-op; keeps the session)
        $this->postJson(route('admin.pages.update', 'home'), ['changes' => json_encode(['site.logo' => ['value' => 'Churpaw Foods', 'type' => 'text']]), 'reset' => '[]', 'image_keys' => '[]'])->assertOk();
        $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png()]);

        $this->assertStringContainsString('alt="Churpaw Foods"', $this->headerLogo($this->get(route('home'))->getContent()));
    }

    public function test_the_logo_text_field_changes_the_text_and_the_alt_and_default_text_is_restored(): void
    {
        $this->admin();
        $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png(), 'logo_text' => 'Paws & Co <b>']);
        $this->assertSame('Paws & Co', PageContent::map()['site.logo']);                            // tags stripped
        $this->assertStringContainsString('alt="Paws &amp; Co"', $this->headerLogo($this->get(route('home'))->getContent()));

        $this->save(['remove_image' => 1, 'logo_text' => 'Paws & Co'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Paws &amp; Co', $this->headerLogo($this->get(route('home'))->getContent()));   // text logo shows the same words

        $this->save(['logo_text' => 'CHURPAW'])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('site.logo', PageContent::map());
        $this->save(['logo_text' => ''])->assertSessionHasNoErrors();
        $this->assertStringContainsString('CHURPAW', $this->headerLogo($this->get(route('home'))->getContent()));
    }

    public function test_alt_text_is_escaped(): void
    {
        PageContent::updateOrCreate(['key' => 'site.logo'], ['value' => 'A "quoted" <name>']);
        PageContent::flush();
        Setting::put(['logo' => 'storage/uploads/logo/x.png']);
        $logo = $this->headerLogo($this->get(route('home'))->getContent());
        $this->assertStringContainsString('alt="A &quot;quoted&quot; &lt;name&gt;"', $logo);
        $this->assertStringNotContainsString('<name>', $logo);
    }

    public function test_replacing_or_removing_the_logo_deletes_the_old_file(): void
    {
        $this->admin();
        $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png('a.png')]);
        $first = Setting::get('logo');
        $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png('b.png')]);
        $second = Setting::get('logo');
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing(substr($first, strlen('storage/')));
        Storage::disk('public')->assertExists(substr($second, strlen('storage/')));

        $this->save(['remove_image' => 1])->assertSessionHasNoErrors();
        $this->assertSame('', Setting::get('logo'));
        Storage::disk('public')->assertMissing(substr($second, strlen('storage/')));
        $this->assertStringNotContainsString('<img', $this->headerLogo($this->get(route('home'))->getContent()));
    }

    public function test_saving_fonts_alone_keeps_the_logo(): void
    {
        $this->admin()->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png()]);
        $logo = Setting::get('logo');
        $this->save(['font_main' => 'inter'])->assertSessionHasNoErrors();
        $this->assertSame($logo, Setting::get('logo'));
        $this->assertSame('inter', Setting::get('font_main'));
    }

    public function test_only_safe_images_are_accepted(): void
    {
        $this->admin();
        foreach ([
            UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'),
            UploadedFile::fake()->create('logo.php', 4, 'application/x-php'),
            UploadedFile::fake()->create('logo.html', 4, 'text/html'),
            UploadedFile::fake()->create('logo.pdf', 4, 'application/pdf'),
            UploadedFile::fake()->create('big.png', 3000, 'image/png'),
        ] as $file) {
            $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $file])->assertSessionHasErrors('logo');
        }
        $this->assertSame('', Setting::get('logo'));
        $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo_text' => str_repeat('x', 61)])->assertSessionHasErrors('logo_text');
    }

    public function test_only_admins_can_change_the_logo(): void
    {
        $this->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png()])->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->post(route('admin.appearance.update'), ['_method' => 'PUT', 'font_main' => 'outfit', 'font_accent' => 'cormorant-garamond', 'logo' => $this->png()])->assertForbidden();
        $this->assertSame('', Setting::get('logo'));
    }

    public function test_the_appearance_screen_shows_the_logo_field_and_current_logo(): void
    {
        $res = $this->admin()->get(route('admin.appearance.edit'))->assertOk()->assertSee('Logo image')->assertSee('alternative text')->assertSee('enctype="multipart/form-data"', false);
        $this->assertStringContainsString('name="logo_text" value="CHURPAW"', $res->getContent());

        Setting::put(['logo' => 'storage/uploads/logo/mine.png']);
        $this->get(route('admin.appearance.edit'))->assertSee('storage/uploads/logo/mine.png', false)->assertSee('Remove this image');
    }

    public function test_the_page_editor_points_to_appearance_when_a_logo_image_is_set(): void
    {
        $this->admin()->get(route('admin.pages.edit', 'home'))->assertSee('data-cms="site.logo"', false)->assertDontSee('Change logo');
        Setting::put(['logo' => 'storage/uploads/logo/mine.png']);
        $this->get(route('admin.pages.edit', 'home'))->assertSee('Change logo');
    }
}
