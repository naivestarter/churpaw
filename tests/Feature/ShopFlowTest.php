<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ShopFlowTest extends TestCase
{
    use RefreshDatabase;

    private Product $a;
    private Product $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        [$this->a, $this->b] = Product::ordered()->take(2)->get()->each(fn ($p) => $p->update(['price' => 30.00, 'compare_price' => null]))->all();
    }

    private function details(array $over = []): array
    {
        return array_merge([
            'name' => 'Asha Rai', 'email' => 'asha@example.com', 'phone' => '+977 9800000000',
            'address' => '12 Lake Road', 'address2' => 'Flat 3', 'city' => 'Pokhara', 'region' => 'Gandaki', 'postal_code' => '33700', 'country' => 'Nepal',
            'notes' => 'Ring twice', 'payment_method' => 'cod',
        ], $over);
    }

    private function order(array $cart, array $over = [])
    {
        return $this->post(route('checkout.store'), $this->details(['cart' => json_encode($cart)] + $over));
    }

    private function sale(float $pct, array $items, string $name = 'Sale'): Sale
    {
        $s = Sale::create(['name' => $name, 'discount_percent' => $pct, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(3), 'is_active' => true]);
        $s->syncProducts($items);

        return $s;
    }

    /* ------------------------------------------------------------------ product page */

    public function test_product_page_shows_the_product_and_related_items(): void
    {
        $this->a->update(['description' => "First paragraph.\n\nSecond paragraph."]);

        $res = $this->get(route('product.show', $this->a))->assertOk();
        $res->assertSee($this->a->name)->assertSee('$30.00')->assertSee('First paragraph.')->assertSee('Second paragraph.')
            ->assertSee('data-add="'.$this->a->slug.'"', false)->assertSee('data-go="'.route('checkout').'"', false)
            ->assertSee('You May Also Like')->assertSee('application/ld+json', false)->assertSee('Pay on delivery');
        $this->assertStringNotContainsString('data-id="'.$this->a->slug.'"', $res->getContent());   // never its own related product
    }

    public function test_product_page_shows_the_sale_price_and_sale_name(): void
    {
        $this->sale(40, [$this->a->id => null], 'Winter Sale');
        $this->get(route('product.show', $this->a))->assertOk()->assertSee('$18.00')->assertSee('<del>$30.00</del>', false)->assertSee('Save 40%')->assertSee('Winter Sale');
    }

    public function test_hidden_and_unknown_products_are_404_except_for_admins(): void
    {
        $this->get(route('product.show', 'no-such-thing'))->assertNotFound();
        $this->a->update(['is_active' => false]);
        $this->get(route('product.show', $this->a))->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get(route('product.show', $this->a))->assertOk()->assertSee('hidden from the shop');
    }

    public function test_product_cards_link_to_the_product_page(): void
    {
        $this->get(route('shop'))->assertSee('href="'.route('product.show', $this->a).'"', false);
        $this->get(route('home'))->assertOk();
    }

    public function test_cart_and_checkout_pages_render(): void
    {
        $this->get(route('cart'))->assertOk()->assertSee('data-cart-page', false)->assertSee('Proceed to checkout');
        $this->get(route('checkout'))->assertOk()->assertSee('name="expected_total"', false)->assertSee('Pay on delivery')->assertSee('Place order');
    }

    /* ------------------------------------------------------------------ cart parsing + pricing */

    public function test_the_cart_accepts_a_map_or_a_list_of_slugs(): void
    {
        $this->assertSame(['x' => 2, 'y' => 1], Cart::parse('{"x":2,"y":1}'));
        $this->assertSame(['x' => 2, 'y' => 1], Cart::parse('["x","x","y"]'));
        $this->assertSame([], Cart::parse('nonsense'));
        $this->assertSame(['x' => 1], Cart::parse('{"x":1,"y":0,"z":"abc"}'));
    }

    public function test_the_server_prices_the_cart_itself_with_the_largest_live_discount(): void
    {
        $this->sale(10, [$this->a->id => null], 'Small');
        $this->sale(50, [$this->a->id => null, $this->b->id => 20], 'Big');
        $cart = new Cart([$this->a->slug => 2, $this->b->slug => 1]);

        $this->assertEquals(15.00, $cart->lines[0]['unit_price']);      // 50% beats 10%
        $this->assertEquals(24.00, $cart->lines[1]['unit_price']);      // 20% own override
        $this->assertEquals(54.00, $cart->subtotal);
        $this->assertEquals(36.00, $cart->discount);
        $this->assertEquals(0.0, $cart->shipping);                       // ≥ $50
        $this->assertEquals(54.00, $cart->total);
    }

    public function test_shipping_is_flat_below_the_threshold_and_free_above(): void
    {
        $this->assertEquals(5.00, (new Cart([$this->a->slug => 1]))->shipping);
        $this->assertEquals(35.00, (new Cart([$this->a->slug => 1]))->total);
        $this->assertEquals(0.0, (new Cart([$this->a->slug => 2]))->shipping);
        $this->assertEquals(0.0, (new Cart([]))->shipping);
    }

    public function test_quantities_are_clamped(): void
    {
        $this->assertSame(20, (new Cart([$this->a->slug => 9999]))->lines[0]['quantity']);
    }

    /* ------------------------------------------------------------------ placing an order */

    public function test_placing_an_order_stores_server_side_prices_and_redirects_to_a_signed_confirmation(): void
    {
        $this->sale(20, [$this->a->id => null], 'Winter');
        $res = $this->order([$this->a->slug => 2, $this->b->slug => 1], ['expected_total' => '78.00']);   // 2×24 + 30 = 78, free shipping

        $order = Order::firstOrFail();
        $res->assertRedirect(URL::signedRoute('checkout.complete', $order));
        $this->assertMatchesRegularExpression('/^CP-\d{6}-\d{4}$/', $order->number);
        $this->assertSame('pending', $order->status);
        $this->assertEquals(78.00, $order->total);
        $this->assertEquals(12.00, $order->discount_total);
        $this->assertEquals(0.0, $order->shipping);
        $this->assertSame('Asha Rai', $order->name);
        $this->assertCount(2, $order->items);
        $line = $order->items->firstWhere('product_id', $this->a->id);
        $this->assertEquals(24.00, $line->unit_price);
        $this->assertEquals(30.00, $line->original_price);
        $this->assertEquals(20.00, $line->discount_percent);
        $this->assertSame(2, $line->quantity);

        $this->get($res->headers->get('Location'))->assertOk()->assertSee($order->number)->assertSee('Pokhara')->assertSee('$78.00')->assertSee('data-clear-cart', false);
    }

    public function test_a_tampered_total_is_caught_and_prices_never_come_from_the_browser(): void
    {
        $this->order([$this->a->slug => 2], ['expected_total' => '1.00'])
            ->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);

        // price fields sent by the browser are simply ignored
        $this->post(route('checkout.store'), $this->details(['cart' => json_encode([$this->a->slug => 2]), 'price' => 0.01, 'total' => 0.01, 'unit_price' => 0.01]))->assertRedirect();
        $this->assertEquals(60.00, Order::first()->total);
    }

    public function test_a_price_change_since_the_page_loaded_asks_the_customer_to_confirm(): void
    {
        $this->sale(50, [$this->a->id => null]);                      // sale started: price is now 15, the page showed 30
        $this->order([$this->a->slug => 1], ['expected_total' => '35.00'])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->order([$this->a->slug => 1], ['expected_total' => '20.00'])->assertRedirect();      // 15 + 5 shipping
        $this->assertEquals(20.00, Order::first()->total);
    }

    public function test_empty_unknown_and_hidden_products_cannot_be_ordered(): void
    {
        $this->order([])->assertSessionHasErrors('cart');
        $this->order(['ghost' => 1])->assertSessionHasErrors('cart');
        $this->b->update(['is_active' => false]);
        $this->order([$this->a->slug => 1, $this->b->slug => 1])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_validates_the_form_and_keeps_what_was_typed(): void
    {
        $this->order([$this->a->slug => 1], ['name' => '', 'email' => 'nope', 'phone' => 'abc', 'postal_code' => '', 'payment_method' => 'bitcoin'])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'postal_code', 'payment_method'])->assertSessionHasInput('city', 'Pokhara');
        $this->order([$this->a->slug => 1], ['website' => 'http://spam'])->assertSessionHasErrors('website');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_the_confirmation_link_must_be_signed(): void
    {
        $this->order([$this->a->slug => 1]);
        $order = Order::first();
        $this->get(route('checkout.complete', $order))->assertForbidden();
        $this->get(URL::signedRoute('checkout.complete', $order).'x')->assertForbidden();
        $this->get(URL::signedRoute('checkout.complete', 'CP-000000-0000'))->assertNotFound();
    }

    public function test_orders_keep_the_prices_they_were_placed_at(): void
    {
        $this->order([$this->a->slug => 1]);
        $this->a->update(['price' => 99, 'name' => 'Renamed']);
        $item = Order::first()->items->first();
        $this->assertEquals(30.00, $item->unit_price);
        $this->assertNotSame('Renamed', $item->name);
        $this->a->delete();
        $this->assertNull($item->fresh()->product_id);                    // history survives product deletion
    }

    public function test_each_order_gets_its_own_number(): void
    {
        $this->order([$this->a->slug => 1]);
        $this->order([$this->b->slug => 1]);
        $this->assertSame(2, Order::distinct('number')->count('number'));
    }

    /* ------------------------------------------------------------------ browser cart data */

    public function test_the_browser_cart_gets_discounted_prices_images_and_links(): void
    {
        $this->sale(50, [$this->a->id => null]);
        $html = $this->get(route('shop'))->getContent();
        preg_match('/window\.PRODUCTS = (\[.*?\]);/s', $html, $m);
        $row = collect(json_decode($m[1], true))->firstWhere('id', $this->a->slug);
        $this->assertEquals(15.0, $row['price']);
        $this->assertEquals(30.0, $row['was']);
        $this->assertSame(route('product.show', $this->a), $row['url']);
        $this->assertStringContainsString($this->a->image, $row['image']);
        $this->assertStringContainsString('window.SHOP = {"freeOver":50', $html);
    }

    /* ------------------------------------------------------------------ admin */

    public function test_admin_orders_screens(): void
    {
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
        $this->order([$this->a->slug => 1]);
        $order = Order::first();

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.orders.index'))->assertOk()->assertSee($order->number)->assertSee('Asha Rai')->assertSee('New (1)');
        $this->get(route('admin.orders.index', ['q' => 'pokhara-nothing']))->assertSee('No orders found');
        $this->get(route('admin.orders.index', ['q' => 'asha@example.com', 'status' => 'pending']))->assertSee($order->number);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('12 Lake Road')->assertSee('Ring twice')->assertSee($this->a->name);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('New orders');

        $this->patch(route('admin.orders.status', $order), ['status' => 'shipped'])->assertSessionHasNoErrors();
        $this->assertSame('shipped', $order->fresh()->status);
        $this->patch(route('admin.orders.status', $order), ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->get(route('admin.orders.index', ['status' => 'shipped']))->assertSee($order->number);
    }

    public function test_orders_are_admin_only(): void
    {
        $this->order([$this->a->slug => 1]);
        $this->actingAs(User::factory()->create())->get(route('admin.orders.show', Order::first()))->assertForbidden();
    }

    public function test_product_description_is_editable_in_the_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.products.edit', $this->a))->assertSee('name="description"', false);
        $this->put(route('admin.products.update', $this->a), ['name' => $this->a->name, 'price' => 30, 'new_categories' => 'Dogs', 'is_active' => 1, 'description' => "Line one\n\nLine two"])->assertSessionHasNoErrors();
        $this->get(route('product.show', Product::find($this->a->id)))->assertSee('Line one')->assertSee('Line two');   // slug is regenerated from the name when left blank
    }
}
