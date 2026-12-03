<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PageContent;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every public page is editable on-page; data that comes from the database never is. */
class AllPagesEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->admin()->create();
    }

    private function save(string $page, array $changes): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.pages.update', $page), [
            'changes' => json_encode((object) $changes), 'reset' => '[]', 'image_keys' => '[]',
        ])->assertOk();
    }

    private function t(string $value, string $type = 'text'): array
    {
        return ['value' => $value, 'type' => $type];
    }

    public function test_every_page_opens_in_the_editor_with_editable_fields(): void
    {
        foreach (array_keys(PageContent::PAGES) as $page) {
            $res = $this->actingAs($this->admin)->get(route('admin.pages.edit', $page));
            $res->assertOk()->assertSee('id="cms-dock"', false);
            $this->assertGreaterThan(10, substr_count($res->getContent(), 'data-cms='), "$page should have editable fields");
            // the header and footer are editable on every page
            $res->assertSee('data-cms="site.nav.shop"', false)->assertSee('data-cms="site.logo"', false)->assertSee('data-cms="site.copyright"', false);
        }
    }

    public function test_the_public_site_never_carries_editor_markup_on_any_page(): void
    {
        $post = Post::published()->first();
        $urls = [route('home'), route('about'), route('contact'), route('shop'), route('wishlist'), route('cart'), route('checkout'), route('blog.index'),
            route('blog.show', $post), route('product.show', Product::active()->first())];
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-cms', false)->assertDontSee('cms-dock', false);
        }
    }

    public function test_dynamic_data_is_not_editable(): void
    {
        $shop = $this->actingAs($this->admin)->get(route('admin.pages.edit', 'shop'))->getContent();
        $product = Product::active()->ordered()->first();
        $this->assertStringContainsString($product->name, $shop);
        $this->assertStringNotContainsString('data-cms="'.$product->slug, $shop);
        $this->assertDoesNotMatchRegularExpression('/data-cms="[^"]*"[^>]*>'.preg_quote($product->name, '/').'/', $shop);

        $post = $this->actingAs($this->admin)->get(route('admin.pages.edit', 'post'))->getContent();
        $sample = Post::published()->latestFirst()->get()[1];
        $this->assertStringContainsString($sample->title, $post);
        $this->assertDoesNotMatchRegularExpression('/data-cms="[^"]*"[^>]*>[^<]*'.preg_quote($sample->title, '/').'/', $post);   // title, body and excerpt are not editable
        $this->assertStringNotContainsString('data-cms="post.hero.title"', $post);                                                  // the post title in the banner is dynamic

        $prod = $this->actingAs($this->admin)->get(route('admin.pages.edit', 'product'))->getContent();
        $this->assertStringNotContainsString('data-cms="product.hero.title"', $prod);                                               // product name is dynamic
        $this->assertStringContainsString('data-cms="product.add"', $prod);
        $this->assertStringContainsString('data-cms="product.perk1"', $prod);
    }

    public function test_the_order_confirmation_is_edited_with_a_sample_order_and_nothing_is_saved(): void
    {
        $res = $this->actingAs($this->admin)->get(route('admin.pages.edit', 'order'))->assertOk()
            ->assertSee('CP-000000-0000')->assertSee('Sample Customer')->assertSee('data-cms="order.title"', false)->assertSee('Sample order shown');
        $this->assertDatabaseCount('orders', 0);
        $res->assertSee('data-cms="order.hero.title"', false);   // the banner wording is fixed, so it is editable
    }

    public function test_edited_wording_reaches_the_real_pages(): void
    {
        $this->save('shop', ['shop.hero.title' => $this->t('Our Store'), 'shop.side.cats' => $this->t('Browse by type'), 'shop.meta.title' => $this->t('Store | Churpaw')]);
        $shop = $this->get(route('shop'))->assertOk()->getContent();
        $this->assertStringContainsString('<h1>Our Store</h1>', $shop);
        $this->assertStringContainsString('Browse by type', $shop);
        $this->assertStringContainsString('<title>Store | Churpaw | Churpaw</title>', $shop);

        $this->save('product', ['product.add' => $this->t('Add to basket'), 'product.perk3' => $this->t('Cash on delivery'), 'product.related.title' => $this->t('More we love')]);
        $page = $this->get(route('product.show', Product::active()->first()))->assertOk()->getContent();
        $this->assertStringContainsString('Add to basket', $page);
        $this->assertStringContainsString('Cash on delivery', $page);
        $this->assertStringContainsString('More we love', $page);

        $this->save('post', ['post.tags' => $this->t('Topics:'), 'post.back' => $this->t('All stories')]);
        $this->get(route('blog.show', Post::published()->first()))->assertSee('Topics:')->assertSee('All stories');

        $this->save('blog', ['blog.hero.title' => $this->t('Journal'), 'blog.side.recent' => $this->t('Latest')]);
        $this->get(route('blog.index'))->assertSee('<h1>Journal</h1>', false)->assertSee('Latest');
        $this->get(route('blog.show', Post::published()->first()))->assertSee('Journal');   // the breadcrumb follows the blog banner title

        $this->save('wishlist', ['wishlist.hero.title' => $this->t('Favourites'), 'wishlist.empty' => $this->t('Nothing saved yet.')]);
        $this->get(route('wishlist'))->assertSee('Favourites')->assertSee('Nothing saved yet.');

        $this->save('cart', ['cart.summary' => $this->t('Your basket'), 'cart.checkout' => $this->t('Go to checkout')]);
        $this->get(route('cart'))->assertSee('Your basket')->assertSee('Go to checkout');

        $this->save('checkout', ['checkout.step2' => $this->t('Where to?'), 'checkout.f.name' => $this->t('Your name'), 'checkout.place' => $this->t('Confirm order'), 'checkout.cod.title' => $this->t('Cash when it arrives')]);
        $co = $this->get(route('checkout'))->assertOk()->getContent();
        foreach (['Where to?', 'Your name', 'Confirm order', 'Cash when it arrives'] as $needle) {
            $this->assertStringContainsString($needle, $co);
        }
    }

    public function test_edited_confirmation_wording_shows_on_real_orders(): void
    {
        $this->save('order', ['order.title' => $this->t('Woohoo, order received!'), 'order.t.total' => $this->t('Amount due')]);
        $p = Product::active()->first();
        $this->post(route('checkout.store'), [
            'name' => 'A B', 'email' => 'a@b.co', 'phone' => '123456', 'address' => 'x', 'city' => 'y', 'postal_code' => '1', 'country' => 'z',
            'payment_method' => 'cod', 'cart' => json_encode([$p->slug => 1]),
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->get(\Illuminate\Support\Facades\URL::signedRoute('checkout.complete', $order))->assertSee('Woohoo, order received!')->assertSee('Amount due')->assertSee($order->number);
    }

    public function test_site_wide_header_and_footer_edits_appear_on_every_page(): void
    {
        $this->save('shop', ['site.nav.shop' => $this->t('Store'), 'site.logo' => $this->t('CHURPAW CO'), 'site.link.1' => $this->t('Dog stuff')]);
        foreach ([route('home'), route('about'), route('cart'), route('blog.index'), route('product.show', Product::active()->first())] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('<span>Store</span>', $html);
            $this->assertStringContainsString('CHURPAW CO', $html);
            $this->assertStringContainsString('Dog stuff', $html);
        }
    }

    public function test_pages_without_data_for_a_sample_explain_what_to_add_first(): void
    {
        Product::query()->delete();
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'product'))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'cart'))->assertOk();   // cart needs no sample
    }

    public function test_pages_screen_groups_every_editable_page(): void
    {
        $res = $this->actingAs($this->admin)->get(route('admin.pages.index'))->assertOk();
        foreach (['Main pages', 'Shop', 'Blog', 'Product page', 'Order confirmation', 'Blog post page', 'Checkout', 'Cart', 'Wishlist'] as $label) {
            $res->assertSee($label);
        }
        $res->assertSee('header menu');
    }

    public function test_seo_is_only_offered_for_pages_with_fixed_titles(): void
    {
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'shop'))->assertSee('data-act="seo"', false);
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'product'))->assertDontSee('data-act="seo"', false);
        $this->actingAs($this->admin)->get(route('admin.pages.edit', 'post'))->assertDontSee('data-act="seo"', false);
    }
}
