<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private Product $a;
    private Product $b;
    private Product $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // fixed prices so the arithmetic in the tests is obvious
        [$this->a, $this->b, $this->c] = Product::ordered()->take(3)->get()->each(fn ($p) => $p->update(['price' => 100.00, 'compare_price' => null]))->all();
    }

    /** @param array<int, float|null> $items product id => own discount (null = sale default) */
    private function sale(string $name, float $default, string $starts, string $ends, array $items, bool $active = true): Sale
    {
        $sale = Sale::create(['name' => $name, 'discount_percent' => $default, 'starts_at' => now()->modify($starts), 'ends_at' => now()->modify($ends), 'is_active' => $active]);
        $sale->syncProducts($items);

        return $sale;
    }

    private function twoOverlapping(): array
    {
        // EARLY started first (-3 days), LATE started later (-1 day); both still running
        $early = $this->sale('Early', 20, '-3 days', '+2 days', [$this->a->id => null, $this->b->id => 25]);
        $late = $this->sale('Late', 40, '-1 day', '+9 days', [$this->b->id => null, $this->c->id => null]);

        return [$early, $late];
    }

    /* ------------------------------------------------------------------ featured() */

    public function test_featured_is_null_when_nothing_is_live(): void
    {
        $this->assertNull(Sale::featured());
        $this->sale('Future', 20, '+1 day', '+3 days', [$this->a->id => null]);
        $this->sale('Past', 20, '-5 days', '-1 day', [$this->a->id => null]);
        $this->sale('Off', 20, '-1 day', '+3 days', [$this->a->id => null], active: false);
        $this->assertNull(Sale::featured());
    }

    public function test_the_earliest_started_live_sale_is_featured(): void
    {
        [$early, $late] = $this->twoOverlapping();
        $this->assertSame($early->id, Sale::featured()->id);
    }

    public function test_same_start_time_goes_to_the_lower_id(): void
    {
        $first = $this->sale('First', 10, '-1 day', '+2 days', [$this->a->id => null]);
        $second = Sale::create(['name' => 'Second', 'discount_percent' => 50, 'starts_at' => $first->starts_at, 'ends_at' => now()->addDays(5), 'is_active' => true]);
        $second->syncProducts([$this->b->id => null]);

        $this->assertLessThan($second->id, $first->id);
        $this->assertSame($first->id, Sale::featured()->id);
    }

    public function test_when_the_featured_sale_ends_the_other_live_sale_takes_over(): void
    {
        [$early, $late] = $this->twoOverlapping();
        $before = $this->get(route('home'))->assertOk();
        $before->assertSee('data-end="'.$early->ends_at->toIso8601String().'"', false);

        $this->travel(3)->days();   // past Early's end, Late still runs
        $this->assertSame($late->id, Sale::featured()->id);
        $this->get(route('home'))->assertOk()->assertSee('data-end="'.$late->ends_at->toIso8601String().'"', false)
            ->assertDontSee($early->ends_at->toIso8601String(), false);

        $this->travel(10)->days();  // nothing left
        $this->assertNull(Sale::featured());
        $this->get(route('home'))->assertOk()->assertDontSee('id="countdown"', false);
    }

    public function test_a_sale_that_has_not_started_becomes_live_without_a_cache_flush(): void
    {
        $this->sale('Soon', 20, '+2 hours', '+2 days', [$this->a->id => null]);
        $this->assertNull(Sale::featured());
        $this->travel(3)->hours();
        $this->assertSame('Soon', Sale::featured()->name);
    }

    /* ------------------------------------------------------------------ homepage */

    public function test_homepage_is_driven_only_by_the_featured_sale(): void
    {
        [$early, $late] = $this->twoOverlapping();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'id="countdown"'));
        $this->assertStringContainsString('data-end="'.$early->ends_at->toIso8601String().'"', $html);
        $this->assertStringContainsString('SAVE UP TO</span> <b>25%</b>', $html);           // max of 20 / own 25 → 25, NOT Late's 40
        $this->assertStringContainsString(route('shop', ['sale' => $early->id]), $html);
        $this->assertStringNotContainsString('sale='.$late->id, $html);

        $section = substr($html, strpos($html, 'class="sale"'), strpos($html, '</section>', strpos($html, 'class="sale"')) - strpos($html, 'class="sale"'));
        $this->assertStringContainsString($this->a->name, $section);
        $this->assertStringContainsString($this->b->name, $section);
        $this->assertStringNotContainsString($this->c->name, $section);                     // only in Late, so not shown in the block
    }

    public function test_up_to_percentage_is_floored_and_uses_overrides(): void
    {
        $this->sale('Mixed', 10, '-1 day', '+2 days', [$this->a->id => 33.9, $this->b->id => null]);
        $this->get(route('home'))->assertSee('<b>33%</b>', false);
    }

    public function test_the_block_is_hidden_without_a_live_sale_or_without_products(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('id="countdown"', false)->assertDontSee('LIMITED TIME');

        $empty = $this->sale('Empty', 20, '-1 day', '+2 days', []);
        $this->get(route('home'))->assertDontSee('id="countdown"', false);

        $this->a->update(['is_active' => false]);
        $empty->syncProducts([$this->a->id => null]);   // its only product is hidden from the shop
        $this->get(route('home'))->assertDontSee('id="countdown"', false);
        $this->get(route('about'))->assertDontSee('SAVE UP TO');
    }

    public function test_the_countdown_markup_is_a_single_element_everywhere(): void
    {
        $this->twoOverlapping();
        foreach (['home', 'about', 'shop', 'contact'] as $r) {
            $this->assertLessThanOrEqual(1, substr_count($this->get(route($r))->getContent(), 'id="countdown"'));
        }
        $this->assertSame(1, substr_count($this->get(route('home'))->getContent(), 'id="countdown"'));
    }

    /* ------------------------------------------------------------------ pricing everywhere else */

    public function test_a_product_in_two_sales_gets_the_larger_discount_while_the_homepage_stays_scoped(): void
    {
        [$early, $late] = $this->twoOverlapping();
        // b: Early gives 25 (own), Late gives 40 (default)  → 40 off everywhere else
        $this->assertSame(40.0, $this->b->fresh()->sale_discount);
        $this->assertEquals(60.00, $this->b->fresh()->current_price);
        $this->assertEquals(80.00, $this->a->fresh()->current_price);    // only in Early: 20
        $this->assertEquals(60.00, $this->c->fresh()->current_price);    // only in Late: 40

        // shop shows the bigger discount (and the original struck through)
        $shop = $this->get(route('shop'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~id="'.preg_quote($this->b->slug).'"[^>]*data-price="60"~', $shop);
        $this->assertStringContainsString('-40%', $shop);

        // the browser cart is fed the discounted prices
        $this->assertStringContainsString('"price":60', preg_replace('/\s+/', '', $this->get(route('shop'))->getContent()));

        // …while the homepage figure remains the featured (Early) sale's maximum: 25, not 40
        $this->get(route('home'))->assertSee('<b>25%</b>', false)->assertDontSee('<b>40%</b>', false);
    }

    public function test_discounts_disappear_when_sales_end_and_never_apply_to_inactive_sales(): void
    {
        $this->sale('Off', 50, '-1 day', '+2 days', [$this->a->id => null], active: false);
        $this->assertNull($this->a->fresh()->sale_discount);
        $this->assertEquals(100.00, $this->a->fresh()->current_price);

        $this->sale('Short', 30, '-1 day', '+1 day', [$this->a->id => null]);
        $this->assertEquals(70.00, $this->a->fresh()->current_price);
        $this->travel(2)->days();
        $this->assertEquals(100.00, $this->a->fresh()->current_price);
    }

    public function test_compare_price_markdowns_still_work_without_a_sale(): void
    {
        $this->a->update(['price' => 80, 'compare_price' => 100]);
        $a = $this->a->fresh();
        $this->assertTrue($a->on_sale);
        $this->assertEquals(80.00, $a->current_price);
        $this->assertEquals(100.00, $a->was_price);
    }

    /* ------------------------------------------------------------------ /shop?sale= */

    public function test_shop_sale_filters(): void
    {
        [$early, $late] = $this->twoOverlapping();
        $this->sale('Done', 10, '-9 days', '-5 days', [$this->a->id => null]);
        $done = Sale::where('name', 'Done')->first();

        $live = $this->get(route('shop', ['sale' => 'live']))->assertOk();
        foreach ([$this->a, $this->b, $this->c] as $p) {
            $live->assertSee($p->name);
        }
        $this->get(route('shop', ['sale' => 'live']))->assertDontSee('data-id="'.Product::ordered()->get()[3]->slug.'"', false);
        $not = $this->get(route('shop', ['sale' => 'not-live']))->assertOk()->assertSee('Regular-price products');
        $not->assertDontSee('data-id="'.$this->a->slug.'"', false)->assertSee('data-id="'.Product::ordered()->get()[3]->slug.'"', false);
        $one = $this->get(route('shop', ['sale' => $early->id]))->assertOk();
        $one->assertSee($this->a->name)->assertSee($this->b->name)->assertDontSee('data-id="'.$this->c->slug.'"', false);

        $this->get(route('shop', ['sale' => $done->id]))->assertOk()->assertSee("This sale isn't running right now", false)->assertDontSee('class="pcard"', false);
        $this->get(route('shop', ['sale' => 'nonsense']))->assertSessionHasErrors('sale');
    }

    /* ------------------------------------------------------------------ admin */

    private function admin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'name' => 'Spring Sale', 'discount_percent' => 15,
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'is_active' => 1, 'products' => [$this->a->id, $this->b->id], 'overrides' => [$this->a->id => '', $this->b->id => '30', $this->c->id => '50'],
        ], $over);
    }

    public function test_sales_screens_require_an_admin(): void
    {
        $this->get(route('admin.sales.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.sales.index'))->assertForbidden();
    }

    public function test_admin_can_create_edit_toggle_and_delete_a_sale(): void
    {
        $this->admin()->get(route('admin.sales.create'))->assertOk()->assertSee('Products in this sale');
        $res = $this->post(route('admin.sales.store'), $this->form());
        $sale = Sale::firstWhere('name', 'Spring Sale');
        $res->assertRedirect(route('admin.sales.edit', $sale));

        $this->assertEqualsCanonicalizing([$this->a->id, $this->b->id], $sale->products->pluck('id')->all());   // c's override ignored: not ticked
        $this->assertEquals(30, $sale->products->firstWhere('id', $this->b->id)->pivot->discount_percent);
        $this->assertNull($sale->products->firstWhere('id', $this->a->id)->pivot->discount_percent);

        $this->get(route('admin.sales.index'))->assertSee('Spring Sale')->assertSee('Scheduled');
        $this->put(route('admin.sales.update', $sale), $this->form(['name' => 'Spring Fling', 'products' => [$this->c->id]]))->assertSessionHasNoErrors();
        $this->assertSame('Spring Fling', $sale->fresh()->name);
        $this->assertSame([$this->c->id], $sale->fresh()->products->pluck('id')->all());

        $this->patchJson(route('admin.sales.toggle', $sale))->assertOk()->assertJsonPath('value', false);
        $this->delete(route('admin.sales.destroy', $sale))->assertRedirect(route('admin.sales.index'));
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_overlapping_sales_save_with_a_warning_instead_of_being_rejected(): void
    {
        $this->sale('Running', 20, '-1 day', '+5 days', [$this->a->id => null]);

        $res = $this->admin()->post(route('admin.sales.store'), $this->form(['name' => 'Overlap', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(8)->format('Y-m-d\TH:i')]));
        $res->assertSessionHasNoErrors();
        $sale = Sale::firstWhere('name', 'Overlap');
        $this->assertNotNull($sale);                                          // saved, not rejected

        $this->get(route('admin.sales.edit', $sale))->assertOk()->assertSee('Overlaps with', false)->assertSee('Running');
    }

    public function test_back_to_back_sales_get_their_own_warning(): void
    {
        $first = $this->sale('First', 20, '+1 day', '+3 days', [$this->a->id => null]);
        $next = $this->sale('Next', 20, '+3 days', '+6 days', [$this->b->id => null]);   // starts the second the first ends

        $this->admin()->get(route('admin.sales.edit', $next))->assertSee('Back-to-back with “First”', false)->assertDontSee('Overlaps with');
        $r = $this->post(route('admin.sales.check'), ['starts_at' => $first->ends_at->format('Y-m-d\TH:i'), 'ends_at' => $first->ends_at->copy()->addDays(2)->format('Y-m-d\TH:i'), 'ignore' => $next->id], ['Accept' => 'application/json'])->assertOk();
        $this->assertStringContainsString('Back-to-back', $r->json('warnings.0'));
    }

    public function test_the_live_check_endpoint_reports_overlaps_without_blocking(): void
    {
        $other = $this->sale('Other', 20, '+1 day', '+5 days', [$this->a->id => null]);
        $r = $this->admin()->postJson(route('admin.sales.check'), ['starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(4)->format('Y-m-d\TH:i')])->assertOk();
        $this->assertStringContainsString('Overlaps with “Other”', $r->json('warnings.0'));
        $this->assertSame([], $this->postJson(route('admin.sales.check'), ['starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(4)->format('Y-m-d\TH:i'), 'ignore' => $other->id])->json('warnings'));
    }

    public function test_sale_form_validation(): void
    {
        $this->admin();
        $this->post(route('admin.sales.store'), $this->form(['ends_at' => now()->format('Y-m-d\TH:i'), 'starts_at' => now()->addDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('ends_at');
        $this->post(route('admin.sales.store'), $this->form(['discount_percent' => 95]))->assertSessionHasErrors('discount_percent');
        $this->post(route('admin.sales.store'), $this->form(['name' => '']))->assertSessionHasErrors('name');
        $this->post(route('admin.sales.store'), $this->form(['products' => [999999]]))->assertSessionHasErrors('products.0');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_the_page_editor_shows_a_sample_sale_block_only_to_the_editor_when_no_sale_is_live(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.pages.edit', 'home'))
            ->assertOk()->assertSee('id="countdown"', false)->assertSee('No live sale: this block is hidden on the website', false);
        auth()->logout();
        $this->get(route('home'))->assertDontSee('id="countdown"', false)->assertDontSee('No live sale');
    }
}
