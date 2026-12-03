<?php

namespace Tests\Feature;

use App\Models\PageContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->admin()->create();
    }

    /** Sends the editor's save payload. */
    private function save(string $page = 'home', array $changes = [], array $reset = [], array $images = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->postJson(route('admin.pages.update', $page), [
            'changes' => json_encode((object) $changes),
            'reset' => json_encode($reset),
            'image_keys' => json_encode(array_keys($images)),
            'images' => array_values($images),
        ]);
    }

    public function test_only_admins_can_open_or_save_the_page_editor(): void
    {
        $this->get(route('admin.pages.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.pages.edit', 'home'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.pages.update', 'home'), [])->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.pages.edit', 'home'))->assertForbidden();
        $this->postJson(route('admin.pages.update', 'home'), [])->assertForbidden();
    }

    public function test_pages_screen_lists_home_about_and_contact(): void
    {
        $this->actingAs($this->admin)->get(route('admin.pages.index'))
            ->assertOk()->assertSee('Edit on page')->assertSee('Home')->assertSee('About')->assertSee('Contact');
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'nonexistent'))->assertNotFound();
    }

    public function test_editor_view_marks_fields_and_the_public_view_does_not(): void
    {
        foreach (['home', 'about', 'contact'] as $page) {
            $res = $this->actingAs($this->admin)->get(route('admin.pages.edit', $page))->assertOk();
            $res->assertSee('data-cms=', false)->assertSee('id="cms-dock"', false)->assertSee('assets/admin/editor.js', false)
                ->assertSee('noindex', false)->assertSee('cms-editing', false);
        }
        foreach (['home', 'about', 'contact'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('data-cms', false)->assertDontSee('cms-dock', false)->assertDontSee('editor.js', false);
        }
    }

    public function test_every_default_still_renders_without_any_saved_content(): void
    {
        $this->get(route('home'))->assertSee('Crafted with Love for Your Furry Friends')->assertSee('Made with &amp; Purpose', false)->assertSee('VOGUE');
        $this->get(route('about'))->assertSee('Churpi Dog Chew &amp; Its Ancient Roots', false)->assertSee('Clean &amp; Safe', false)->assertSee('FDA Approved');
        $this->get(route('contact'))->assertSee('Frequently Asked Questions')->assertSee('Send Us a Message')->assertSee('Visit Our Studio');
    }

    public function test_saved_text_headings_and_links_go_live(): void
    {
        $this->save('home', [
            'home.story.title' => ['value' => 'Hand-made for <b>happy</b> dogs & cats', 'type' => 'text'],
            'home.story.text' => ['value' => 'Made with <strong>care</strong> <script>alert(1)</script><a href="javascript:alert(1)">x</a>', 'type' => 'inline'],
            'home.story.cta1.url' => ['value' => '/shop', 'type' => 'text'],
            'home.story.cta1' => ['value' => 'Meet the team', 'type' => 'text'],
            'home.meta.title' => ['value' => 'Churpaw Dog Chews', 'type' => 'text'],
        ])->assertOk()->assertJsonPath('ok', true);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('Hand-made for happy dogs &amp; cats', $html);   // tags stripped from plain text
        $this->assertStringContainsString('Made with <strong>care</strong>', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertMatchesRegularExpression('~<a href="/shop" class="btn"><span>Meet the team</span></a>~', $html);
        $this->assertStringContainsString('<title>Churpaw Dog Chews | Churpaw</title>', $html);
        $this->assertStringNotContainsString('Crafted with Love for Your Furry Friends', $html);
    }

    public function test_inline_fields_flatten_blocks_and_rich_fields_keep_paragraphs(): void
    {
        $this->save('about', [
            'about.benefits.1.text' => ['value' => '<p>One</p><p>Two</p><h2>Big</h2>', 'type' => 'inline'],
            'about.heritage.lead1' => ['value' => '<p>First</p><p>Second <em>bit</em></p><iframe src="x"></iframe>', 'type' => 'rich'],
        ])->assertOk();

        $map = PageContent::map();
        $this->assertSame('One<br>TwoBig', $map['about.benefits.1.text']);
        $this->assertSame('<p>First</p><p>Second <em>bit</em></p>', $map['about.heritage.lead1']);
    }

    public function test_urls_are_normalised_and_never_executable(): void
    {
        $this->save('home', [
            'home.a.url' => ['value' => 'example.com/page', 'type' => 'text'],
            'home.b.url' => ['value' => 'hi@example.com', 'type' => 'text'],
            'home.c.url' => ['value' => 'javascript:alert(1)', 'type' => 'text'],
            'home.d.url' => ['value' => '#faq', 'type' => 'text'],
        ])->assertOk();
        $map = PageContent::map();
        $this->assertSame('https://example.com/page', $map['home.a.url']);
        $this->assertSame('mailto:hi@example.com', $map['home.b.url']);
        $this->assertStringStartsWith('https://', $map['home.c.url']);   // never a bare javascript: scheme
        $this->assertSame('#faq', $map['home.d.url']);
    }

    public function test_text_can_be_cleared_on_purpose_and_reset_restores_the_default(): void
    {
        $this->save('home', ['home.why.sub' => ['value' => '', 'type' => 'inline']])->assertOk();
        $this->assertSame('', PageContent::map()['home.why.sub']);
        $this->get(route('home'))->assertDontSee('We create thoughtful, high-quality essentials');

        $this->save('home', [], ['home.why.sub'])->assertOk();
        $this->assertArrayNotHasKey('home.why.sub', PageContent::map());
        $this->get(route('home'))->assertSee('We create thoughtful, high-quality essentials');
    }

    public function test_sections_can_be_hidden_and_shown(): void
    {
        $this->save('home', ['home.press.hidden' => ['value' => '1', 'type' => 'text']])->assertOk();
        $this->get(route('home'))->assertDontSee('VOGUE');
        // still visible (dimmed) to the editor so it can be brought back
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'home'))->assertSee('VOGUE')->assertSee('is-hidden', false);

        $this->save('home', [], ['home.press.hidden'])->assertOk();
        $this->get(route('home'))->assertSee('VOGUE');
    }

    public function test_certifications_hide_per_page_but_share_their_text(): void
    {
        $this->save('about', ['about.certs.hidden' => ['value' => '1', 'type' => 'text'], 'certs.title' => ['value' => 'Our Seals', 'type' => 'text']])->assertOk();
        $this->get(route('about'))->assertDontSee('Our Seals');
        $this->get(route('home'))->assertSee('Our Seals');
    }

    public function test_image_upload_replaces_old_file_and_reset_removes_it(): void
    {
        Storage::fake('public');

        $this->save('home', ['home.story.image1.alt' => ['value' => 'A happy puppy', 'type' => 'text']], [], ['home.story.image1' => UploadedFile::fake()->image('a.jpg', 800, 600)])->assertOk();
        $first = PageContent::map()['home.story.image1'];
        $this->assertStringStartsWith('storage/uploads/pages/', $first);
        Storage::disk('public')->assertExists(substr($first, strlen('storage/')));
        $this->get(route('home'))->assertSee($first, false)->assertSee('alt="A happy puppy"', false);

        $this->save('home', [], [], ['home.story.image1' => UploadedFile::fake()->image('b.png', 400, 400)])->assertOk();
        $second = PageContent::map()['home.story.image1'];
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing(substr($first, strlen('storage/')));
        Storage::disk('public')->assertExists(substr($second, strlen('storage/')));

        $this->save('home', [], ['home.story.image1', 'home.story.image1.alt'])->assertOk();
        Storage::disk('public')->assertMissing(substr($second, strlen('storage/')));
        $this->get(route('home'))->assertSee('img/story-1.jpg', false)->assertDontSee('A happy puppy');
    }

    public function test_upload_rules_reject_non_images_svg_and_mismatched_keys(): void
    {
        Storage::fake('public');
        $this->save('home', [], [], ['home.story.image1' => UploadedFile::fake()->create('x.svg', 3, 'image/svg+xml')])->assertStatus(422);
        $this->save('home', [], [], ['home.story.image1' => UploadedFile::fake()->create('x.php', 3, 'application/x-php')])->assertStatus(422);
        $this->save('home', [], [], ['home.story.image1' => UploadedFile::fake()->create('big.jpg', intdiv(\App\Support\Cms::maxUploadBytes(), 1024) + 100, 'image/jpeg')])->assertStatus(422);
        $this->assertSame([], PageContent::map());

        $this->actingAs($this->admin)->postJson(route('admin.pages.update', 'home'), [
            'changes' => '{}', 'reset' => '[]', 'image_keys' => '[]', 'images' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertStatus(422);   // a file with no key
    }

    public function test_unknown_keys_and_pages_are_rejected(): void
    {
        $this->save('home', ['evil.key' => ['value' => 'x', 'type' => 'text']])->assertStatus(422);
        $this->save('home', ['home..bad' => ['value' => 'x', 'type' => 'text']])->assertStatus(422);
        $this->save('home', [], ['../../etc/passwd'])->assertStatus(422);
        $this->save('nonexistent', ['home.x' => ['value' => 'x', 'type' => 'text']])->assertNotFound();
        $this->assertSame([], PageContent::map());
    }

    public function test_restoring_a_page_clears_only_that_page(): void
    {
        $this->save('home', ['home.story.title' => ['value' => 'Changed', 'type' => 'text'], 'site.copyright' => ['value' => 'Mine', 'type' => 'text']])->assertOk();
        $this->save('about', ['about.intro.title' => ['value' => 'Changed too', 'type' => 'text']])->assertOk();

        $this->actingAs($this->admin)->delete(route('admin.pages.reset', 'home'))->assertRedirect();
        $map = PageContent::map();
        $this->assertArrayNotHasKey('home.story.title', $map);
        $this->assertSame('Mine', $map['site.copyright']);               // shared footer is left alone
        $this->assertSame('Changed too', $map['about.intro.title']);
    }

    public function test_seo_fields_and_footer_are_editable_from_any_page(): void
    {
        $this->save('contact', [
            'contact.meta.description' => ['value' => 'Talk to <b>us</b>', 'type' => 'text'],
            'site.perk.1.title' => ['value' => 'Same-day dispatch', 'type' => 'text'],
        ])->assertOk();

        $this->get(route('contact'))->assertSee('<meta name="description" content="Talk to us">', false)->assertSee('Same-day dispatch');
        $this->get(route('home'))->assertSee('Same-day dispatch');
    }
}
