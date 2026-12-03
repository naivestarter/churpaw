<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_main_pages_render(): void
    {
        foreach (['home' => 'Welcome to Churpaw', 'about' => 'Approved &amp; Certified Quality', 'shop' => 'Product Categories',
            'wishlist' => 'Your wishlist is empty', 'blog.index' => 'Recent Posts', 'contact' => 'Frequently Asked Questions'] as $route => $text) {
            $this->get(route($route))->assertOk()->assertSee($text, false);
        }
    }

    public function test_home_shows_certifications_featured_products_and_latest_posts(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('FDA Approved')->assertSee('DFTQC Food License')->assertSee('ISO 9001 Certified')
            ->assertSee('id="ceramic-bowl"', false)->assertDontSee('id="water-bottle"', false)
            ->assertSee('Hello world!');
    }

    public function test_menu_marks_current_page_and_lists_posts(): void
    {
        $this->assertMatchesRegularExpression('~href="'.preg_quote(route('shop'), '~').'"\s+aria-current="page"~', $this->get(route('shop'))->getContent());
        $this->assertDoesNotMatchRegularExpression('~href="'.preg_quote(route('about'), '~').'"\s+aria-current="page"~', $this->get(route('shop'))->getContent());
        $this->get(route('home'))->assertSee('href="'.route('blog.show', 'the-silent-language').'"', false);
    }

    public function test_shop_filters_searches_and_sorts_on_the_server(): void
    {
        $this->get(route('shop', ['cat' => 'Pet Bowls']))->assertSee('Showing all 1 result')->assertSee('id="ceramic-bowl"', false)->assertDontSee('id="alpine-sweater"', false);
        $this->get(route('shop', ['q' => 'sweater']))->assertSee('id="alpine-sweater"', false)->assertDontSee('id="ceramic-bowl"', false);
        $this->get(route('shop', ['q' => 'zzzz']))->assertSee('No products matched');

        $html = $this->get(route('shop', ['sort' => 'price']))->getContent();
        $this->assertLessThan(strpos($html, 'id="alpine-sweater"'), strpos($html, 'id="tug-toy"'), 'cheaper product should come first');
        $this->get(route('shop', ['sort' => 'bogus']))->assertSessionHasErrors('sort');
    }

    public function test_sale_products_show_old_and_new_price(): void
    {
        $this->get(route('shop'))->assertSee('<del>$49.00</del> $35.00', false);
    }

    public function test_blog_search_tag_filter_and_single_post(): void
    {
        $this->get(route('blog.index', ['q' => 'shed']))->assertSee('1 post for')->assertSee('The Seasonal Shed')->assertDontSee('Designing with Dogs</a></h3>', false);
        $this->get(route('blog.index', ['cat' => 'Dogs']))->assertSee('3 posts');
        $this->get(route('blog.index', ['q' => 'nothing-here']))->assertSee('No posts matched');

        $this->get(route('blog.show', 'the-seasonal-shed'))->assertOk()
            ->assertSee('Why it happens')->assertSee('Similar Posts')->assertSee('Recent Posts')
            ->assertSee('Newer post')->assertSee('Older post');
        $this->get('/blog/does-not-exist')->assertNotFound();
    }

    public function test_similar_posts_exclude_the_current_post_and_rank_by_shared_tags(): void
    {
        $post = \App\Models\Post::where('slug', 'the-seasonal-shed')->first();
        $similar = $post->similar();
        $this->assertFalse($similar->contains('id', $post->id));
        $this->assertSame(3, $similar->count());
        $this->assertContains('Dogs', $similar->first()->tags);
    }

    public function test_contact_form_stores_a_valid_message(): void
    {
        $this->post(route('contact.store'), ['name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Hi', 'message' => 'Hello there, a question.'])
            ->assertRedirect(route('contact').'#contact-form')->assertSessionHas('status');
        $this->assertDatabaseHas('contact_messages', ['email' => 'ada@example.com', 'name' => 'Ada']);
    }

    public function test_contact_form_validates_and_blocks_bots(): void
    {
        $this->post(route('contact.store'), ['name' => '', 'email' => 'nope', 'message' => ''])->assertSessionHasErrors(['name', 'email', 'message']);
        $this->post(route('contact.store'), ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'spam spam', 'website' => 'http://spam'])->assertSessionHasErrors('website');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_newsletter_signup(): void
    {
        $this->postJson(route('newsletter.store'), ['email' => 'Fan@Example.com'])->assertOk()->assertJson(['message' => 'Thanks! Check your inbox for your code.']);
        $this->postJson(route('newsletter.store'), ['email' => 'fan@example.com'])->assertOk();
        $this->assertDatabaseCount('newsletter_subscribers', 1);
        $this->postJson(route('newsletter.store'), ['email' => 'nope'])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_whatsapp_button_uses_configured_number(): void
    {
        \App\Models\Setting::put(['whatsapp' => '9779800000000']);
        $this->get(route('home'))->assertSee('https://wa.me/9779800000000', false);
    }
}
