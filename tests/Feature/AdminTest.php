<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\HeroSlide;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_guests_are_sent_to_the_login_page_and_non_admins_are_blocked(): void
    {
        foreach (['admin.dashboard', 'admin.products.index', 'admin.posts.index', 'admin.messages.index', 'admin.settings.edit'] as $route) {
            $this->get(route($route))->assertRedirect(route('admin.login'));
        }
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_sign_in_and_out_and_bad_credentials_are_rejected(): void
    {
        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_a_non_admin_cannot_sign_in_to_the_admin(): void
    {
        $user = User::factory()->create();
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_and_every_list_page_render(): void
    {
        ContactMessage::create(['name' => 'Ada', 'email' => 'ada@example.com', 'message' => 'Hello there']);
        NewsletterSubscriber::create(['email' => 'fan@example.com']);

        $this->actingAs($this->admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Welcome back')->assertSee('Last 14 days');
        foreach (['admin.products.index', 'admin.products.create', 'admin.posts.index', 'admin.posts.create', 'admin.slides.index', 'admin.slides.create',
            'admin.messages.index', 'admin.subscribers.index', 'admin.settings.edit'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.products.edit', Product::first()))->assertOk()->assertSee('Edit product');
        $this->get(route('admin.posts.edit', Post::first()))->assertOk()->assertSee('data-editor', false);
        $this->get(route('admin.slides.edit', HeroSlide::first()))->assertOk();
    }

    public function test_product_crud_with_image_upload(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $this->post(route('admin.products.store'), [
            'name' => 'Test Yak Chew', 'price' => '12.50', 'compare_price' => '15', 'new_categories' => 'Dogs, Chews ,dogs',
            'is_active' => '1', 'featured' => '1', 'image' => UploadedFile::fake()->image('chew.jpg', 600, 600),
        ])->assertRedirect();

        $p = Product::where('name', 'Test Yak Chew')->firstOrFail();
        $this->assertSame('test-yak-chew', $p->slug);
        $this->assertSame(['Dogs', 'Chews'], $p->categories);          // trimmed and de-duplicated
        $this->assertTrue($p->on_sale && $p->featured && $p->is_active);
        $this->assertStringStartsWith('storage/uploads/products/', $p->image);
        Storage::disk('public')->assertExists(substr($p->image, 8));

        $this->get(route('shop'))->assertSee('Test Yak Chew');
        $this->get(route('home'))->assertSee('Test Yak Chew');

        $old = $p->image;
        $this->put(route('admin.products.update', $p), ['name' => 'Renamed Chew', 'slug' => 'renamed', 'price' => '20', 'new_categories' => 'Dogs', 'image' => UploadedFile::fake()->image('new.png')])->assertRedirect();
        $p->refresh();
        $this->assertSame('renamed', $p->slug);
        $this->assertFalse($p->is_active);                               // unchecked switch = off
        Storage::disk('public')->assertMissing(substr($old, 8));          // replaced file is cleaned up
        $this->get(route('shop'))->assertDontSee('Renamed Chew');         // hidden products never reach the shop

        $this->delete(route('admin.products.destroy', $p))->assertRedirect(route('admin.products.index'));
        $this->assertModelMissing($p);
        Storage::disk('public')->assertMissing(substr($p->image, 8));
    }

    public function test_product_validation_and_unique_slugs(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.products.store'), ['name' => '', 'price' => '-1', 'new_categories' => ''])->assertSessionHasErrors(['name', 'price', 'category_ids']);
        $this->post(route('admin.products.store'), ['name' => 'X', 'price' => '10', 'compare_price' => '5', 'new_categories' => 'A'])->assertSessionHasErrors('compare_price');
        $this->post(route('admin.products.store'), ['name' => 'Y', 'price' => '10', 'new_categories' => 'A', 'image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])->assertSessionHasErrors('image');

        $this->post(route('admin.products.store'), ['name' => 'Twin', 'price' => '1', 'new_categories' => 'A', 'is_active' => 1]);
        $this->post(route('admin.products.store'), ['name' => 'Twin', 'price' => '1', 'new_categories' => 'A', 'is_active' => 1]);
        $this->assertEqualsCanonicalizing(['twin', 'twin-2'], Product::where('name', 'Twin')->pluck('slug')->all());
    }

    public function test_toggles_and_reordering(): void
    {
        $this->actingAs($this->admin);
        $p = Product::where('slug', 'tug-toy')->first();
        $this->patchJson(route('admin.products.toggle', $p), ['field' => 'is_active'])->assertOk()->assertJson(['value' => false]);
        $this->get(route('shop'))->assertDontSee('id="tug-toy"', false);
        $this->patchJson(route('admin.products.toggle', $p), ['field' => 'bogus'])->assertStatus(422);

        $first = Product::ordered()->first();
        $second = Product::ordered()->skip(1)->first();
        $this->post(route('admin.products.move', $second), ['dir' => 'up'])->assertRedirect();
        $this->assertSame($second->id, Product::ordered()->first()->id);
        $this->assertNotSame($first->id, Product::ordered()->first()->id);
    }

    public function test_post_lifecycle_drafts_scheduling_and_sanitising(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.posts.store'), [
            'title' => 'Draft Story', 'published_at' => now()->toDateString(), 'tags' => 'Dogs,News', 'excerpt' => 'Short summary.',
            'body' => '<h2 onclick="x()">Hi</h2><script>alert(1)</script><p style="color:red">Text <a href="javascript:alert(1)">bad</a> <a href="https://example.com">good</a> <b>bold</b></p><iframe src="x"></iframe>',
        ])->assertRedirect();

        $post = Post::where('slug', 'draft-story')->firstOrFail();
        $this->assertFalse($post->is_published);
        $this->assertStringNotContainsString('script', $post->body);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->assertStringNotContainsString('javascript:', $post->body);
        $this->assertStringNotContainsString('iframe', $post->body);
        $this->assertStringContainsString('<strong>bold</strong>', $post->body);
        $this->assertStringContainsString('href="https://example.com"', $post->body);

        // drafts are invisible to the public, but the admin can preview them
        auth()->logout();
        $this->get(route('blog.index'))->assertDontSee('Draft Story');
        $this->get(route('blog.show', $post))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.posts.preview', $post))->assertOk()->assertSee('This post is a draft');

        $this->patchJson(route('admin.posts.toggle', $post))->assertOk()->assertJson(['value' => true]);
        auth()->logout();
        $this->get(route('blog.show', $post))->assertOk()->assertSee('Draft Story');
        $this->get(route('home'))->assertSee('Draft Story');

        // scheduled for the future = still hidden
        $this->actingAs($this->admin)->put(route('admin.posts.update', $post), [
            'title' => 'Draft Story', 'published_at' => now()->addWeek()->toDateString(), 'tags' => 'Dogs', 'excerpt' => 'x', 'body' => '<p>Body</p>', 'is_published' => '1',
        ])->assertRedirect();
        auth()->logout();
        $this->get(route('blog.show', $post->fresh()))->assertNotFound();
    }

    public function test_post_requires_real_body_text(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), ['title' => 'T', 'published_at' => '2026-01-01', 'tags' => 'A', 'excerpt' => 'x', 'body' => '<p><br></p>'])->assertSessionHasErrors('body');
    }

    public function test_hero_slides_drive_the_home_page(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);
        $this->post(route('admin.slides.store'), ['title' => 'Winter Sale', 'text' => 'Save big', 'button_label' => 'Go', 'button_url' => '/shop?sort=price', 'image' => UploadedFile::fake()->image('s.jpg', 1600, 700), 'is_active' => 1])->assertRedirect();
        $slide = HeroSlide::where('title', 'Winter Sale')->firstOrFail();
        $this->get(route('home'))->assertSee('Winter Sale')->assertSee(url('/shop?sort=price'), false);

        $this->patchJson(route('admin.slides.toggle', $slide))->assertOk();
        $this->get(route('home'))->assertDontSee('Winter Sale');

        $this->post(route('admin.slides.store'), ['title' => 'No image'])->assertSessionHasErrors('image');
        $this->post(route('admin.slides.store'), ['title' => 'Bad link', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)', 'image' => UploadedFile::fake()->image('s.jpg')])->assertSessionHasErrors('button_url');
    }

    public function test_messages_inbox_marks_read_and_deletes(): void
    {
        $m = ContactMessage::create(['name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Hi', 'message' => 'Hello <b>there</b>']);
        $this->actingAs($this->admin);

        $this->get(route('admin.messages.index'))->assertSee('Unread (1)');
        $this->get(route('admin.messages.show', $m))->assertOk()->assertSee('Hello &lt;b&gt;there&lt;/b&gt;', false)->assertSee('mailto:ada@example.com', false);
        $this->assertNotNull($m->fresh()->read_at);

        $this->patch(route('admin.messages.toggle-read', $m))->assertRedirect();
        $this->assertNull($m->fresh()->read_at);
        $this->post(route('admin.messages.read-all'))->assertRedirect();
        $this->assertNotNull($m->fresh()->read_at);

        $this->delete(route('admin.messages.destroy', $m))->assertRedirect(route('admin.messages.index'));
        $this->assertModelMissing($m);
    }

    public function test_subscribers_list_and_csv_export(): void
    {
        NewsletterSubscriber::create(['email' => 'a@example.com']);
        NewsletterSubscriber::create(['email' => '=cmd@example.com']);
        $this->actingAs($this->admin);

        $this->get(route('admin.subscribers.index', ['q' => 'a@']))->assertOk()->assertSee('a@example.com');
        $csv = $this->get(route('admin.subscribers.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("email,subscribed_at", $csv);
        $this->assertStringContainsString("a@example.com", $csv);
        $this->assertStringContainsString("'=cmd@example.com", $csv);     // spreadsheet formula injection neutralised
    }

    public function test_settings_update_the_public_website(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'phone' => '+977 980-1234567', 'email' => 'hello@example.org', 'address' => '1 Test Road', 'hours' => 'Daily 9-5',
            'whatsapp' => '+977 980 1234567', 'facebook' => 'https://facebook.com/churpaw', 'instagram' => '', 'twitter' => '', 'pinterest' => '',
        ])->assertRedirect();

        auth()->logout();
        $home = $this->get(route('home'));
        $home->assertSee('+977 980-1234567')->assertSee('hello@example.org')->assertSee('https://wa.me/9779801234567', false)
            ->assertSee('https://facebook.com/churpaw', false)->assertDontSee('aria-label="Pinterest"', false);
        $this->get(route('contact'))->assertSee('1 Test Road')->assertSee('Daily 9-5');
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), ['phone' => '', 'email' => 'no', 'address' => '', 'whatsapp' => 'abc', 'facebook' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['phone', 'email', 'address', 'whatsapp', 'facebook']);
        $this->assertSame('support@churpaw.com', Setting::get('email'));
    }

    public function test_html_sanitizer_keeps_formatting_and_drops_the_rest(): void
    {
        $out = HtmlSanitizer::clean('<div>One</div><h1>Title</h1><ul><li><i>it</i></li></ul><p>&nbsp;</p><img src=x onerror=alert(1)><a href="/about">in</a>');
        $this->assertStringContainsString('<p>One</p>', $out);
        $this->assertStringContainsString('<h2>Title</h2>', $out);
        $this->assertStringContainsString('<li><em>it</em></li>', $out);
        $this->assertStringContainsString('<a href="/about">in</a>', $out);
        $this->assertStringNotContainsString('<img', $out);
        $this->assertStringNotContainsString('<p></p>', $out);
    }
}
